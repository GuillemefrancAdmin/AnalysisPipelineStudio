using AnalysisPipelineStudio.Core.StateManagement;

namespace AnalysisPipelineStudio.Core.Engine;

/// <summary>
/// Ports run_analysis_pipeline.ps1's stall guard: a file's total budget is
/// StallMultiplier times this worker's own average seconds/file (falling back
/// to the queue-wide average, then BootstrapFileSeconds). Exceeding the
/// budget mid-file is a stall: retry once with an extra margin, then block
/// (task 9.2/9.3).
/// </summary>
public sealed class StallGuard
{
    private readonly List<double> _workerFileSecondsHistory = new();
    private readonly double _stallMultiplier;
    private readonly int _stallRetryMarginSeconds;
    private readonly int _minStageTimeoutSeconds;
    private readonly double _bootstrapFileSeconds;

    public StallGuard(double stallMultiplier, int stallRetryMarginSeconds, int minStageTimeoutSeconds, double bootstrapFileSeconds)
    {
        _stallMultiplier = stallMultiplier;
        _stallRetryMarginSeconds = stallRetryMarginSeconds;
        _minStageTimeoutSeconds = minStageTimeoutSeconds;
        _bootstrapFileSeconds = bootstrapFileSeconds;
    }

    public void RecordCompletedFile(double totalElapsedSeconds)
    {
        if (totalElapsedSeconds > 0) _workerFileSecondsHistory.Add(totalElapsedSeconds);
    }

    public double EstimateFileSeconds(QueueManifest? manifest)
    {
        if (_workerFileSecondsHistory.Count > 0) return _workerFileSecondsHistory.Average();

        var completed = manifest?.Files.Where(f => f.Status == FileStatus.Completed && f.TokenUsage.RunTotalElapsedSeconds > 0).ToList();
        if (completed is { Count: > 0 }) return completed.Average(f => f.TokenUsage.RunTotalElapsedSeconds);

        return _bootstrapFileSeconds;
    }

    public double FileBudgetSeconds(QueueManifest? manifest) => _stallMultiplier * EstimateFileSeconds(manifest);

    /// <summary>How much budget remains for the next stage call, given how much of this attempt has already elapsed.</summary>
    public TimeSpan RemainingBudget(double fileBudgetSeconds, int attempt, double elapsedThisAttempt)
    {
        var margin = attempt > 0 ? _stallRetryMarginSeconds : 0;
        var remaining = Math.Max(fileBudgetSeconds + margin - elapsedThisAttempt, _minStageTimeoutSeconds);
        return TimeSpan.FromSeconds(remaining);
    }
}
