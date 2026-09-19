namespace AnalysisPipelineStudio.Core.StateManagement;

public sealed class AgentUsage
{
    public string ModelName { get; set; } = "";
    public string? StartedAt { get; set; }
    public string? EndedAt { get; set; }
    public double ElapsedSeconds { get; set; }
    public long PromptTokens { get; set; }
    public long CompletionTokens { get; set; }
    public long TotalTokens { get; set; }
}

public sealed class TokenUsage
{
    public long RunTotalTokens { get; set; }
    public double RunTotalElapsedSeconds { get; set; }

    /// <summary>Keyed by step id (the migrated legacy agents keep their original names as step ids).</summary>
    public Dictionary<string, AgentUsage> Agents { get; set; } = new();
}

/// <summary>One entry in .analysis-state/&lt;workflow-id&gt;/queue/manifest.json -- shape matches templates/queue-manifest-template.json exactly.</summary>
public sealed class QueueFileEntry
{
    public string Path { get; set; } = "";
    public string FileName { get; set; } = "";
    public string AnalysisType { get; set; } = "";
    public string Status { get; set; } = "queued";
    public string? LastCompletedStage { get; set; }
    public string? LastUpdated { get; set; }
    public string StateFile { get; set; } = "";
    public TokenUsage TokenUsage { get; set; } = new();
}

/// <summary>.analysis-state/&lt;workflow-id&gt;/queue/manifest.json -- shape matches templates/queue-manifest-template.json exactly.</summary>
public sealed class QueueManifest
{
    public string RunId { get; set; } = "";
    public string Status { get; set; } = "pending";
    public bool ScanEachTurn { get; set; } = true;
    public string ProcessingMode { get; set; } = "one-file-at-a-time";
    public List<QueueFileEntry> Files { get; set; } = new();
}

/// <summary>.analysis-state/&lt;workflow-id&gt;/states/*.state.json -- shape matches templates/state-file-template.json exactly, plus LastCompletedStep for multi-step-per-stage resume (task 8.2/8.3: a stage's steps persist progress individually, but last_completed_stage -- the documented field -- only advances once every step in that stage is done).</summary>
public sealed class FileState
{
    public string SourcePath { get; set; } = "";
    public string AnalysisType { get; set; } = "";
    public string Status { get; set; } = "queued";
    public string? LastCompletedStage { get; set; }
    public string? LastCompletedStep { get; set; }
    public string? StartedAt { get; set; }
    public string UpdatedAt { get; set; } = "";
    public string? BlockerOrError { get; set; }
    public string NextAction { get; set; } = "discover_and_queue_file";
    public List<string> OutputReferences { get; set; } = new();
    public TokenUsage TokenUsage { get; set; } = new();
}

public sealed class CheckpointFileRef
{
    public string Path { get; set; } = "";
    public string StateFile { get; set; } = "";
    public string? LastCompletedStage { get; set; }
    public string Status { get; set; } = "";
}

public sealed class QueueProgress
{
    public int TotalFiles { get; set; }
    public int Completed { get; set; }
    public int InProgress { get; set; }
    public int Queued { get; set; }
    public int Blocked { get; set; }
    public int Failed { get; set; }
}

/// <summary>.analysis-state/&lt;workflow-id&gt;/checkpoints/*.json -- shape matches templates/checkpoint-template.json exactly.</summary>
public sealed class CheckpointRecord
{
    public string CheckpointId { get; set; } = "";
    public string CreatedAt { get; set; } = "";
    public string RunId { get; set; } = "";
    public CheckpointFileRef LastProcessedFile { get; set; } = new();
    public QueueProgress QueueProgress { get; set; } = new();
    public string NextAction { get; set; } = "resume_from_last_completed_stage";
}

public sealed class WorkerLock
{
    public int Pid { get; set; }
    public string Workflow { get; set; } = "";
    public int WorkerIndex { get; set; }
    public int WorkerCount { get; set; }
    public string StartedAt { get; set; } = "";
}

public static class FileStatus
{
    public const string Queued = "queued";
    public const string InProgress = "in_progress";
    public const string Blocked = "blocked";
    public const string Completed = "completed";
    public const string Failed = "failed";
}
