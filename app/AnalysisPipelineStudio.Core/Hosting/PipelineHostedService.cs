using AnalysisPipelineStudio.Core.Config;
using AnalysisPipelineStudio.Core.Engine;
using AnalysisPipelineStudio.Core.Migration;
using AnalysisPipelineStudio.Core.StateManagement;
using AnalysisPipelineStudio.Core.Workflows;
using Microsoft.Extensions.Hosting;

namespace AnalysisPipelineStudio.Core.Hosting;

/// <summary>
/// Background worker host for the app process (task 1.3). Runs the one-time
/// legacy migration and app-config bootstrap on startup, then exposes the
/// long-lived services (catalog, run controller) the UI drives. Each active
/// workflow run gets its own worker pool inside WorkflowRunController, which
/// this service simply owns for the lifetime of the process.
/// </summary>
public sealed class PipelineHostedService : IHostedService
{
    public AppPaths Paths { get; }
    public AppConfig AppConfig { get; private set; } = new();
    public WorkflowCatalog Catalog { get; }
    public StateStore Store { get; }
    public WorkflowRunController RunController { get; private set; } = null!;
    public MigrationResult? LastMigrationResult { get; private set; }

    public PipelineHostedService(AppPaths paths)
    {
        Paths = paths;
        Catalog = new WorkflowCatalog(paths);
        Store = new StateStore(paths);
    }

    public async Task StartAsync(CancellationToken cancellationToken)
    {
        var migration = new LegacyMigration(Paths);
        LastMigrationResult = await migration.RunAsync(cancellationToken).ConfigureAwait(false);

        var configService = new AppConfigService(Paths);
        AppConfig = await configService.LoadOrBootstrapAsync(cancellationToken).ConfigureAwait(false);

        RunController = new WorkflowRunController(Paths, Store, AppConfig);
    }

    public async Task StopAsync(CancellationToken cancellationToken)
    {
        foreach (var run in RunController.ActiveRuns.ToList())
            await RunController.StopAsync(run.WorkflowId).ConfigureAwait(false);
    }
}
