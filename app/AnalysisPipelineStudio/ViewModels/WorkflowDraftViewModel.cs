using System.IO;
using AnalysisPipelineStudio.Core.Assistant;
using AnalysisPipelineStudio.Core.Workflows;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;

namespace AnalysisPipelineStudio.ViewModels;

/// <summary>
/// The in-memory draft shared by the stage editor and the canvas for the
/// selected workflow (task 4.10): edits accumulate here until the operator
/// explicitly saves or discards (task 4.11). Also the conflict-detection
/// point for task 4.12 -- if the chatbot writes to this workflow while a
/// dirty draft is open, ConflictWarning is set so the shell can surface it.
/// </summary>
public partial class WorkflowDraftViewModel : ObservableObject
{
    private readonly WorkflowEditorService _editor;
    private readonly ChatbotActionLog _actionLog;

    [ObservableProperty] private string? workflowId;
    [ObservableProperty] private WorkflowManifest manifest = new();
    [ObservableProperty] private WorkflowLayout layout = new();
    [ObservableProperty] private bool isDirty;
    [ObservableProperty] private string? conflictWarning;
    [ObservableProperty] private string? statusMessage;

    public WorkflowDraftViewModel(WorkflowEditorService editor, ChatbotActionLog actionLog)
    {
        _editor = editor;
        _actionLog = actionLog;
        _actionLog.EntryAdded += OnChatbotAction;
    }

    public async Task LoadAsync(string? id)
    {
        WorkflowId = id;
        ConflictWarning = null;
        if (id is null) { Manifest = new(); Layout = new(); IsDirty = false; return; }
        Manifest = await _editor.LoadManifestAsync(id).ConfigureAwait(false);
        Layout = await _editor.LoadLayoutAsync(id).ConfigureAwait(false);
        IsDirty = false;
    }

    public void MarkDirty() => IsDirty = true;

    [RelayCommand]
    private async Task SaveAsync()
    {
        if (WorkflowId is null) return;
        var result = await _editor.SaveManifestAsync(WorkflowId, Manifest).ConfigureAwait(false);
        if (!result.Success) { StatusMessage = "Save failed: " + string.Join("; ", result.Errors); return; }
        await _editor.SaveLayoutAsync(WorkflowId, Layout).ConfigureAwait(false);
        await EnsureSkillFilesExistAsync().ConfigureAwait(false);
        IsDirty = false;
        StatusMessage = "Saved.";
    }

    /// <summary>Stages/steps added on the canvas or in the stage editor only mutate this in-memory draft (design.md Decision 16); a brand-new step's SKILL.md is created at save time so a discarded draft never leaves an orphaned file behind.</summary>
    private async Task EnsureSkillFilesExistAsync()
    {
        foreach (var (_, step) in Manifest.AllStepsInOrder())
        {
            var path = System.IO.Path.Combine(_editor.Paths.WorkflowDir(WorkflowId!), step.SkillPath.Replace('/', System.IO.Path.DirectorySeparatorChar));
            if (File.Exists(path)) continue;
            var doc = new Core.Skills.SkillDocument { FrontmatterName = step.Id, FrontmatterDescription = step.DisplayName, Title = step.DisplayName };
            doc.SetSection("Role", "");
            await _editor.SaveSkillAsync(WorkflowId!, step, doc).ConfigureAwait(false);
        }
    }

    [RelayCommand]
    private async Task DiscardAsync() => await LoadAsync(WorkflowId).ConfigureAwait(false);

    private void OnChatbotAction(ChatbotActionLogEntry entry)
    {
        if (IsDirty && entry.Succeeded && entry.WorkflowId == WorkflowId)
            ConflictWarning = $"The assistant just changed this workflow ({entry.Summary}) while you have unsaved edits open. Save or discard your draft, then reload to see its change.";
    }
}
