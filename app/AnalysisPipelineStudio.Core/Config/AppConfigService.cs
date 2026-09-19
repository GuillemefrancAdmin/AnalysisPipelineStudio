using AnalysisPipelineStudio.Core.Json;

namespace AnalysisPipelineStudio.Core.Config;

/// <summary>Reads/writes .analysis-state/app-config.json and seeds it with run_analysis_pipeline.ps1's current default parameter values on first run (task 3.5). Seeding only pre-fills the setup wizard -- SetupCompleted stays false until a real connection test passes (task 5.1/5.4).</summary>
public sealed class AppConfigService
{
    private readonly AppPaths _paths;

    public AppConfigService(AppPaths paths)
    {
        _paths = paths;
    }

    public async Task<AppConfig> LoadOrBootstrapAsync(CancellationToken ct = default)
    {
        var existing = await JsonDefaults.ReadAsync<AppConfig>(_paths.AppConfigJson, ct).ConfigureAwait(false);
        if (existing is not null) return existing;

        var bootstrapped = new AppConfig(); // defaults already mirror run_analysis_pipeline.ps1's parameter defaults
        await JsonDefaults.WriteAsync(_paths.AppConfigJson, bootstrapped, ct).ConfigureAwait(false);
        return bootstrapped;
    }

    public Task SaveAsync(AppConfig config, CancellationToken ct = default) =>
        JsonDefaults.WriteAsync(_paths.AppConfigJson, config, ct);
}
