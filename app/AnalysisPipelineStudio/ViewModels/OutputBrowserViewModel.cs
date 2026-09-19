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

public sealed class OutputNode
{
    public required string Name { get; init; }
    public required string FullPath { get; init; }
    public required bool IsDirectory { get; init; }
    public ObservableCollection<OutputNode> Children { get; } = new();
}

public sealed record ProvenanceRow(string FieldPath, string Value, string? ProducedBy);

/// <summary>
/// Locating and viewing generated per-file artifacts for the selected
/// workflow (spec: output-browser, tasks 15.1-15.6). Every path used here is
/// rooted at .analysis-state/&lt;workflow-id&gt;/outputs/ -- the workflow's
/// source root(s) and other workflows' outputs are never reachable from this
/// view model (task 15.6).
/// </summary>
public partial class OutputBrowserViewModel : ObservableObject
{
    private readonly PipelineHostedService _host;

    [ObservableProperty] private string? workflowId;
    [ObservableProperty] private string searchText = "";
    [ObservableProperty] private OutputNode? selectedNode;
    [ObservableProperty] private string previewText = "";
    [ObservableProperty] private string previewHtml = "";
    [ObservableProperty] private bool isMarkdownPreview;
    [ObservableProperty] private bool isJsonPreview;

    public ObservableCollection<OutputNode> Roots { get; } = new();
    public ObservableCollection<OutputNode> SearchResults { get; } = new();
    public ObservableCollection<ProvenanceRow> Provenance { get; } = new(); // task 15.5

    public OutputBrowserViewModel(PipelineHostedService host)
    {
        _host = host;
    }

    public Task OnWorkflowSelectedAsync(string? id)
    {
        WorkflowId = id;
        Roots.Clear();
        if (id is null) return Task.CompletedTask;

        var outputsDir = _host.Paths.OutputsDir(id);
        Directory.CreateDirectory(outputsDir);
        foreach (var entry in BuildTree(outputsDir)) Roots.Add(entry);
        return Task.CompletedTask;
    }

    private static IEnumerable<OutputNode> BuildTree(string dir)
    {
        foreach (var subDir in Directory.GetDirectories(dir).OrderBy(d => d))
        {
            var node = new OutputNode { Name = Path.GetFileName(subDir), FullPath = subDir, IsDirectory = true };
            foreach (var child in BuildTree(subDir)) node.Children.Add(child);
            yield return node;
        }
        foreach (var file in Directory.GetFiles(dir).OrderBy(f => f))
            yield return new OutputNode { Name = Path.GetFileName(file), FullPath = file, IsDirectory = false };
    }

    /// <summary>"View output" jump from a completed queue entry (task 15.2).</summary>
    public void NavigateToFileOutputs(string sourceRelativePath)
    {
        if (WorkflowId is null) return;
        var outDir = Path.Combine(_host.Paths.OutputsDir(WorkflowId), Path.GetDirectoryName(sourceRelativePath) ?? "");
        SearchText = Path.GetFileName(sourceRelativePath);
        Search();
        var match = SearchResults.FirstOrDefault();
        if (match is not null) OpenNode(match);
    }

    [RelayCommand]
    private void Search()
    {
        SearchResults.Clear();
        if (WorkflowId is null || string.IsNullOrWhiteSpace(SearchText)) return;
        void Walk(IEnumerable<OutputNode> nodes)
        {
            foreach (var node in nodes)
            {
                if (node.Name.Contains(SearchText, StringComparison.OrdinalIgnoreCase)) SearchResults.Add(node);
                Walk(node.Children);
            }
        }
        Walk(Roots);
    }

    partial void OnSelectedNodeChanged(OutputNode? value)
    {
        if (value is not null && !value.IsDirectory) OpenNode(value);
    }

    private void OpenNode(OutputNode node)
    {
        SelectedNode = node;
        Provenance.Clear();
        IsMarkdownPreview = false;
        IsJsonPreview = false;
        PreviewHtml = "";

        var ext = Path.GetExtension(node.FullPath).ToLowerInvariant();
        PreviewText = File.ReadAllText(node.FullPath);

        if (ext == ".md")
        {
            IsMarkdownPreview = true;
            PreviewHtml = Markdig.Markdown.ToHtml(PreviewText);
        }
        else if (ext == ".json")
        {
            IsJsonPreview = true;
            try
            {
                var parsed = JsonNode.Parse(PreviewText);
                PreviewText = parsed?.ToJsonString(new JsonSerializerOptions { WriteIndented = true }) ?? PreviewText;
                _ = LoadProvenanceAsync(parsed);
            }
            catch { /* not valid JSON -- show raw text as-is */ }
        }
    }

    /// <summary>Field-to-step provenance using the workflow's schema.json node-to-step mapping (task 15.5).</summary>
    private async Task LoadProvenanceAsync(JsonNode? outputRoot)
    {
        Provenance.Clear();
        if (WorkflowId is null || outputRoot is null) return;
        var schemaPath = _host.Paths.SchemaJson(WorkflowId);
        if (!File.Exists(schemaPath)) return;

        var schemaRoot = JsonNode.Parse(await File.ReadAllTextAsync(schemaPath).ConfigureAwait(false));
        if (schemaRoot is null) return;
        var mappings = OutputMerger.FindMappings(schemaRoot).ToDictionary(m => m.JsonPointer.Replace("/properties/", "/"), m => $"{m.StageId}.{m.StepId}");

        void Walk(JsonNode? node, string pointer, string fieldPath)
        {
            if (node is JsonObject obj)
                foreach (var (name, child) in obj)
                    Walk(child, $"{pointer}/{name}", string.IsNullOrEmpty(fieldPath) ? name : $"{fieldPath}.{name}");
            else
                Provenance.Add(new ProvenanceRow(fieldPath, node?.ToJsonString() ?? "null", mappings.GetValueOrDefault(pointer)));
        }
        Walk(outputRoot, "", "");
    }
}
