namespace AnalysisPipelineStudio.Core.Assistant;

/// <summary>
/// Classifies chatbot actions into low-risk (applied directly) vs high-risk
/// (require explicit operator confirmation) per design.md Decision 8's fixed
/// list: deleting a workflow, resetting a whole queue, stopping/resetting an
/// active run, removing a stage/step with recorded completions, or changing
/// a working LLM connection (task 6.5).
/// </summary>
public static class RiskClassifier
{
    public static RiskTier Classify(ChatbotActionRequest request, bool stageOrStepHasCompletedState = false, bool runIsActive = false)
    {
        return request.Kind switch
        {
            ChatbotActionKind.DeleteWorkflow => RiskTier.High,
            ChatbotActionKind.ResetQueue => RiskTier.High,
            ChatbotActionKind.StopRun => runIsActive ? RiskTier.High : RiskTier.Low,
            ChatbotActionKind.ResetFile => runIsActive ? RiskTier.High : RiskTier.Low,
            ChatbotActionKind.ChangeLlmConnection => RiskTier.High,
            ChatbotActionKind.RemoveStage or ChatbotActionKind.RemoveStep => stageOrStepHasCompletedState ? RiskTier.High : RiskTier.Low,
            ChatbotActionKind.RunScript => RiskTier.Low, // re-classified by PowerShellScriptRunner once the script's actual scope is known (task 6.11)
            _ => RiskTier.Low,
        };
    }
}
