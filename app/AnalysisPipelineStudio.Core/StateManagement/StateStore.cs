using System.Collections.Concurrent;
using AnalysisPipelineStudio.Core.Json;

namespace AnalysisPipelineStudio.Core.StateManagement;

/// <summary>
/// Queue/state/checkpoint JSON read-modify-write helpers, scoped per workflow
/// (task 7.3). The engine runs workers as in-process tasks within one app
/// process (design.md Decision 5), so the cross-process mutex the .ps1
/// scripts needed becomes an in-process semaphore per workflow -- it still
/// serializes concurrent workers' manifest read-modify-write cycles so one
/// worker's save can never clobber another's (same hazard, same fix, ported
/// to the new concurrency model).
/// </summary>
public sealed class StateStore
{
    private readonly AppPaths _paths;
    private readonly ConcurrentDictionary<string, SemaphoreSlim> _manifestLocks = new();

    public StateStore(AppPaths paths)
    {
        _paths = paths;
    }

    private SemaphoreSlim LockFor(string workflowId) => _manifestLocks.GetOrAdd(workflowId, _ => new SemaphoreSlim(1, 1));

    public Task<QueueManifest?> ReadManifestAsync(string workflowId, CancellationToken ct = default) =>
        JsonDefaults.ReadAsync<QueueManifest>(_paths.QueueManifestJson(workflowId), ct);

    /// <summary>Re-reads the on-disk manifest and splices in only the entries the caller changed, so a concurrently-running worker's own save is never reverted.</summary>
    public async Task SaveManifestEntriesAsync(string workflowId, IEnumerable<QueueFileEntry> updated, CancellationToken ct = default)
    {
        var sem = LockFor(workflowId);
        await sem.WaitAsync(ct).ConfigureAwait(false);
        try
        {
            var current = await ReadManifestAsync(workflowId, ct).ConfigureAwait(false)
                ?? throw new InvalidOperationException($"No queue manifest for workflow '{workflowId}'.");
            var byPath = current.Files.ToDictionary(f => f.Path);
            foreach (var entry in updated) byPath[entry.Path] = entry;
            current.Files = byPath.Values.ToList();
            await JsonDefaults.WriteAsync(_paths.QueueManifestJson(workflowId), current, ct).ConfigureAwait(false);
        }
        finally
        {
            sem.Release();
        }
    }

    public Task<FileState?> ReadStateAsync(string workflowId, string stateFileRelative, CancellationToken ct = default) =>
        JsonDefaults.ReadAsync<FileState>(ResolveStatePath(workflowId, stateFileRelative), ct);

    public Task SaveStateAsync(string workflowId, string stateFileRelative, FileState state, CancellationToken ct = default) =>
        JsonDefaults.WriteAsync(ResolveStatePath(workflowId, stateFileRelative), state, ct);

    private string ResolveStatePath(string workflowId, string stateFileRelative)
    {
        // stateFileRelative already carries ".analysis-state/<workflow-id>/states/..." from the queue entry.
        return Path.Combine(_paths.RepoRoot, stateFileRelative.Replace('/', Path.DirectorySeparatorChar));
    }

    /// <summary>Relocates a file's state record into states/done or states/blocked so the working states/ folder only shows in-flight files. Returns the new relative path.</summary>
    public string MoveStateFile(string workflowId, string currentRelative, bool completed)
    {
        var destDir = completed ? _paths.StatesDoneDir(workflowId) : _paths.StatesBlockedDir(workflowId);
        var destFolder = completed ? "done" : "blocked";
        var sourcePath = ResolveStatePath(workflowId, currentRelative);
        if (string.Equals(Path.GetDirectoryName(sourcePath), destDir, StringComparison.OrdinalIgnoreCase))
            return currentRelative;

        Directory.CreateDirectory(destDir);
        var leaf = Path.GetFileName(currentRelative);
        var destPath = Path.Combine(destDir, leaf);
        File.Move(sourcePath, destPath, overwrite: true);
        return $".analysis-state/{workflowId}/states/{destFolder}/{leaf}";
    }

    public async Task WriteCheckpointAsync(string workflowId, QueueManifest manifest, string filePath, string stateFileRelative, string? lastStage, string status, CancellationToken ct = default)
    {
        var counts = new QueueProgress { TotalFiles = manifest.Files.Count };
        foreach (var f in manifest.Files)
        {
            switch (f.Status)
            {
                case FileStatus.Queued: counts.Queued++; break;
                case FileStatus.InProgress: counts.InProgress++; break;
                case FileStatus.Blocked: counts.Blocked++; break;
                case FileStatus.Completed: counts.Completed++; break;
                case FileStatus.Failed: counts.Failed++; break;
            }
        }
        var stamp = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ");
        var checkpoint = new CheckpointRecord
        {
            CheckpointId = $"{stamp.Replace(':', '-')}-checkpoint",
            CreatedAt = stamp,
            RunId = manifest.RunId,
            LastProcessedFile = new CheckpointFileRef { Path = filePath, StateFile = stateFileRelative, LastCompletedStage = lastStage, Status = status },
            QueueProgress = counts,
            NextAction = "resume_from_last_completed_stage",
        };
        var path = Path.Combine(_paths.CheckpointsDir(workflowId), $"{stamp.Replace(':', '-')}-checkpoint.json");
        await JsonDefaults.WriteAsync(path, checkpoint, ct).ConfigureAwait(false);
    }

    public async Task<CheckpointRecord?> ReadLatestCheckpointAsync(string workflowId, CancellationToken ct = default)
    {
        var dir = _paths.CheckpointsDir(workflowId);
        if (!Directory.Exists(dir)) return null;
        var latest = Directory.GetFiles(dir, "*-checkpoint.json").OrderByDescending(f => f, StringComparer.Ordinal).FirstOrDefault();
        return latest is null ? null : await JsonDefaults.ReadAsync<CheckpointRecord>(latest, ct).ConfigureAwait(false);
    }
}
