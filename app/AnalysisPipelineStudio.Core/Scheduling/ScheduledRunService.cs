using Microsoft.Win32.TaskScheduler;

namespace AnalysisPipelineStudio.Core.Scheduling;

public enum RecurrenceKind { Once, Daily, Weekly }

public sealed record ScheduledRunSpec(
    string WorkflowId, DateTime StartAt, RecurrenceKind Recurrence,
    TimeSpan MaxRunTime, int RetryCount, TimeSpan RetryInterval);

public sealed record ScheduledRunInfo(string TaskName, string WorkflowId, DateTime? NextRunTime, bool Enabled);

/// <summary>
/// Registers/manages native Windows Scheduled Tasks for workflow runs
/// (design.md Decision 17, tasks 16.1-16.8). Windows owns triggering, the
/// execution time limit, and retry-on-failure directly -- this service only
/// builds/reads/removes task definitions naming this app's headless launch
/// mode as the action. Scoped to the current user's task folder (no
/// elevated / "run whether user is logged on or not" mode) so it never
/// requires admin rights (task 16.7).
/// </summary>
public sealed class ScheduledRunService
{
    private const string FolderName = "AnalysisPipelineStudio";
    private readonly string _exePath;

    public ScheduledRunService(string exePath)
    {
        _exePath = exePath;
    }

    /// <summary>
    /// TaskService.GetFolder() on a missing path is unreliable in the
    /// underlying library (Microsoft.Win32.TaskScheduler): confirmed by
    /// direct testing to sometimes throw NullReferenceException and other
    /// times return a TaskFolder wrapper whose calls only fail later (also
    /// with a raw NullReferenceException, on RegisterTaskDefinition).
    /// Enumerating RootFolder.SubFolders avoids that exception-based lookup
    /// entirely and was verified reliable across repeated create/reuse.
    /// </summary>
    private static TaskFolder GetOrCreateFolder(TaskService ts)
    {
        var existing = ts.RootFolder.SubFolders.FirstOrDefault(f => f.Name == FolderName);
        return existing ?? ts.RootFolder.CreateFolder(FolderName);
    }

    public string Create(ScheduledRunSpec spec)
    {
        using var ts = new TaskService();
        var folder = GetOrCreateFolder(ts);
        var taskName = $"{spec.WorkflowId}-{DateTime.UtcNow:yyyyMMddHHmmss}";

        var td = ts.NewTask();
        td.RegistrationInfo.Description = $"Analysis Pipeline Studio scheduled run for workflow '{spec.WorkflowId}'.";
        td.Settings.ExecutionTimeLimit = spec.MaxRunTime;
        td.Settings.RestartCount = spec.RetryCount;
        td.Settings.RestartInterval = spec.RetryInterval;
        td.Settings.StartWhenAvailable = true;
        td.Settings.AllowDemandStart = true;

        Trigger trigger = spec.Recurrence switch
        {
            RecurrenceKind.Daily => new DailyTrigger { StartBoundary = spec.StartAt },
            RecurrenceKind.Weekly => new WeeklyTrigger { StartBoundary = spec.StartAt },
            _ => new TimeTrigger { StartBoundary = spec.StartAt },
        };
        td.Triggers.Add(trigger);
        td.Actions.Add(new ExecAction(_exePath, $"--headless --workflow \"{spec.WorkflowId}\"", null));

        // No elevated / "run whether user is logged on or not" principal is set,
        // so this registers under the current user's own token (task 16.7).
        folder.RegisterTaskDefinition(taskName, td);
        return taskName;
    }

    public IReadOnlyList<ScheduledRunInfo> List()
    {
        using var ts = new TaskService();
        TaskFolder folder;
        try { folder = ts.GetFolder("\\" + FolderName); }
        catch { return Array.Empty<ScheduledRunInfo>(); }

        return folder.Tasks
            .Select(t => new ScheduledRunInfo(t.Name, WorkflowIdFromTaskName(t.Name), t.NextRunTime, t.Enabled))
            .ToList();
    }

    public void Delete(string taskName)
    {
        using var ts = new TaskService();
        var folder = GetOrCreateFolder(ts);
        folder.DeleteTask(taskName, exceptionOnNotExists: false);
    }

    public void SetEnabled(string taskName, bool enabled)
    {
        using var ts = new TaskService();
        var folder = GetOrCreateFolder(ts);
        var task = folder.Tasks[taskName];
        if (task is null) return;
        task.Enabled = enabled;
    }

    private static string WorkflowIdFromTaskName(string taskName)
    {
        var idx = taskName.LastIndexOf('-');
        return idx > 0 ? taskName[..idx] : taskName;
    }
}
