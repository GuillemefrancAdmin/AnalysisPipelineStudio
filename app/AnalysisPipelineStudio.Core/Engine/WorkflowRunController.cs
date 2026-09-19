using System.Collections.Concurrent;
using AnalysisPipelineStudio.Core.Config;
using AnalysisPipelineStudio.Core.Json;
using AnalysisPipelineStudio.Core.StateManagement;
using AnalysisPipelineStudio.Core.Workflows;

namespace AnalysisPipelineStudio.Core.Engine;

public enum RunStatus { Idle, Running, Paused, Stopping }

public sealed class WorkflowRunHandle
{
    public string WorkflowId { get; }
    public RunStatus Status { get; internal set; } = RunStatus.Idle;
    internal CancellationTokenSource Cts { get; } = new();
    internal SemaphoreSlim PauseGate { get; } = new(1, 1);
    internal List<Task> Workers { get; } = new();
    internal StallGuard[] StallGuards { get; init; } = Array.Empty<StallGuard>();
    internal int ActiveWorkerCount;
    internal Task ReadyTask { get; set; } = Task.CompletedTask;

    public WorkflowRunHandle(string workflowId) => WorkflowId = workflowId;
}

public sealed record FileProcessedEvent(string WorkflowId, string Path, string Status, string? LastCompletedStage);

/// <summary>
/// Owns one worker pool per active workflow run (task 1.3 / 9.8), each pool
/// bound to that workflow's own queue/locks/checkpoints (task 9.7 isolation
/// -- every path below is parameterized by workflowId, so two workflows'
/// worker pools never touch each other's directories). Provides run control
/// (start/pause/resume/stop/reset -- tasks 10.1-10.3).
/// </summary>
public sealed class WorkflowRunController
{
    private readonly AppPaths _paths;
    private readonly StateStore _store;
    private readonly AppConfig _appConfig;
    private readonly ConcurrentDictionary<string, WorkflowRunHandle> _runs = new();

    public event Action<FileProcessedEvent>? FileProcessed;

    public WorkflowRunController(AppPaths paths, StateStore store, AppConfig appConfig)
    {
        _paths = paths;
        _store = store;
        _appConfig = appConfig;
    }

    public IReadOnlyCollection<WorkflowRunHandle> ActiveRuns => _runs.Values.ToList();

    public WorkflowRunHandle? GetHandle(string workflowId) => _runs.GetValueOrDefault(workflowId);

    /// <summary>Awaits every worker of a run to finish (queue exhausted, stopped, or errored) -- used by the headless launch mode to know when to exit (task 16.1).</summary>
    public Task WaitForCompletionAsync(string workflowId) =>
        _runs.TryGetValue(workflowId, out var handle) ? Task.WhenAll(handle.Workers) : Task.CompletedTask;

    public WorkflowRunHandle Start(string workflowId, WorkflowDefinition workflow, WorkflowManifest manifest)
    {
        if (_runs.TryGetValue(workflowId, out var existing) && existing.Status is RunStatus.Running or RunStatus.Paused)
            return existing;

        var workerCount = Math.Max(1, _appConfig.WorkerCount);
        var stallGuards = Enumerable.Range(0, workerCount)
            .Select(_ => new StallGuard(_appConfig.StallMultiplier, _appConfig.StallRetryMarginSeconds, _appConfig.MinStageTimeoutSeconds, _appConfig.BootstrapFileSeconds))
            .ToArray();
        var handle = new WorkflowRunHandle(workflowId) { StallGuards = stallGuards };
        handle.Status = RunStatus.Running;
        handle.ActiveWorkerCount = workerCount;
        _runs[workflowId] = handle;

        var client = new OllamaClient();
        var runner = new PipelineRunner(_paths, _store, client, _appConfig);
        Directory.CreateDirectory(_paths.LocksDir(workflowId));

        if (_appConfig.AutoStartOllama)
        {
            var defaults = ModelResolver.Resolve(_appConfig, workflow, null, null);
            var processManager = new OllamaProcessManager(client);
            handle.ReadyTask = processManager.EnsureRunningAsync(defaults.Endpoint, _appConfig.CudaVisibleDevices, _appConfig.OllamaModelsPath, defaults.Model, handle.Cts.Token);
        }

        for (var workerIndex = 0; workerIndex < workerCount; workerIndex++)
        {
            var idx = workerIndex;
            handle.Workers.Add(Task.Run(() => WorkerLoopAsync(handle, workflowId, workflow, manifest, runner, idx)));
        }
        return handle;
    }

