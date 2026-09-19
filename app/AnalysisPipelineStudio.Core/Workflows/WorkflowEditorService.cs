using System.Text.Json.Nodes;
using AnalysisPipelineStudio.Core.Engine;
using AnalysisPipelineStudio.Core.Json;
using AnalysisPipelineStudio.Core.Skills;

namespace AnalysisPipelineStudio.Core.Workflows;

public sealed record SaveResult(bool Success, IReadOnlyList<string> Errors)
{
    public static readonly SaveResult Ok = new(true, Array.Empty<string>());
    public static SaveResult Fail(params string[] errors) => new(false, errors);
}

/// <summary>
/// The one save/validation entry point for structural workflow edits --
/// manifest (stages/steps/overrides), layout, and schema mapping -- shared by
/// the stage editor (section 12), the canvas (section 13), and the chatbot's
/// direct-write actions (section 6), so every caller gets the same
/// validation floor (task 12.7, design.md Decision 4/8).
/// </summary>
public sealed class WorkflowEditorService
{
    private readonly AppPaths _paths;

    public AppPaths Paths => _paths;

    public WorkflowEditorService(AppPaths paths)
    {
        _paths = paths;
    }

    public async Task<WorkflowManifest> LoadManifestAsync(string workflowId, CancellationToken ct = default) =>
        await JsonDefaults.ReadAsync<WorkflowManifest>(_paths.ManifestJson(workflowId), ct).ConfigureAwait(false)
        ?? throw new InvalidOperationException($"No manifest for workflow '{workflowId}'.");

    public async Task<WorkflowLayout> LoadLayoutAsync(string workflowId, CancellationToken ct = default) =>
        await JsonDefaults.ReadAsync<WorkflowLayout>(_paths.LayoutJson(workflowId), ct).ConfigureAwait(false)
        ?? new WorkflowLayout();

    public async Task<SaveResult> SaveManifestAsync(string workflowId, WorkflowManifest manifest, CancellationToken ct = default)
    {
        var errors = Validate(manifest);
        if (errors.Count > 0) return SaveResult.Fail(errors.ToArray());
        await JsonDefaults.WriteAsync(_paths.ManifestJson(workflowId), manifest, ct).ConfigureAwait(false);
        return SaveResult.Ok;
    }

    /// <summary>Drag-to-reposition writes only to layout.json, never manifest.json (design.md Decision 14).</summary>
    public Task SaveLayoutAsync(string workflowId, WorkflowLayout layout, CancellationToken ct = default) =>
        JsonDefaults.WriteAsync(_paths.LayoutJson(workflowId), layout, ct);

    public async Task<SaveResult> AddStageAsync(string workflowId, WorkflowManifest manifest, string stageId, string displayName, CancellationToken ct = default)
    {
        if (manifest.Stages.Any(s => s.Id == stageId)) return SaveResult.Fail($"Stage '{stageId}' already exists.");
        manifest.Stages.Add(new StageDefinition { Id = stageId, DisplayName = displayName, Order = manifest.Stages.Count });
        return await SaveManifestAsync(workflowId, manifest, ct).ConfigureAwait(false);
    }

    public async Task<SaveResult> AddStepAsync(string workflowId, WorkflowManifest manifest, string stageId, string stepId, string displayName, string initialPromptBody, CancellationToken ct = default)
    {
        var stage = manifest.Stages.FirstOrDefault(s => s.Id == stageId);
        if (stage is null) return SaveResult.Fail($"Stage '{stageId}' does not exist.");
        if (stage.Steps.Any(s => s.Id == stepId)) return SaveResult.Fail($"Step '{stepId}' already exists in stage '{stageId}'.");

        var skillRelPath = $"skills/{stageId}/{stepId}/SKILL.md";
        var skillDoc = new SkillDocument { FrontmatterName = stepId, FrontmatterDescription = displayName, Title = displayName };
        skillDoc.SetSection("Role", initialPromptBody);
        var skillPath = Path.Combine(_paths.WorkflowDir(workflowId), skillRelPath.Replace('/', Path.DirectorySeparatorChar));
        Directory.CreateDirectory(Path.GetDirectoryName(skillPath)!);
        await File.WriteAllTextAsync(skillPath, skillDoc.ToMarkdown(), ct).ConfigureAwait(false);

        stage.Steps.Add(new StepDefinition { Id = stepId, DisplayName = displayName, Order = stage.Steps.Count, SkillPath = skillRelPath });
        return await SaveManifestAsync(workflowId, manifest, ct).ConfigureAwait(false);
    }

