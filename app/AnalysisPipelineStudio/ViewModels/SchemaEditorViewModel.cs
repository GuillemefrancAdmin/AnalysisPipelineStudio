using System.Collections.ObjectModel;
using System.IO;
using System.Text.Json;
using System.Text.Json.Nodes;
using AnalysisPipelineStudio.Core.Engine;
using AnalysisPipelineStudio.Core.Hosting;
using AnalysisPipelineStudio.Core.Workflows;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;

namespace AnalysisPipelineStudio.ViewModels;

public partial class SchemaNodeViewModel : ObservableObject
{
    public required string Name { get; init; }
    public required string JsonPointer { get; init; }
    public required string TypeText { get; init; }
    public ObservableCollection<SchemaNodeViewModel> Children { get; } = new();

    [ObservableProperty] private string? producedBy; // "stageId.stepId" or null
}

/// <summary>Structured schema tree editor with node-to-step mapping (spec: output-schema-editor, tasks 14.1-14.6).</summary>
public partial class SchemaEditorViewModel : ObservableObject
{
    private readonly PipelineHostedService _host;
    private readonly WorkflowEditorService _editor;
    private JsonNode? _root;

    [ObservableProperty] private string? workflowId;
    [ObservableProperty] private string rawJson = "";
    [ObservableProperty] private bool useRawView;
    [ObservableProperty] private string? statusMessage;
    [ObservableProperty] private SchemaNodeViewModel? selectedNode;

    public ObservableCollection<SchemaNodeViewModel> RootNodes { get; } = new();
    public ObservableCollection<string> UnmappedPointers { get; } = new(); // task 14.4, non-blocking
    public ObservableCollection<string> AvailableStepIds { get; } = new(); // "stageId.stepId"
    public ObservableCollection<string> AvailableStageIds { get; } = new();

    public SchemaEditorViewModel(PipelineHostedService host)
    {
        _host = host;
        _editor = new WorkflowEditorService(host.Paths);
    }

    public async Task OnWorkflowSelectedAsync(string? id)
    {
        WorkflowId = id;
        RootNodes.Clear();
        UnmappedPointers.Clear();
        AvailableStepIds.Clear();
        if (id is null) return;

        var path = _host.Paths.SchemaJson(id);
        RawJson = File.Exists(path) ? await File.ReadAllTextAsync(path).ConfigureAwait(false) : "{}";
        _root = JsonNode.Parse(RawJson) ?? new JsonObject();

        var manifest = await _editor.LoadManifestAsync(id).ConfigureAwait(false);
        foreach (var (stage, step) in manifest.AllStepsInOrder()) AvailableStepIds.Add($"{stage.Id}.{step.Id}");
        foreach (var stage in manifest.OrderedStages()) AvailableStageIds.Add(stage.Id);

        BuildTree();
        RefreshUnmapped();
    }

    private void BuildTree()
    {
        RootNodes.Clear();
        if (_root is JsonObject obj && obj.TryGetPropertyValue("properties", out var props) && props is JsonObject propsObj)
            foreach (var (name, child) in propsObj)
                RootNodes.Add(BuildNode(name, $"/properties/{name}", child));
    }

    private SchemaNodeViewModel BuildNode(string name, string pointer, JsonNode? node)
    {
        var obj = node as JsonObject;
        var type = obj?["type"]?.GetValue<string>() ?? "object";
        var producedBy = obj?["x-producedBy"]?.GetValue<string>();
        var vm = new SchemaNodeViewModel { Name = name, JsonPointer = pointer, TypeText = type, ProducedBy = producedBy };

        if (obj?["properties"] is JsonObject childProps)
            foreach (var (childName, child) in childProps)
                vm.Children.Add(BuildNode(childName, $"{pointer}/properties/{childName}", child));
        else if (obj?["items"] is JsonObject items)
            vm.Children.Add(BuildNode("[]", $"{pointer}/items", items));

        return vm;
    }

    private void RefreshUnmapped()
    {
        UnmappedPointers.Clear();
        if (_root is null) return;
        var mapped = OutputMerger.FindMappings(_root).Select(m => m.JsonPointer).ToHashSet();
        void Walk(SchemaNodeViewModel n)
        {
            if (n.ProducedBy is null && n.Children.Count == 0) UnmappedPointers.Add(n.JsonPointer);
            foreach (var c in n.Children) Walk(c);
        }
        foreach (var n in RootNodes) Walk(n);
    }

    [RelayCommand]
    private void SetMapping(string stepId)
    {
        if (SelectedNode is null || _root is null || string.IsNullOrEmpty(stepId)) return;
        var target = ResolvePointer(_root, SelectedNode.JsonPointer);
        if (target is not JsonObject obj) return;
        obj["x-producedBy"] = stepId;
        SelectedNode.ProducedBy = stepId;
        RefreshUnmapped();
    }

    /// <summary>Scaffolds a new step pre-filled from the selected unmapped node's shape and wires the mapping (task 14.3). Caller (the view) is responsible for navigating to the stage editor afterward so the operator can flesh out the step's prompt.</summary>
    [RelayCommand]
    private async Task CreateStepFromNodeAsync(string stageId)
    {
        if (SelectedNode is null || WorkflowId is null || string.IsNullOrWhiteSpace(stageId)) return;
        var manifest = await _editor.LoadManifestAsync(WorkflowId).ConfigureAwait(false);
        var stepId = SelectedNode.Name.Replace("[]", "item");
        var prompt = $"Produce the \"{SelectedNode.Name}\" field of the workflow's output schema (type: {SelectedNode.TypeText}).";
        var result = await _editor.AddStepAsync(WorkflowId, manifest, stageId, stepId, SelectedNode.Name, prompt).ConfigureAwait(false);
        if (!result.Success) { StatusMessage = string.Join("; ", result.Errors); return; }

        SetMapping($"{stageId}.{stepId}");
        AvailableStepIds.Add($"{stageId}.{stepId}");
        await SaveAsync().ConfigureAwait(false);
    }

    [RelayCommand]
    private async Task SaveAsync()
    {
        if (WorkflowId is null || _root is null) return;

        var text = UseRawView ? RawJson : _root.ToJsonString(new JsonSerializerOptions { WriteIndented = true });
        try
        {
            // Well-formedness check (task 14.5, part 1) -- throws on malformed JSON Schema syntax.
            Json.Schema.JsonSchema.FromText(text);
        }
        catch (Exception ex)
        {
            StatusMessage = $"Schema is not well-formed: {ex.Message}";
            return;
        }

        _root = JsonNode.Parse(text);
        var manifest = await _editor.LoadManifestAsync(WorkflowId).ConfigureAwait(false);
        var validIds = manifest.AllStepsInOrder().Select(t => $"{t.Stage.Id}.{t.Step.Id}").ToHashSet();
        var dangling = OutputMerger.FindDanglingMappings(_root!, validIds);
        if (dangling.Count > 0)
        {
            StatusMessage = "Rejected: dangling x-producedBy reference(s) at " + string.Join(", ", dangling);
            return;
        }

        await File.WriteAllTextAsync(_host.Paths.SchemaJson(WorkflowId), text + "\n").ConfigureAwait(false);
        RawJson = text;
        BuildTree();
        RefreshUnmapped();
        StatusMessage = "Saved.";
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
}
