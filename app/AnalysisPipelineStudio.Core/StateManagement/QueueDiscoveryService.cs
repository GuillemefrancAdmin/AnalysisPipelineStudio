using System.Security.Cryptography;
using System.Text;
using AnalysisPipelineStudio.Core.Json;
using AnalysisPipelineStudio.Core.Workflows;

namespace AnalysisPipelineStudio.Core.StateManagement;

/// <summary>
/// Ports scripts/generate_analysis_queue.ps1's file discovery/eligibility rules
/// to C#, parameterized by a workflow's configured source root(s) instead of a
/// hardcoded path (task 7.1). Rescanning only adds entries for newly
/// discovered files -- in-progress/completed files are never reset (task 7.2).
/// </summary>
public sealed class QueueDiscoveryService
{
    private static readonly string[] SourceExtensions =
    {
        ".4gl", ".aid", ".bat", ".cbl", ".cob", ".cobol", ".com", ".cpp",
        ".c", ".dcl", ".h", ".inc", ".osq", ".php", ".ps1", ".qcb", ".rw",
        ".sc", ".scb", ".sh", ".sql", ".txt", ".tpl", "",
    };

    private static readonly string[] ExcludedDirs =
    {
        ".git", ".analysis-state", ".venv", "venv", "__pycache__",
        "node_modules", "dist", "build", "target", ".idea", ".vscode",
    };

    private static readonly string[] SpecialFileNames = { "env.inc", "global.config.php", "dsn.html", "dsnmssql.html" };

    private readonly AppPaths _paths;

    public QueueDiscoveryService(AppPaths paths)
    {
        _paths = paths;
    }

    public async Task<(QueueManifest Manifest, int NewlyQueued)> RescanAsync(
        string workflowId, WorkflowDefinition workflow, WorkflowManifest manifest, CancellationToken ct = default)
    {
        Directory.CreateDirectory(_paths.QueueDir(workflowId));
        Directory.CreateDirectory(_paths.StatesDir(workflowId));
        Directory.CreateDirectory(_paths.CheckpointsDir(workflowId));
        Directory.CreateDirectory(_paths.OutputsDir(workflowId));

        var stepIds = manifest.AllStepsInOrder().Select(t => t.Step.Id).ToList();
        var files = GetCandidateFiles(workflow.SourceRoots);
        var stateNames = BuildStateNameMap(files);

        var queueFiles = new List<QueueFileEntry>();
        var newlyQueued = 0;
        foreach (var file in files)
        {
            var stateName = stateNames[file.FullName];
            var (entry, created) = await BuildEntryAsync(workflowId, workflow, stepIds, file, stateName, ct).ConfigureAwait(false);
            if (created) newlyQueued++;
            queueFiles.Add(entry);
        }

        var result = new QueueManifest
        {
            RunId = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ"),
            Status = "initialized",
            ScanEachTurn = true,
            ProcessingMode = "one-file-at-a-time",
            Files = queueFiles,
        };
        await JsonDefaults.WriteAsync(_paths.QueueManifestJson(workflowId), result, ct).ConfigureAwait(false);
        return (result, newlyQueued);
    }

    private List<FileInfo> GetCandidateFiles(IEnumerable<string> sourceRoots)
    {
        var files = new List<FileInfo>();
        foreach (var scopeName in sourceRoots)
        {
            var scopeRoot = Path.Combine(_paths.RepoRoot, scopeName);
            if (!Directory.Exists(scopeRoot)) continue;
            var scoped = new DirectoryInfo(scopeRoot)
                .EnumerateFiles("*", SearchOption.AllDirectories)
                .Where(IsCandidateFile)
                .OrderBy(f => f.FullName, StringComparer.Ordinal);
            files.AddRange(scoped);
        }
        return files;
    }

    private bool IsCandidateFile(FileInfo item)
    {
        if (IsExcludedPath(item.FullName)) return false;
        if (item.Name.StartsWith('.')) return false;

        var suffix = item.Extension.ToLowerInvariant();
        var name = item.Name.ToLowerInvariant();

        if (SourceExtensions.Contains(suffix)) return true;
        if (name.EndsWith(".qcb") || name.EndsWith(".scb") || name.EndsWith(".4gl")) return true;
        if (SpecialFileNames.Contains(item.Name, StringComparer.Ordinal)) return true;
        return false;
    }