    /// <summary>Removing a stage/step is allowed unconditionally here -- the confirmation-if-completed-state gate (task 12.3/6.5) is the caller's responsibility, since only the caller knows whether to prompt the operator.</summary>
    public async Task<SaveResult> RemoveStageAsync(string workflowId, WorkflowManifest manifest, string stageId, WorkflowLayout layout, CancellationToken ct = default)
    {
        var stage = manifest.Stages.FirstOrDefault(s => s.Id == stageId);
        if (stage is null) return SaveResult.Fail($"Stage '{stageId}' does not exist.");
        manifest.Stages.Remove(stage);
        layout.Stages.Remove(stageId);
        foreach (var step in stage.Steps) layout.Steps.Remove(WorkflowLayout.StepKey(stageId, step.Id));
        await SaveLayoutAsync(workflowId, layout, ct).ConfigureAwait(false);
        return await SaveManifestAsync(workflowId, manifest, ct).ConfigureAwait(false);
    }

    public async Task<SaveResult> RemoveStepAsync(string workflowId, WorkflowManifest manifest, string stageId, string stepId, WorkflowLayout layout, CancellationToken ct = default)
    {
        var stage = manifest.Stages.FirstOrDefault(s => s.Id == stageId);
        var step = stage?.Steps.FirstOrDefault(s => s.Id == stepId);
        if (stage is null || step is null) return SaveResult.Fail($"Step '{stageId}.{stepId}' does not exist.");
        stage.Steps.Remove(step);
        layout.Steps.Remove(WorkflowLayout.StepKey(stageId, stepId));
        await SaveLayoutAsync(workflowId, layout, ct).ConfigureAwait(false);
        return await SaveManifestAsync(workflowId, manifest, ct).ConfigureAwait(false);
    }

    public async Task<SaveResult> ReorderStagesAsync(string workflowId, WorkflowManifest manifest, IReadOnlyList<string> orderedStageIds, CancellationToken ct = default)
    {
        for (var i = 0; i < orderedStageIds.Count; i++)
        {
            var stage = manifest.Stages.FirstOrDefault(s => s.Id == orderedStageIds[i]);
            if (stage is null) return SaveResult.Fail($"Stage '{orderedStageIds[i]}' does not exist.");
            stage.Order = i;
        }
        return await SaveManifestAsync(workflowId, manifest, ct).ConfigureAwait(false);
    }

    public async Task<SaveResult> ReorderStepsAsync(string workflowId, WorkflowManifest manifest, string stageId, IReadOnlyList<string> orderedStepIds, CancellationToken ct = default)
    {
        var stage = manifest.Stages.FirstOrDefault(s => s.Id == stageId);
        if (stage is null) return SaveResult.Fail($"Stage '{stageId}' does not exist.");
        for (var i = 0; i < orderedStepIds.Count; i++)
        {
            var step = stage.Steps.FirstOrDefault(s => s.Id == orderedStepIds[i]);
            if (step is null) return SaveResult.Fail($"Step '{orderedStepIds[i]}' does not exist in stage '{stageId}'.");
            step.Order = i;
        }
        return await SaveManifestAsync(workflowId, manifest, ct).ConfigureAwait(false);
    }

    public async Task<SaveResult> SetOverridesAsync(string workflowId, WorkflowManifest manifest, string stageId, string? stepId, ModelOverrides overrides, CancellationToken ct = default)
    {
        var stage = manifest.Stages.FirstOrDefault(s => s.Id == stageId);
        if (stage is null) return SaveResult.Fail($"Stage '{stageId}' does not exist.");
        if (stepId is null) { stage.Overrides = overrides; }
        else
        {
            var step = stage.Steps.FirstOrDefault(s => s.Id == stepId);
            if (step is null) return SaveResult.Fail($"Step '{stepId}' does not exist in stage '{stageId}'.");
            step.Overrides = overrides;
        }
        return await SaveManifestAsync(workflowId, manifest, ct).ConfigureAwait(false);
    }

