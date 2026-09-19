using System.IO.Compression;
using AnalysisPipelineStudio.Core.Json;

namespace AnalysisPipelineStudio.Core.Workflows;

/// <summary>Workflow gallery/catalog: list, create, clone, rename, delete, import/export (spec: workflow-management, tasks 4.1-4.9).</summary>
public sealed class WorkflowCatalog
{
    private readonly AppPaths _paths;

    public WorkflowCatalog(AppPaths paths)
    {
        _paths = paths;
    }

    public async Task<List<WorkflowDefinition>> ListAsync(CancellationToken ct = default)
    {
        var result = new List<WorkflowDefinition>();
        if (!Directory.Exists(_paths.WorkflowsDir)) return result;
        foreach (var dir in Directory.GetDirectories(_paths.WorkflowsDir))
        {
            var id = Path.GetFileName(dir);
            var def = await JsonDefaults.ReadAsync<WorkflowDefinition>(_paths.WorkflowJson(id), ct).ConfigureAwait(false);
            if (def is not null) result.Add(def);
        }
        return result.OrderBy(w => w.DisplayName).ToList();
    }

    public bool Exists(string workflowId) => Directory.Exists(_paths.WorkflowDir(workflowId));

    public async Task<WorkflowDefinition> CreateAsync(string id, string displayName, string description, IEnumerable<string>? sourceRoots = null, CancellationToken ct = default)
    {
        if (Exists(id)) throw new InvalidOperationException($"Workflow '{id}' already exists.");
        Directory.CreateDirectory(_paths.WorkflowDir(id));
        Directory.CreateDirectory(_paths.SkillsDir(id));

        var def = new WorkflowDefinition
        {
            Id = id,
            DisplayName = displayName,
            Description = description,
            SourceRoots = sourceRoots?.ToList() ?? new List<string>(),
            CreatedAt = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ"),
        };
        await JsonDefaults.WriteAsync(_paths.WorkflowJson(id), def, ct).ConfigureAwait(false);
        await JsonDefaults.WriteAsync(_paths.ManifestJson(id), new WorkflowManifest(), ct).ConfigureAwait(false);
        await JsonDefaults.WriteAsync(_paths.LayoutJson(id), new WorkflowLayout(), ct).ConfigureAwait(false);
        await File.WriteAllTextAsync(_paths.SchemaJson(id), "{\n  \"$schema\": \"http://json-schema.org/draft-07/schema#\",\n  \"type\": \"object\",\n  \"properties\": {}\n}\n", ct).ConfigureAwait(false);
        return def;
    }

    public async Task<WorkflowDefinition> CloneAsync(string sourceId, string newId, string? newDisplayName = null, CancellationToken ct = default)
    {
        if (!Exists(sourceId)) throw new InvalidOperationException($"Workflow '{sourceId}' does not exist.");
        if (Exists(newId)) throw new InvalidOperationException($"Workflow '{newId}' already exists.");

        CopyDirectory(_paths.WorkflowDir(sourceId), _paths.WorkflowDir(newId));

        var def = await JsonDefaults.ReadAsync<WorkflowDefinition>(_paths.WorkflowJson(newId), ct).ConfigureAwait(false)
            ?? throw new InvalidOperationException("Cloned workflow.json is missing.");
        def.Id = newId;
        def.DisplayName = newDisplayName ?? $"{def.DisplayName} (copy)";
        def.CreatedAt = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ");
        await JsonDefaults.WriteAsync(_paths.WorkflowJson(newId), def, ct).ConfigureAwait(false);
        return def;
    }

    public async Task RenameAsync(string workflowId, string displayName, string description, CancellationToken ct = default)
    {
        var def = await JsonDefaults.ReadAsync<WorkflowDefinition>(_paths.WorkflowJson(workflowId), ct).ConfigureAwait(false)
            ?? throw new InvalidOperationException($"Workflow '{workflowId}' does not exist.");
        def.DisplayName = displayName;
        def.Description = description;
        await JsonDefaults.WriteAsync(_paths.WorkflowJson(workflowId), def, ct).ConfigureAwait(false);
    }

    public async Task SetSourceRootsAsync(string workflowId, IEnumerable<string> sourceRoots, CancellationToken ct = default)
    {
        var def = await JsonDefaults.ReadAsync<WorkflowDefinition>(_paths.WorkflowJson(workflowId), ct).ConfigureAwait(false)
            ?? throw new InvalidOperationException($"Workflow '{workflowId}' does not exist.");
        def.SourceRoots = sourceRoots.ToList();
        await JsonDefaults.WriteAsync(_paths.WorkflowJson(workflowId), def, ct).ConfigureAwait(false);
    }

    /// <summary>Deletes a workflow's definition and, if present, its run history. Caller is responsible for the confirmation gate (task 4.5 / design.md Decision 8 & 12) -- this method performs the delete unconditionally.</summary>
    public void Delete(string workflowId, bool deleteRunHistory)
    {
        if (Directory.Exists(_paths.WorkflowDir(workflowId))) Directory.Delete(_paths.WorkflowDir(workflowId), recursive: true);
        if (deleteRunHistory && Directory.Exists(_paths.WorkflowStateDir(workflowId)))
            Directory.Delete(_paths.WorkflowStateDir(workflowId), recursive: true);
    }

    /// <summary>Packages workflow.json/manifest.json/skills/schema.json/layout.json into a portable .zip -- definition only, no .analysis-state run history (design.md Open Questions: leaning definition-only).</summary>
    public void Export(string workflowId, string destinationZipPath)
    {
        if (!Exists(workflowId)) throw new InvalidOperationException($"Workflow '{workflowId}' does not exist.");
        if (File.Exists(destinationZipPath)) File.Delete(destinationZipPath);
        ZipFile.CreateFromDirectory(_paths.WorkflowDir(workflowId), destinationZipPath, CompressionLevel.Optimal, includeBaseDirectory: false);
    }

    public async Task<WorkflowDefinition> ImportAsync(string sourceZipPath, string newId, CancellationToken ct = default)
    {
        if (Exists(newId)) throw new InvalidOperationException($"Workflow '{newId}' already exists.");
        Directory.CreateDirectory(_paths.WorkflowDir(newId));
        ZipFile.ExtractToDirectory(sourceZipPath, _paths.WorkflowDir(newId));

        var def = await JsonDefaults.ReadAsync<WorkflowDefinition>(_paths.WorkflowJson(newId), ct).ConfigureAwait(false)
            ?? throw new InvalidOperationException("Imported archive is missing workflow.json.");
        def.Id = newId;
        await JsonDefaults.WriteAsync(_paths.WorkflowJson(newId), def, ct).ConfigureAwait(false);
        return def;
    }

    private static void CopyDirectory(string sourceDir, string destDir)
    {
        Directory.CreateDirectory(destDir);
        foreach (var file in Directory.GetFiles(sourceDir))
            File.Copy(file, Path.Combine(destDir, Path.GetFileName(file)), overwrite: true);
        foreach (var dir in Directory.GetDirectories(sourceDir))
            CopyDirectory(dir, Path.Combine(destDir, Path.GetFileName(dir)));
    }
}