    private static bool IsExcludedPath(string fullPath)
    {
        var segments = fullPath.Split('\\', '/');
        return segments.Any(seg => ExcludedDirs.Contains(seg, StringComparer.Ordinal));
    }

    private static string GetBaseStateName(FileInfo item)
    {
        var stem = Path.GetFileNameWithoutExtension(item.Name);
        var ext = item.Extension.TrimStart('.').ToLowerInvariant();
        if (string.IsNullOrEmpty(ext)) ext = "file";
        return $"{stem}.{ext}.state.json";
    }

    private string GetRelativePosixPath(string fullPath) =>
        Path.GetRelativePath(_paths.RepoRoot, fullPath).Replace('\\', '/');

    private static string GetPathHash(string relativePath)
    {
        var bytes = Encoding.UTF8.GetBytes(relativePath);
        var hash = SHA1.HashData(bytes);
        return Convert.ToHexString(hash).ToLowerInvariant()[..8];
    }

    /// <summary>Deterministic, collision-safe state filenames keyed by relative path -- disambiguates files that share a base name (e.g. README.md nested under several folders) using only each file's own path, never scan order.</summary>
    private Dictionary<string, string> BuildStateNameMap(List<FileInfo> files)
    {
        var groups = new Dictionary<string, List<FileInfo>>();
        foreach (var file in files)
        {
            var baseName = GetBaseStateName(file);
            if (!groups.TryGetValue(baseName, out var list)) groups[baseName] = list = new List<FileInfo>();
            list.Add(file);
        }

        var result = new Dictionary<string, string>();
        foreach (var (baseName, group) in groups)
        {
            if (group.Count == 1)
            {
                result[group[0].FullName] = baseName;
                continue;
            }
            var stemSuffix = baseName[..^".state.json".Length];
            foreach (var file in group)
            {
                var relative = GetRelativePosixPath(file.FullName);
                result[file.FullName] = $"{stemSuffix}.{GetPathHash(relative)}.state.json";
            }
        }
        return result;
    }

    private async Task<(QueueFileEntry Entry, bool Created)> BuildEntryAsync(
        string workflowId, WorkflowDefinition workflow, List<string> stepIds, FileInfo file, string stateName, CancellationToken ct)
    {
        var relativePath = GetRelativePosixPath(file.FullName);

        // A completed/blocked file's state record lives under states/done or
        // states/blocked; check there first so a rescan points back at it
        // instead of treating the file as new (mirrors New-ManifestEntry).
        var stateFileRelative = $".analysis-state/{workflowId}/states/done/{stateName}";
        if (!File.Exists(Path.Combine(_paths.RepoRoot, stateFileRelative.Replace('/', Path.DirectorySeparatorChar))))
        {
            stateFileRelative = $".analysis-state/{workflowId}/states/blocked/{stateName}";
            if (!File.Exists(Path.Combine(_paths.RepoRoot, stateFileRelative.Replace('/', Path.DirectorySeparatorChar))))
                stateFileRelative = $".analysis-state/{workflowId}/states/{stateName}";
        }

        var statePath = Path.Combine(_paths.RepoRoot, stateFileRelative.Replace('/', Path.DirectorySeparatorChar));
        var existing = await JsonDefaults.ReadAsync<FileState>(statePath, ct).ConfigureAwait(false);
        var created = false;

        if (existing is null)
        {
            var fresh = new FileState
            {
                SourcePath = relativePath,
                AnalysisType = workflow.Id,
                Status = FileStatus.Queued,
                UpdatedAt = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ"),
                NextAction = "discover_and_queue_file",
                TokenUsage = new TokenUsage { Agents = stepIds.ToDictionary(id => id, _ => new AgentUsage()) },
            };
            Directory.CreateDirectory(Path.GetDirectoryName(statePath)!);
            await JsonDefaults.WriteAsync(statePath, fresh, ct).ConfigureAwait(false);
            existing = fresh;
            created = true;
        }

        var entry = new QueueFileEntry
        {
            Path = relativePath,
            FileName = file.Name,
            AnalysisType = workflow.Id,
            Status = existing.Status,
            LastCompletedStage = existing.LastCompletedStage,
            LastUpdated = existing.UpdatedAt,
            StateFile = stateFileRelative,
            TokenUsage = existing.TokenUsage,
        };
        return (entry, created);
    }
}