    public async Task PauseAsync(string workflowId)
    {
        if (_runs.TryGetValue(workflowId, out var handle) && handle.Status == RunStatus.Running)
        {
            await handle.PauseGate.WaitAsync().ConfigureAwait(false);
            handle.Status = RunStatus.Paused;
        }
    }

    public void Resume(string workflowId)
    {
        if (_runs.TryGetValue(workflowId, out var handle) && handle.Status == RunStatus.Paused)
        {
            handle.Status = RunStatus.Running;
            handle.PauseGate.Release();
        }
    }

    public async Task StopAsync(string workflowId)
    {
        if (!_runs.TryGetValue(workflowId, out var handle)) return;
        handle.Status = RunStatus.Stopping;
        if (handle.PauseGate.CurrentCount == 0) handle.PauseGate.Release(); // unblock a paused worker so it can observe cancellation
        handle.Cts.Cancel();
        await Task.WhenAll(handle.Workers).ConfigureAwait(false);
        _runs.TryRemove(workflowId, out _);
    }

    public async Task ResetSingleFileAsync(string workflowId, QueueFileEntry entry, CancellationToken ct = default)
    {
        var state = await _store.ReadStateAsync(workflowId, entry.StateFile, ct).ConfigureAwait(false);
        var newStateFile = entry.StateFile;
        if (state is not null)
        {
            state.Status = FileStatus.Queued;
            state.LastCompletedStage = null;
            state.LastCompletedStep = null;
            state.BlockerOrError = null;
            state.OutputReferences = new List<string>();
            state.UpdatedAt = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ");

            // A reset file belongs back in the flat states/ folder, not done/blocked.
            var flatPath = Path.Combine(_paths.StatesDir(workflowId), Path.GetFileName(entry.StateFile));
            var currentPath = Path.Combine(_paths.RepoRoot, entry.StateFile.Replace('/', Path.DirectorySeparatorChar));
            if (!string.Equals(currentPath, flatPath, StringComparison.OrdinalIgnoreCase) && File.Exists(currentPath))
            {
                Directory.CreateDirectory(_paths.StatesDir(workflowId));
                File.Move(currentPath, flatPath, overwrite: true);
                newStateFile = $".analysis-state/{workflowId}/states/{Path.GetFileName(entry.StateFile)}";
            }
            await _store.SaveStateAsync(workflowId, newStateFile, state, ct).ConfigureAwait(false);
        }

        entry.Status = FileStatus.Queued;
        entry.LastCompletedStage = null;
        entry.StateFile = newStateFile;
        await _store.SaveManifestEntriesAsync(workflowId, new[] { entry }, ct).ConfigureAwait(false);
    }

    public async Task ResetQueueAsync(string workflowId, CancellationToken ct = default)
    {
        var manifest = await _store.ReadManifestAsync(workflowId, ct).ConfigureAwait(false);
        if (manifest is null) return;
        foreach (var entry in manifest.Files.ToList())
            await ResetSingleFileAsync(workflowId, entry, ct).ConfigureAwait(false);
    }

