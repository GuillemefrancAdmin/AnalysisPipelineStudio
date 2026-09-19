using System.Net.Http.Json;
using System.Text.Json;
using System.Text.Json.Serialization;

namespace AnalysisPipelineStudio.Core.Engine;

public sealed record ChatUsage(long PromptTokens, long CompletionTokens, long TotalTokens);
public sealed record ChatResult(string Content, string? FinishReason, ChatUsage Usage);

/// <summary>Ollama-compatible HTTP client (/v1/chat/completions) for step calls (task 8.1), porting Invoke-OllamaChat from run_analysis_pipeline.ps1.</summary>
public sealed class OllamaClient
{
    private readonly HttpClient _http;

    public OllamaClient(HttpClient? http = null)
    {
        _http = http ?? new HttpClient { Timeout = System.Threading.Timeout.InfiniteTimeSpan };
    }

    public async Task<bool> TestConnectionAsync(string endpoint, CancellationToken ct = default)
    {
        try
        {
            var baseUrl = endpoint.TrimEnd('/');
            if (baseUrl.EndsWith("/v1", StringComparison.OrdinalIgnoreCase)) baseUrl = baseUrl[..^3];
            using var cts = CancellationTokenSource.CreateLinkedTokenSource(ct);
            cts.CancelAfter(TimeSpan.FromSeconds(5));
            using var response = await _http.GetAsync($"{baseUrl}/api/tags", cts.Token).ConfigureAwait(false);
            return response.IsSuccessStatusCode;
        }
        catch
        {
            return false;
        }
    }

    public async Task<ChatResult> ChatAsync(
        string endpoint, string model, string systemPrompt, string userContent,
        double temperature, TimeSpan timeout, Action<int>? onHeartbeat = null, int heartbeatSeconds = 5,
        CancellationToken ct = default)
    {
        var request = new ChatRequest(model, new[]
        {
            new ChatMessage("system", systemPrompt),
            new ChatMessage("user", userContent),
        }, temperature, false);

        using var cts = CancellationTokenSource.CreateLinkedTokenSource(ct);
        cts.CancelAfter(timeout);

        var postTask = _http.PostAsJsonAsync($"{endpoint.TrimEnd('/')}/chat/completions", request, JsonOptions, cts.Token);
        var elapsed = 0;
        while (true)
        {
            var completed = await Task.WhenAny(postTask, Task.Delay(TimeSpan.FromSeconds(heartbeatSeconds), CancellationToken.None)).ConfigureAwait(false);
            if (completed == postTask) break;
            elapsed += heartbeatSeconds;
            onHeartbeat?.Invoke(elapsed);
        }

        HttpResponseMessage response;
        try
        {
            response = await postTask.ConfigureAwait(false);
        }
        catch (OperationCanceledException) when (cts.IsCancellationRequested && !ct.IsCancellationRequested)
        {
            throw new TimeoutException($"Request timed out after {timeout.TotalSeconds}s");
        }

        var bodyText = await response.Content.ReadAsStringAsync(ct).ConfigureAwait(false);
        if (!response.IsSuccessStatusCode)
            throw new InvalidOperationException($"Ollama HTTP {(int)response.StatusCode}: {bodyText}");

        var parsed = JsonSerializer.Deserialize<ChatResponse>(bodyText, JsonOptions)
            ?? throw new InvalidOperationException("Empty response from Ollama endpoint.");
        var choice = parsed.Choices.FirstOrDefault()
            ?? throw new InvalidOperationException("Ollama response had no choices.");
        var usage = parsed.Usage is null
            ? new ChatUsage(0, 0, 0)
            : new ChatUsage(parsed.Usage.PromptTokens, parsed.Usage.CompletionTokens, parsed.Usage.TotalTokens);

        return new ChatResult(choice.Message.Content, choice.FinishReason, usage);
    }

    private static readonly JsonSerializerOptions JsonOptions = new(JsonSerializerDefaults.Web);

    private sealed record ChatMessage(string Role, string Content);
    private sealed record ChatRequest(string Model, ChatMessage[] Messages, double Temperature, bool Stream);

    private sealed record ChatResponseChoice([property: JsonPropertyName("message")] ChatMessage Message, [property: JsonPropertyName("finish_reason")] string? FinishReason);
    private sealed record ChatResponseUsage(
        [property: JsonPropertyName("prompt_tokens")] long PromptTokens,
        [property: JsonPropertyName("completion_tokens")] long CompletionTokens,
        [property: JsonPropertyName("total_tokens")] long TotalTokens);
    private sealed record ChatResponse([property: JsonPropertyName("choices")] List<ChatResponseChoice> Choices, [property: JsonPropertyName("usage")] ChatResponseUsage? Usage);
}
