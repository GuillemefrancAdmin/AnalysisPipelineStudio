using AnalysisPipelineStudio.Core;
using AnalysisPipelineStudio.Core.Config;
using AnalysisPipelineStudio.Core.Engine;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;

namespace AnalysisPipelineStudio.ViewModels;

/// <summary>Mandatory first-run LLM setup wizard, also reachable later from Settings (spec: workflow-assistant, tasks 5.1-5.5).</summary>
public partial class SetupWizardViewModel : ObservableObject
{
    private readonly AppPaths _paths;
    private readonly AppConfig _config;
    private readonly AppConfigService _configService;
    private readonly OllamaClient _client = new();
    private readonly Action _onCompleted;

    [ObservableProperty] private string endpoint;
    [ObservableProperty] private string model;
    [ObservableProperty] private string? testResultMessage;
    [ObservableProperty] private bool testSucceeded;
    [ObservableProperty] private bool isTesting;

    public SetupWizardViewModel(AppPaths paths, AppConfig config, Action onCompleted)
    {
        _paths = paths;
        _config = config;
        _configService = new AppConfigService(paths);
        _onCompleted = onCompleted;
        endpoint = config.Endpoint;
        model = config.Model;
    }

    [RelayCommand]
    private async Task TestConnectionAsync()
    {
        IsTesting = true;
        TestResultMessage = null;
        try
        {
            TestSucceeded = await _client.TestConnectionAsync(Endpoint).ConfigureAwait(false);
            TestResultMessage = TestSucceeded
                ? $"Connected to {Endpoint}."
                : $"Could not reach {Endpoint}. Make sure Ollama (or an OpenAI-compatible endpoint) is running there.";
        }
        catch (Exception ex)
        {
            TestSucceeded = false;
            TestResultMessage = $"Connection to {Endpoint} failed: {ex.Message}";
        }
        finally
        {
            IsTesting = false;
        }
    }

    [RelayCommand]
    private async Task SaveAndContinueAsync()
    {
        if (!TestSucceeded) { await TestConnectionAsync().ConfigureAwait(false); }
        if (!TestSucceeded) return;

        _config.Endpoint = Endpoint;
        _config.Model = Model;
        _config.SetupCompleted = true;
        await _configService.SaveAsync(_config).ConfigureAwait(false);
        _onCompleted();
    }
}
