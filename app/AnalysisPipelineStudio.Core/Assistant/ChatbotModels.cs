namespace AnalysisPipelineStudio.Core.Assistant;

public enum ChatbotActionKind
{
    CreateWorkflow, DraftWorkflow, CloneWorkflow, DeleteWorkflow, RenameWorkflow, SetSourceRoots,
    EditStepPrompt, ReorderStages, ReorderSteps, AddStage, AddStep, RemoveStage, RemoveStep,
    SetOverrides, EditSchemaMapping,
    StartRun, PauseRun, ResumeRun, StopRun, ResetFile, ResetQueue,
    ChangeLlmConnection,
    RunScript,
}

public enum RiskTier { Low, High }

public sealed record ChatbotActionRequest(ChatbotActionKind Kind, string? WorkflowId, Dictionary<string, string> Parameters, string RequestedBy = "chatbot");

public sealed record ChatbotActionLogEntry(
    DateTime TimestampUtc, ChatbotActionKind Kind, string? WorkflowId, RiskTier RiskTier,
    bool Confirmed, bool Succeeded, string Summary, string? Details);

/// <summary>One turn of chat history (task 6.8 -- session-only, not persisted across restarts).</summary>
public sealed record ChatMessageEntry(string Role, string Content, DateTime TimestampUtc);
