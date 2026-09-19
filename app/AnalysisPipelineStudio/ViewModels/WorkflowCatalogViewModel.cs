using System.Collections.ObjectModel;
using System.IO;
using AnalysisPipelineStudio.Core.Hosting;
using AnalysisPipelineStudio.Core.Workflows;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using Microsoft.Win32;

namespace AnalysisPipelineStudio.ViewModels;

/// <summary>Workflow gallery/catalog (spec: workflow-management, tasks 4.1-4.9).</summary>
public partial class WorkflowCatalogViewModel : ObservableObject
{
    private readonly PipelineHostedService _host;
    private readonly MainViewModel _main;

    public ObservableCollection<WorkflowDefinition> Workflows { get; } = new();

    [ObservableProperty] private WorkflowDefinition? selected;
    [ObservableProperty] private string newWorkflowId = "";
    [ObservableProperty] private string newWorkflowDisplayName = "";
    [ObservableProperty] private string newWorkflowDescription = "";
    [ObservableProperty] private string sourceRootsText = "";
    [ObservableProperty] private string? statusMessage;

    public WorkflowCatalogViewModel(PipelineHostedService host, MainViewModel main)
    {
        _host = host;
        _main = main;
    }

    public async Task RefreshAsync()
    {
        var list = await _host.Catalog.ListAsync().ConfigureAwait(false);
        Workflows.Clear();
        foreach (var w in list) Workflows.Add(w);
    }

    partial void OnSelectedChanged(WorkflowDefinition? value)
    {
        SourceRootsText = value is null ? "" : string.Join(";", value.SourceRoots);
        _main.SelectedWorkflowId = value?.Id;
    }

    [RelayCommand]
    private async Task CreateAsync()
    {
        if (string.IsNullOrWhiteSpace(NewWorkflowId)) { StatusMessage = "Workflow id is required."; return; }
        try
        {
            await _host.Catalog.CreateAsync(NewWorkflowId, string.IsNullOrWhiteSpace(NewWorkflowDisplayName) ? NewWorkflowId : NewWorkflowDisplayName, NewWorkflowDescription).ConfigureAwait(false);
            NewWorkflowId = ""; NewWorkflowDisplayName = ""; NewWorkflowDescription = "";
            await RefreshAsync().ConfigureAwait(false);
        }
        catch (Exception ex) { StatusMessage = ex.Message; }
    }

    [RelayCommand]
    private async Task CloneAsync()
    {
        if (Selected is null) return;
        try
        {
            var newId = $"{Selected.Id}-copy";
            await _host.Catalog.CloneAsync(Selected.Id, newId).ConfigureAwait(false);
            await RefreshAsync().ConfigureAwait(false);
        }
        catch (Exception ex) { StatusMessage = ex.Message; }
    }

    [RelayCommand]
    private async Task RenameAsync()
    {
        if (Selected is null) return;
        await _host.Catalog.RenameAsync(Selected.Id, Selected.DisplayName, Selected.Description).ConfigureAwait(false);
        await RefreshAsync().ConfigureAwait(false);
    }

    /// <summary>Caller (the view) is expected to have already shown a confirmation dialog -- this command performs the delete unconditionally, matching WorkflowCatalog.Delete's contract (task 4.5).</summary>
    [RelayCommand]
    private async Task DeleteConfirmedAsync(bool deleteRunHistory)
    {
        if (Selected is null) return;
        _host.Catalog.Delete(Selected.Id, deleteRunHistory);
        Selected = null;
        await RefreshAsync().ConfigureAwait(false);
    }

    [RelayCommand]
    private async Task SaveSourceRootsAsync()
    {
        if (Selected is null) return;
        var roots = SourceRootsText.Split(';', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries);
        await _host.Catalog.SetSourceRootsAsync(Selected.Id, roots).ConfigureAwait(false);
        await RefreshAsync().ConfigureAwait(false);
    }

    [RelayCommand]
    private void Export()
    {
        if (Selected is null) return;
        var dialog = new SaveFileDialog { FileName = $"{Selected.Id}.zip", Filter = "Workflow package (*.zip)|*.zip" };
        if (dialog.ShowDialog() == true)
        {
            try { _host.Catalog.Export(Selected.Id, dialog.FileName); StatusMessage = $"Exported to {dialog.FileName}"; }
            catch (Exception ex) { StatusMessage = ex.Message; }
        }
    }

    [RelayCommand]
    private async Task ImportAsync()
    {
        var dialog = new OpenFileDialog { Filter = "Workflow package (*.zip)|*.zip" };
        if (dialog.ShowDialog() == true)
        {
            var newId = Path.GetFileNameWithoutExtension(dialog.FileName);
            try
            {
                await _host.Catalog.ImportAsync(dialog.FileName, newId).ConfigureAwait(false);
                await RefreshAsync().ConfigureAwait(false);
            }
            catch (Exception ex) { StatusMessage = ex.Message; }
        }
    }
}
