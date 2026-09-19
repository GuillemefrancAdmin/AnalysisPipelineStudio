namespace AnalysisPipelineStudio.Core.Config;

/// <summary>.analysis-state/app-config.json -- app-wide defaults (design.md Decision 6), bootstrapped from run_analysis_pipeline.ps1's current default parameter values (task 3.5).</summary>
public sealed class AppConfig
{
    public string Endpoint { get; set; } = "http://localhost:11434/v1";
    public string Model { get; set; } = "llama3.1:8b";
    public double Temperature { get; set; } = 0.2;
    public int TimeoutSeconds { get; set; } = 86400;
    public int WorkerCount { get; set; } = 1;
    public double StallMultiplier { get; set; } = 2.0;
    public int StallRetryMarginSeconds { get; set; } = 300;
    public int MinStageTimeoutSeconds { get; set; } = 30;
    public double BootstrapFileSeconds { get; set; } = 300;
    public bool AutoStartOllama { get; set; }
    public string CudaVisibleDevices { get; set; } = "";
    public string OllamaModelsPath { get; set; } = "";

    /// <summary>Set once a connection test has succeeded (task 5.1/5.4). Gates every other surface of the app.</summary>
    public bool SetupCompleted { get; set; }
}
