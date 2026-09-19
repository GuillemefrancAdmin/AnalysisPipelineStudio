using System.Collections.ObjectModel;
using System.IO;
using System.Windows.Threading;
using AnalysisPipelineStudio.Core.Engine;
using AnalysisPipelineStudio.Core.Hosting;
using AnalysisPipelineStudio.Core.Scheduling;
using AnalysisPipelineStudio.Core.StateManagement;
using AnalysisPipelineStudio.Core.Workflows;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;

namespace AnalysisPipelineStudio.ViewModels;

/// <summary>Live monitoring and run control for the selected workflow (spec: pipeline-dashboard, tasks 11.1-11.8).</summary>
public partial class DashboardViewModel : ObservableObject
{
    private readonly PipelineHostedService _host;
    private readonly WorkflowEditorService _editor;
    private FileSystemWatcher? _watcher;
    private readonly DispatcherTimer _debounceTimer;

    [ObservableProperty] private string? workflowId;
    [ObservableProperty] private RunStatus runStatus = RunStatus.Idle;
    [ObservableProperty] private int totalFiles;
    [ObservableProperty] private int completedCount;
    [ObservableProperty] private int inProgressCount;
    [ObservableProperty] private int queuedCount;
    [ObservableProperty] private int blockedCount;
    [ObservableProperty] private long totalTokens;
    [ObservableProperty] private double totalElapsedSeconds;
    [ObservableProperty] private double estimatedRemainingSeconds;

    public ObservableCollection<QueueFileEntry> Files { get; } = new();
    public ObservableCollection<QueueFileEntry> BlockedFiles { get; } = new();
    public ObservableCollection<CheckpointRecord> Checkpoints { get; } = new();
    public ObservableCollection<ScheduledRunInfo> ScheduledRuns { get; } = new(); // task 11.8

    public DashboardViewModel(PipelineHostedService host)
    {
        _host = host;
        _editor = new WorkflowEditorService(host.Paths);
        _debounceTimer = new DispatcherTimer { Interval = TimeSpan.FromMilliseconds(750) };
        _debounceTimer.Tick += async (_, _) => { _debounceTimer.Stop(); await RefreshAsync(); };
        _host.RunController.FileProcessed += _ => ScheduleRefresh();
    }

    public async Task OnWorkflowSelectedAsync(string? id)
    {
        WorkflowId = id;
        DisposeWatcher();
        if (id is null) return;

        Directory.CreateDirectory(_host.Paths.WorkflowStateDir(id));
        _watcher = new FileSystemWatcher(_host.Paths.WorkflowStateDir(id)) { IncludeSubdirectories = true, EnableRaisingEvents = true };
        _watcher.Changed += (_, _) => ScheduleRefresh();
        _watcher.Created += (_, _) => ScheduleRefresh();
        _watcher.Renamed += (_, _) => ScheduleRefresh();

        await RefreshAsync().ConfigureAwait(false);
    }

    private void ScheduleRefresh() => System.Windows.Application.Current?.Dispatcher.Invoke(() => { _debounceTimer.Stop(); _debounceTimer.Start(); });

    public async Task RefreshAsync()
    {
        if (WorkflowId is null) return;
        var manifest = await _host.Store.ReadManifestAsync(WorkflowId).ConfigureAwait(false);
        RunStatus = _host.RunController.GetHandle(WorkflowId)?.Status ?? RunStatus.Idle;

        Files.Clear(); BlockedFiles.Clear();
        if (manifest is not null)
        {
            TotalFiles = manifest.Files.Count;
            CompletedCount = manifest.Files.Count(f => f.Status == FileStatus.Completed);
            InProgressCount = manifest.Files.Count(f => f.Status == FileStatus.InProgress);
            QueuedCount = manifest.Files.Count(f => f.Status == FileStatus.Queued);
            BlockedCount = manifest.Files.Count(f => f.Status == FileStatus.Blocked);
            TotalTokens = manifest.Files.Sum(f => f.TokenUsage.RunTotalTokens);
            TotalElapsedSeconds = manifest.Files.Sum(f => f.TokenUsage.RunTotalElapsedSeconds);

            var completedWithTime = manifest.Files.Where(f => f.Status == FileStatus.Completed && f.TokenUsage.RunTotalElapsedSeconds > 0).ToList();
            var avgSeconds = completedWithTime.Count > 0 ? completedWithTime.Average(f => f.TokenUsage.RunTotalElapsedSeconds) : 0;
            var remaining = QueuedCount + InProgressCount + BlockedCount;
            EstimatedRemainingSeconds = avgSeconds * remaining;

            foreach (var f in manifest.Files) Files.Add(f);
            foreach (var f in manifest.Files.Where(f => f.Status == FileStatus.Blocked)) BlockedFiles.Add(f);
        }

        Checkpoints.Clear();
        var dir = _host.Paths.CheckpointsDir(WorkflowId);
        if (Directory.Exists(dir))
            foreach (var file in Directory.GetFiles(dir, "*-checkpoint.json").OrderByDescending(f => f).Take(50))
            {
                var cp = await Core.Json.JsonDefaults.ReadAsync<CheckpointRecord>(file).ConfigureAwait(false);
                if (cp is not null) Checkpoints.Add(cp);
            }

        ScheduledRuns.Clear();
        try
        {
            var exePath = System.Reflection.Assembly.GetEntryAssembly()?.Location ?? AppContext.BaseDirectory;
            foreach (var run in new ScheduledRunService(exePath).List().Where(r => r.WorkflowId == WorkflowId))
                ScheduledRuns.Add(run);
        }
        catch (Exception)
        {
            // Task Scheduler unavailable (e.g. no scheduled runs registered yet) -- dashboard still shows manual run state.
        }
    }

    [RelayCommand]
    private async Task StartAsync()
    {
        if (WorkflowId is null) return;
        var workflows = await _host.Catalog.ListAsync().ConfigureAwait(false);
        var workflow = workflows.First(w => w.Id == WorkflowId);
        var manifest = await _editor.LoadManifestAsync(WorkflowId).ConfigureAwait(false);
        await new QueueDiscoveryService(_host.Paths).RescanAsync(WorkflowId, workflow, manifest).ConfigureAwait(false);
        _host.RunController.Start(WorkflowId, workflow, manifest);
        await RefreshAsync().ConfigureAwait(false);
    }

    [RelayCommand]
    private async Task PauseAsync() { if (WorkflowId is not null) { await _host.RunController.PauseAsync(WorkflowId).ConfigureAwait(false); await RefreshAsync().ConfigureAwait(false); } }

    [RelayCommand]
    private async Task ResumeAsync() { if (WorkflowId is not null) { _host.RunController.Resume(WorkflowId); await RefreshAsync().ConfigureAwait(false); } }

    [RelayCommand]
    private async Task StopAsync() { if (WorkflowId is not null) { await _host.RunController.StopAsync(WorkflowId).ConfigureAwait(false); await RefreshAsync().ConfigureAwait(false); } }

    [RelayCommand]
    private async Task ResetFileAsync(QueueFileEntry? entry)
    {
        if (WorkflowId is null || entry is null) return;
        await _host.RunController.ResetSingleFileAsync(WorkflowId, entry).ConfigureAwait(false);
        await RefreshAsync().ConfigureAwait(false);
    }

    [RelayCommand]
    private async Task ResetQueueAsync()
    {
        if (WorkflowId is null) return;
        await _host.RunController.ResetQueueAsync(WorkflowId).ConfigureAwait(false);
        await RefreshAsync().ConfigureAwait(false);
    }

    private void DisposeWatcher()
    {
        _watcher?.Dispose();
        _watcher = null;
    }
}