    public async Task<SkillDocument> LoadSkillAsync(string workflowId, StepDefinition step, CancellationToken ct = default)
    {
        var path = Path.Combine(_paths.WorkflowDir(workflowId), step.SkillPath.Replace('/', Path.DirectorySeparatorChar));
        var text = File.Exists(path) ? await File.ReadAllTextAsync(path, ct).ConfigureAwait(false) : "";
        return SkillDocument.Parse(text);
    }

    public Task SaveSkillAsync(string workflowId, StepDefinition step, SkillDocument doc, CancellationToken ct = default)
    {
        var path = Path.Combine(_paths.WorkflowDir(workflowId), step.SkillPath.Replace('/', Path.DirectorySeparatorChar));
        Directory.CreateDirectory(Path.GetDirectoryName(path)!);
        return File.WriteAllTextAsync(path, doc.ToMarkdown(), ct);
    }

    /// <summary>Sets/updates a schema node's x-producedBy mapping by JSON Pointer, validating the target step exists first (task 14.2/14.5).</summary>
    public async Task<SaveResult> SetSchemaMappingAsync(string workflowId, WorkflowManifest manifest, string jsonPointer, string stageId, string stepId, CancellationToken ct = default)
    {
        if (manifest.FindStep(stepId) is null) return SaveResult.Fail($"'{stageId}.{stepId}' does not reference an existing step.");
        var schemaPath = _paths.SchemaJson(workflowId);
        var root = JsonNode.Parse(await File.ReadAllTextAsync(schemaPath, ct).ConfigureAwait(false))!;
        var target = ResolvePointer(root, jsonPointer);
        if (target is not JsonObject obj) return SaveResult.Fail($"Schema pointer '{jsonPointer}' does not resolve to an object node.");
        obj["x-producedBy"] = $"{stageId}.{stepId}";
        await File.WriteAllTextAsync(schemaPath, root.ToJsonString(new System.Text.Json.JsonSerializerOptions { WriteIndented = true }) + "\n", ct).ConfigureAwait(false);
        return SaveResult.Ok;
    }

    /// <summary>Every x-producedBy in the schema must reference an existing stage.step id -- non-blocking warning surfaced by the caller, save is rejected only when explicitly requested (task 14.4/14.5).</summary>
    public async Task<List<string>> FindDanglingSchemaMappingsAsync(string workflowId, WorkflowManifest manifest, CancellationToken ct = default)
    {
        var schemaPath = _paths.SchemaJson(workflowId);
        if (!File.Exists(schemaPath)) return new List<string>();
        var root = JsonNode.Parse(await File.ReadAllTextAsync(schemaPath, ct).ConfigureAwait(false))!;
        var validIds = manifest.AllStepsInOrder().Select(t => $"{t.Stage.Id}.{t.Step.Id}").ToHashSet();
        return OutputMerger.FindDanglingMappings(root, validIds);
    }

    private static JsonNode? ResolvePointer(JsonNode root, string pointer)
    {
        var current = root;
        foreach (var segment in pointer.Split('/', StringSplitOptions.RemoveEmptyEntries))
        {
            if (current is JsonObject obj && obj.TryGetPropertyValue(segment, out var next)) current = next;
            else return null;
        }
        return current;
    }

    private static List<string> Validate(WorkflowManifest manifest)
    {
        var errors = new List<string>();
        var stageIds = new HashSet<string>();
        foreach (var stage in manifest.Stages)
        {
            if (string.IsNullOrWhiteSpace(stage.Id)) errors.Add("A stage is missing its id.");
            else if (!stageIds.Add(stage.Id)) errors.Add($"Duplicate stage id '{stage.Id}'.");

            var stepIds = new HashSet<string>();
            foreach (var step in stage.Steps)
            {
                if (string.IsNullOrWhiteSpace(step.Id)) errors.Add($"A step in stage '{stage.Id}' is missing its id.");
                else if (!stepIds.Add(step.Id)) errors.Add($"Duplicate step id '{step.Id}' in stage '{stage.Id}'.");
                if (string.IsNullOrWhiteSpace(step.SkillPath)) errors.Add($"Step '{stage.Id}.{step.Id}' is missing its SKILL.md path.");
            }
        }
        return errors;
    }
}
