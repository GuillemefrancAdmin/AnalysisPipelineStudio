using AnalysisPipelineStudio.Core.Hosting;
using AnalysisPipelineStudio.Core.Workflows;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;

namespace AnalysisPipelineStudio.ViewModels;

/// <summary>The app shell: navigation + the active-workflow selection propagated to every scoped view (task 4.7).</summary>
public partial class MainViewModel : ObservableObject
{
    public PipelineHostedService Host { get; }

    [ObservableProperty] private object currentView;
    [ObservableProperty] private string? selectedWorkflowId;

    public WorkflowCatalogViewModel CatalogVm { get; }
    public WorkflowDraftViewModel DraftVm { get; }
    public StageEditorViewModel StageEditorVm { get; }
    public CanvasViewModel CanvasVm { get; }
    public SchemaEditorViewModel SchemaEditorVm { get; }
    public OutputBrowserViewModel OutputBrowserVm { get; }
    public DashboardViewModel DashboardVm { get; }
    public SchedulingViewModel SchedulingVm { get; }
    public ChatbotViewModel ChatbotVm { get; }
    public SetupWizardViewModel SettingsVm { get; }

    public MainViewModel(PipelineHostedService host)
    {
        Host = host;
        var editor = new WorkflowEditorService(host.Paths);
        var actionLog = new Core.Assistant.ChatbotActionLog();

        CatalogVm = new WorkflowCatalogViewModel(host, this);
        DraftVm = new WorkflowDraftViewModel(editor, actionLog);
        StageEditorVm = new StageEditorViewModel(host, DraftVm);
        CanvasVm = new CanvasViewModel(DraftVm, StageEditorVm, this);
        SchemaEditorVm = new SchemaEditorViewModel(host);
        OutputBrowserVm = new OutputBrowserViewModel(host);
        DashboardVm = new DashboardViewModel(host);
        SchedulingVm = new SchedulingViewModel(host);
        ChatbotVm = new ChatbotViewModel(host, editor, actionLog);
        // Reachable again from Settings to change the LLM connection later (task 5.5) --
        // same wizard fields/logic, just a no-op completion instead of opening MainWindow.
        SettingsVm = new SetupWizardViewModel(host.Paths, host.AppConfig, onCompleted: () => { });

        currentView = CatalogVm;
        _ = CatalogVm.RefreshAsync();
        _ = SchedulingVm.RefreshAsync();
    }

    [RelayCommand]
    public void Navigate(string target) => CurrentView = target switch
    {
        "Catalog" => CatalogVm,
        "Dashboard" => DashboardVm,
        "StageEditor" => StageEditorVm,
        "Canvas" => CanvasVm,
        "SchemaEditor" => SchemaEditorVm,
        "OutputBrowser" => OutputBrowserVm,
        "Scheduling" => SchedulingVm,
        "Settings" => SettingsVm,
        _ => CurrentView,
    };

    partial void OnSelectedWorkflowIdChanged(string? value)
    {
        ChatbotVm.SelectedWorkflowId = value;
        _ = LoadWorkflowScopedViewsAsync(value);
    }

    private async Task LoadWorkflowScopedViewsAsync(string? value)
    {
        // The canvas reads Draft.Manifest/Layout, so it must wait for the draft
        // to finish loading before rebuilding its nodes.
        await DraftVm.LoadAsync(value);
        await CanvasVm.OnWorkflowSelectedAsync(value);
        await DashboardVm.OnWorkflowSelectedAsync(value);
        await SchemaEditorVm.OnWorkflowSelectedAsync(value);
        await OutputBrowserVm.OnWorkflowSelectedAsync(value);
    }
}