    private async Task WorkerLoopAsync(WorkflowRunHandle handle, string workflowId, WorkflowDefinition workflow, WorkflowManifest manifest, PipelineRunner runner, int workerIndex)
    {
        var stallGuard = handle.StallGuards[workerIndex];
        try { await handle.ReadyTask.ConfigureAwait(false); } catch { /* logged by EnsureRunningAsync's own fallback; workers proceed and let the first real call fail/retry */ }

        while (!handle.Cts.IsCancellationRequested)
        {
            await handle.PauseGate.WaitAsync(handle.Cts.Token).ConfigureAwait(false);
            handle.PauseGate.Release();
            if (handle.Cts.IsCancellationRequested) break;

            var currentManifest = await _store.ReadManifestAsync(workflowId, handle.Cts.Token).ConfigureAwait(false);
            if (currentManifest is null) break;

            var claimed = TryClaimNextFile(workflowId, currentManifest, workerIndex);
            if (claimed is null)
            {
                if (!currentManifest.Files.Any(f => f.Status is FileStatus.Queued or FileStatus.InProgress)) break; // nothing left
                await Task.Delay(500, handle.Cts.Token).ConfigureAwait(false);
                continue;
            }

            try
            {
                var state = await runner.RunFileAsync(workflowId, workflow, manifest, claimed, stallGuard, currentManifest, null, handle.Cts.Token).ConfigureAwait(false);
                var finalStateFile = state.Status is FileStatus.Completed or FileStatus.Blocked
                    ? _store.MoveStateFile(workflowId, claimed.StateFile, state.Status == FileStatus.Completed)
                    : claimed.StateFile;

                claimed.Status = state.Status;
                claimed.LastCompletedStage = state.LastCompletedStage;
                claimed.LastUpdated = state.UpdatedAt;
                claimed.StateFile = finalStateFile;
                claimed.TokenUsage = state.TokenUsage;
                await _store.SaveManifestEntriesAsync(workflowId, new[] { claimed }, handle.Cts.Token).ConfigureAwait(false);

                var refreshed = await _store.ReadManifestAsync(workflowId, handle.Cts.Token).ConfigureAwait(false) ?? currentManifest;
                await _store.WriteCheckpointAsync(workflowId, refreshed, claimed.Path, finalStateFile, state.LastCompletedStage, state.Status, handle.Cts.Token).ConfigureAwait(false);
                FileProcessed?.Invoke(new FileProcessedEvent(workflowId, claimed.Path, state.Status, state.LastCompletedStage));
            }
            catch (OperationCanceledException)
            {
                // Stop requested mid-file -- release the claim so a future run can pick it back up.
            }
            finally
            {
                ReleaseLock(workflowId, claimed.Path);
            }
        }
        if (Interlocked.Decrement(ref handle.ActiveWorkerCount) == 0 && !handle.Cts.IsCancellationRequested)
            handle.Status = RunStatus.Idle;
    }

    /// <summary>Claims one eligible file by creating its lock file exclusively, preventing two workers (in this process, or a future headless process) from double-claiming it (task 9.1).</summary>
    private QueueFileEntry? TryClaimNextFile(string workflowId, QueueManifest manifest, int workerIndex)
    {
        var eligible = manifest.Files.Where(f => f.Status is FileStatus.Queued or FileStatus.Blocked or FileStatus.InProgress);
        foreach (var entry in eligible)
        {
            if (TryAcquireLock(workflowId, entry.Path, workerIndex)) return entry;
        }
        return null;
    }

    private bool TryAcquireLock(string workflowId, string relativePath, int workerIndex)
    {
        var lockPath = LockPathFor(workflowId, relativePath);
        try
        {
            using var stream = new FileStream(lockPath, FileMode.CreateNew, FileAccess.Write, FileShare.None);
            using var writer = new StreamWriter(stream);
            writer.Write($"pid={Environment.ProcessId} worker={workerIndex} at={DateTime.UtcNow:O}");
            return true;
        }
        catch (IOException)
        {
            return false;
        }
    }

    private void ReleaseLock(string workflowId, string relativePath)
    {
        var lockPath = LockPathFor(workflowId, relativePath);
        try { File.Delete(lockPath); } catch (IOException) { /* best effort */ }
    }

    private string LockPathFor(string workflowId, string relativePath)
    {
        var safeName = string.Concat(relativePath.Select(c => char.IsLetterOrDigit(c) ? c : '_'));
        return Path.Combine(_paths.LocksDir(workflowId), $"{safeName}.lock");
    }
}
