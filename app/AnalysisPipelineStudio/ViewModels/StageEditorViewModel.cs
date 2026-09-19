using AnalysisPipelineStudio.Core.Hosting;
using AnalysisPipelineStudio.Core.Skills;
using AnalysisPipelineStudio.Core.Workflows;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;

namespace AnalysisPipelineStudio.ViewModels;

/// <summary>Stage/step definition editor (spec: stage-definition-editor, tasks 12.1-12.6). Structural edits (add/remove/reorder) mutate the shared draft in memory; SKILL.md content is read/written immediately per step since it's a separate file from manifest.json.</summary>
public partial class StageEditorViewModel : ObservableObject
{
    private readonly PipelineHostedService _host;
    private readonly WorkflowEditorService _editor;

    public WorkflowDraftViewModel Draft { get; }

    [ObservableProperty] private StageDefinition? selectedStage;
    [ObservableProperty] private StepDefinition? selectedStep;
    [ObservableProperty] private SkillDocument? currentSkill;
    [ObservableProperty] private string roleText = "";
    [ObservableProperty] private string missionText = "";
    [ObservableProperty] private string inputsText = "";
    [ObservableProperty] private string responsibilitiesText = "";
    [ObservableProperty] private string workflowText = "";
    [ObservableProperty] private string expectedOutputText = "";
    [ObservableProperty] private string qualityRulesText = "";
    [ObservableProperty] private string rawMarkdown = "";
    [ObservableProperty] private bool useRawEditor;
    [ObservableProperty] private string newStageId = "";
    [ObservableProperty] private string newStepId = "";

    public StageEditorViewModel(PipelineHostedService host, WorkflowDraftViewModel draft)
    {
        _host = host;
        _editor = new WorkflowEditorService(host.Paths);
        Draft = draft;
    }

    partial void OnSelectedStepChanged(StepDefinition? value) => _ = LoadSkillAsync(value);

    private async Task LoadSkillAsync(StepDefinition? step)
    {
        if (step is null || Draft.WorkflowId is null) { CurrentSkill = null; return; }
        var doc = await _editor.LoadSkillAsync(Draft.WorkflowId, step).ConfigureAwait(false);
        CurrentSkill = doc;
        RoleText = doc.GetSection("Role") ?? "";
        MissionText = doc.GetSection("Mission") ?? "";
        InputsText = doc.GetSection("Inputs") ?? "";
        ResponsibilitiesText = doc.GetSection("Responsibilities") ?? "";
        WorkflowText = doc.GetSection("Workflow") ?? "";
        ExpectedOutputText = doc.GetSection("Expected output") ?? "";
        QualityRulesText = doc.GetSection("Quality rules") ?? "";
        RawMarkdown = doc.ToMarkdown();
        UseRawEditor = !doc.IsFullyStructured; // task 12.5: fall back to raw editing when content doesn't fit the known sections
    }

    [RelayCommand]
    private async Task SaveSkillAsync()
    {
        if (SelectedStep is null || Draft.WorkflowId is null) return;
        SkillDocument doc;
        if (UseRawEditor)
        {
            doc = SkillDocument.Parse(RawMarkdown);
        }
        else
        {
            doc = CurrentSkill ?? new SkillDocument();
            doc.SetSection("Role", RoleText);
            doc.SetSection("Mission", MissionText);
            doc.SetSection("Inputs", InputsText);
            doc.SetSection("Responsibilities", ResponsibilitiesText);
            doc.SetSection("Workflow", WorkflowText);
            doc.SetSection("Expected output", ExpectedOutputText);
            doc.SetSection("Quality rules", QualityRulesText);
        }
        await _editor.SaveSkillAsync(Draft.WorkflowId, SelectedStep, doc).ConfigureAwait(false);
        CurrentSkill = doc;
    }

    [RelayCommand]
    private void AddStage()
    {
        if (string.IsNullOrWhiteSpace(NewStageId) || Draft.Manifest.Stages.Any(s => s.Id == NewStageId)) return;
        Draft.Manifest.Stages.Add(new StageDefinition { Id = NewStageId, DisplayName = NewStageId, Order = Draft.Manifest.Stages.Count });
        Draft.MarkDirty();
        NewStageId = "";
    }

    [RelayCommand]
    private void AddStep()
    {
        if (SelectedStage is null || string.IsNullOrWhiteSpace(NewStepId) || SelectedStage.Steps.Any(s => s.Id == NewStepId)) return;
        SelectedStage.Steps.Add(new StepDefinition
        {
            Id = NewStepId,
            DisplayName = NewStepId,
            Order = SelectedStage.Steps.Count,
            SkillPath = $"skills/{SelectedStage.Id}/{NewStepId}/SKILL.md",
        });
        Draft.MarkDirty();
        NewStepId = "";
    }

    /// <summary>Caller is expected to have already confirmed if this stage has recorded completions (task 12.3 / design.md Decision 8).</summary>
    [RelayCommand]
    private void RemoveStage(StageDefinition? stage)
    {
        stage ??= SelectedStage;
        if (stage is null) return;
        Draft.Manifest.Stages.Remove(stage);
        Draft.Layout.Stages.Remove(stage.Id);
        foreach (var step in stage.Steps) Draft.Layout.Steps.Remove(WorkflowLayout.StepKey(stage.Id, step.Id));
        Draft.MarkDirty();
    }

    [RelayCommand]
    private void RemoveStep(StepDefinition? step)
    {
        step ??= SelectedStep;
        if (step is null || SelectedStage is null) return;
        SelectedStage.Steps.Remove(step);
        Draft.Layout.Steps.Remove(WorkflowLayout.StepKey(SelectedStage.Id, step.Id));
        Draft.MarkDirty();
    }

    [RelayCommand]
    private void MoveStageUp(StageDefinition? stage) => Reorder(Draft.Manifest.Stages, stage, -1);

    [RelayCommand]
    private void MoveStageDown(StageDefinition? stage) => Reorder(Draft.Manifest.Stages, stage, 1);

    [RelayCommand]
    private void MoveStepUp(StepDefinition? step) { if (SelectedStage is not null) Reorder(SelectedStage.Steps, step, -1); }

    [RelayCommand]
    private void MoveStepDown(StepDefinition? step) { if (SelectedStage is not null) Reorder(SelectedStage.Steps, step, 1); }

    private void Reorder<T>(IList<T> list, T? item, int delta) where T : class
    {
        if (item is null) return;
        var idx = list.IndexOf(item);
        var newIdx = idx + delta;
        if (idx < 0 || newIdx < 0 || newIdx >= list.Count) return;
        (list[idx], list[newIdx]) = (list[newIdx], list[idx]);
        for (var i = 0; i < list.Count; i++)
        {
            if (list[i] is StageDefinition st) st.Order = i;
            else if (list[i] is StepDefinition step) step.Order = i;
        }
        Draft.MarkDirty();
    }
}
