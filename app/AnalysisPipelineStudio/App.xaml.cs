using System.IO;
using System.Windows;
using AnalysisPipelineStudio.Core;
using AnalysisPipelineStudio.Core.Engine;
using AnalysisPipelineStudio.Core.Hosting;
using AnalysisPipelineStudio.Core.Workflows;
using AnalysisPipelineStudio.ViewModels;
using AnalysisPipelineStudio.Views;

namespace AnalysisPipelineStudio;

/// <summary>
/// Composition root. Parses --headless/--workflow for the scheduled/unattended
/// launch mode (task 16.1), otherwise starts the normal GUI: the pipeline
/// host (migration + config bootstrap), the single-instance handoff listener,
/// and either the setup wizard (first run / no working LLM connection) or the
/// main shell (task 5.1).
/// </summary>
public partial class App : Application
{
    public static PipelineHostedService Host { get; private set; } = null!;
    private SingleInstanceCoordinator? _coordinator;

    protected override async void OnStartup(StartupEventArgs e)
    {
        base.OnStartup(e);

        var repoRoot = ResolveRepoRoot();
        var paths = new AppPaths(repoRoot);
        Host = new PipelineHostedService(paths);

        var headlessIndex = Array.IndexOf(e.Args, "--headless");
        var workflowIndex = Array.IndexOf(e.Args, "--workflow");
        var workflowArg = workflowIndex >= 0 && workflowIndex + 1 < e.Args.Length ? e.Args[workflowIndex + 1] : null;

        if (headlessIndex >= 0 && workflowArg is not null)
        {
            await RunHeadlessAsync(workflowArg);
            return;
        }

        await Host.StartAsync(CancellationToken.None);

        _coordinator = new SingleInstanceCoordinator();
        if (_coordinator.TryAcquireOwnership())
        {
            _ = _coordinator.ListenForRequestsAsync(OnHandoffRequestReceived, CancellationToken.None);
        }

        // Re-verify on every launch, not just once -- a previously-working endpoint that's
        // now unreachable (Ollama not started, machine restarted, etc.) must re-gate the app
        // the same as a never-configured one (task 5.1, design.md Decision 7).
        var stillWorking = Host.AppConfig.SetupCompleted && await new OllamaClient().TestConnectionAsync(Host.AppConfig.Endpoint);

        if (!stillWorking)
        {
            var wizard = new SetupWizardWindow { DataContext = new SetupWizardViewModel(Host.Paths, Host.AppConfig, onCompleted: ShowMainWindow) };
            wizard.Show();
        }
        else
        {
            ShowMainWindow();
        }
    }

    private void ShowMainWindow()
    {
        Application.Current.Windows.OfType<SetupWizardWindow>().ToList().ForEach(w => w.Close());
        var main = new MainWindow { DataContext = new MainViewModel(Host) };
        main.Show();
    }

    private void OnHandoffRequestReceived(string workflowId)
    {
        Dispatcher.Invoke(async () =>
        {
            var workflows = await Host.Catalog.ListAsync();
            var workflow = workflows.FirstOrDefault(w => w.Id == workflowId);
            if (workflow is null) return;
            var manifest = await new WorkflowEditorService(Host.Paths).LoadManifestAsync(workflowId);
            Host.RunController.Start(workflowId, workflow, manifest);
        });
    }

    /// <summary>Headless/unattended launch mode: runs the named workflow to completion with no window, then exits (task 16.1). If another instance already owns the mutex, hands the request off over the named pipe instead of starting a second run.</summary>
    private async Task RunHeadlessAsync(string workflowId)
    {
        using var coordinator = new SingleInstanceCoordinator();
        if (!coordinator.TryAcquireOwnership())
        {
            await SingleInstanceCoordinator.TrySendToRunningInstanceAsync(workflowId);
            Shutdown();
            return;
        }

        await Host.StartAsync(CancellationToken.None);
        var workflows = await Host.Catalog.ListAsync();
        var workflow = workflows.FirstOrDefault(w => w.Id == workflowId);
        if (workflow is null) { Shutdown(); return; }

        var manifest = await new WorkflowEditorService(Host.Paths).LoadManifestAsync(workflowId);
        Host.RunController.Start(workflowId, workflow, manifest);
        await Host.RunController.WaitForCompletionAsync(workflowId);
        Shutdown();
    }

    private static string ResolveRepoRoot()
    {
        // The app project lives at <repo>/app/AnalysisPipelineStudio -- walk up to <repo>
        // from the running executable's directory, which sits under bin/Debug/net8.0-windows/.
        var dir = new DirectoryInfo(AppContext.BaseDirectory);
        while (dir is not null && !Directory.Exists(Path.Combine(dir.FullName, "openspec")))
            dir = dir.Parent;
        return dir?.FullName ?? Directory.GetCurrentDirectory();
    }

    protected override void OnExit(ExitEventArgs e)
    {
        _coordinator?.Dispose();
        Host?.StopAsync(CancellationToken.None).GetAwaiter().GetResult();
        base.OnExit(e);
    }
}
