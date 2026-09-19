using AnalysisPipelineStudio.Core.Workflows;

namespace AnalysisPipelineStudio.Core.Config;

public sealed record ResolvedRunSettings(string Endpoint, string Model, double Temperature, int TimeoutSeconds);

/// <summary>Resolution order: step override -> stage override -> workflow override -> app-wide default (task 3.6, design.md Decision 6).</summary>
public static class ModelResolver
{
    public static ResolvedRunSettings Resolve(AppConfig appConfig, WorkflowDefinition workflow, StageDefinition? stage, StepDefinition? step)
    {
        string endpoint = step?.Overrides.Endpoint
            ?? stage?.Overrides.Endpoint
            ?? workflow.Defaults.Endpoint
            ?? appConfig.Endpoint;

        string model = step?.Overrides.Model
            ?? stage?.Overrides.Model
            ?? workflow.Defaults.Model
            ?? appConfig.Model;

        double temperature = step?.Overrides.Temperature
            ?? stage?.Overrides.Temperature
            ?? workflow.Defaults.Temperature
            ?? appConfig.Temperature;

        int timeout = step?.Overrides.TimeoutSeconds
            ?? stage?.Overrides.TimeoutSeconds
            ?? workflow.Defaults.TimeoutSeconds
            ?? appConfig.TimeoutSeconds;

        return new ResolvedRunSettings(endpoint, model, temperature, timeout);
    }
}
