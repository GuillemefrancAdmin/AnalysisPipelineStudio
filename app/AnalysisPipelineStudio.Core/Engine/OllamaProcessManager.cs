using System.Diagnostics;

namespace AnalysisPipelineStudio.Core.Engine;

/// <summary>
/// Optional, off-by-default auto-start/GPU pinning for a dedicated `ollama serve`
/// instance, mirroring run_analysis_pipeline.ps1's -NoAutoStart/-CudaVisibleDevices
/// (task 9.6). Only used when AppConfig.AutoStartOllama is true; otherwise the
/// app assumes whatever's already listening on the configured endpoint.
/// </summary>
public sealed class OllamaProcessManager
{
    private readonly OllamaClient _client;

    public OllamaProcessManager(OllamaClient client)
    {
        _client = client;
    }

    public async Task EnsureRunningAsync(string endpoint, string cudaVisibleDevices, string ollamaModelsPath, string modelKey, CancellationToken ct = default)
    {
        if (await _client.TestConnectionAsync(endpoint, ct).ConfigureAwait(false)) return;

        var bareHost = endpoint.Replace("http://", "").Replace("https://", "").Replace("/v1", "").TrimEnd('/');
        var psi = new ProcessStartInfo("ollama", "serve")
        {
            UseShellExecute = false,
            CreateNoWindow = true,
            WindowStyle = ProcessWindowStyle.Hidden,
        };
        if (!string.IsNullOrEmpty(cudaVisibleDevices)) psi.Environment["CUDA_VISIBLE_DEVICES"] = cudaVisibleDevices;
        psi.Environment["OLLAMA_HOST"] = bareHost;
        if (!string.IsNullOrEmpty(ollamaModelsPath)) psi.Environment["OLLAMA_MODELS"] = ollamaModelsPath;

        Process.Start(psi);

        var deadline = DateTime.UtcNow.AddSeconds(60);
        while (DateTime.UtcNow < deadline)
        {
            if (await _client.TestConnectionAsync(endpoint, ct).ConfigureAwait(false)) break;
            await Task.Delay(2000, ct).ConfigureAwait(false);
        }

        // Pre-warm so the model's cold-load latency happens here instead of
        // eating into the stall guard's budget for the first real file.
        try
        {
            await _client.ChatAsync(endpoint, modelKey, "", "hi", 0, TimeSpan.FromSeconds(300), ct: ct).ConfigureAwait(false);
        }
        catch
        {
            // Continue anyway -- the first real stage call will retry the load.
        }
    }
}
