using System.Collections.ObjectModel;
using AnalysisPipelineStudio.Core.Hosting;
using AnalysisPipelineStudio.Core.Scheduling;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;

namespace AnalysisPipelineStudio.ViewModels;

/// <summary>List/create/edit/delete scheduled workflow runs (spec: workflow-scheduling, task 16.6), backed by native Windows Scheduled Tasks (Core.Scheduling.ScheduledRunService).</summary>
public partial class SchedulingViewModel : ObservableObject
{
    private readonly PipelineHostedService _host;
    private readonly ScheduledRunService _service;

    public ObservableCollection<ScheduledRunInfo> Runs { get; } = new();
    public ObservableCollection<string> WorkflowIds { get; } = new();

    [ObservableProperty] private string? selectedWorkflowId;
    [ObservableProperty] private DateTime startAt = DateTime.Now.AddMinutes(5);
    [ObservableProperty] private RecurrenceKind recurrence = RecurrenceKind.Once;
    [ObservableProperty] private int maxRunTimeMinutes = 480;
    [ObservableProperty] private int retryCount;
    [ObservableProperty] private int retryIntervalMinutes = 15;
    [ObservableProperty] private string? statusMessage;

    public IReadOnlyList<RecurrenceKind> RecurrenceOptions { get; } = Enum.GetValues<RecurrenceKind>();

    public SchedulingViewModel(PipelineHostedService host)
    {
        _host = host;
        var exePath = System.Reflection.Assembly.GetEntryAssembly()?.Location ?? AppContext.BaseDirectory;
        _service = new ScheduledRunService(exePath);
    }

    public async Task RefreshAsync()
    {
        WorkflowIds.Clear();
        foreach (var w in await _host.Catalog.ListAsync().ConfigureAwait(false)) WorkflowIds.Add(w.Id);

        Runs.Clear();
        try { foreach (var r in _service.List()) Runs.Add(r); }
        catch (Exception ex) { StatusMessage = $"Could not read Task Scheduler: {ex.Message}"; }
    }

    [RelayCommand]
    private void Create()
    {
        if (SelectedWorkflowId is null) { StatusMessage = "Select a workflow first."; return; }
        try
        {
            var spec = new ScheduledRunSpec(
                SelectedWorkflowId, StartAt, Recurrence,
                TimeSpan.FromMinutes(MaxRunTimeMinutes), RetryCount, TimeSpan.FromMinutes(RetryIntervalMinutes));
            _service.Create(spec);
            StatusMessage = $"Scheduled '{SelectedWorkflowId}' for {StartAt}.";
            _ = RefreshAsync();
        }
        catch (Exception ex)
        {
            StatusMessage = $"Could not create scheduled task: {ex.Message}";
        }
    }

    [RelayCommand]
    private async Task DeleteAsync(ScheduledRunInfo? run)
    {
        if (run is null) return;
        _service.Delete(run.TaskName);
        await RefreshAsync().ConfigureAwait(false);
    }

    [RelayCommand]
    private async Task ToggleEnabledAsync(ScheduledRunInfo? run)
    {
        if (run is null) return;
        _service.SetEnabled(run.TaskName, !run.Enabled);
        await RefreshAsync().ConfigureAwait(false);
    }
}
