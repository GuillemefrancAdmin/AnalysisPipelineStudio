using System.IO.Pipes;

namespace AnalysisPipelineStudio.Core.Hosting;

/// <summary>
/// Single-instance detection (named mutex) and named-pipe handoff so a
/// headless scheduled launch, while the app is already open, sends its run
/// request to the running instance instead of starting a duplicate process
/// (task 16.2, design.md Decision 17).
/// </summary>
public sealed class SingleInstanceCoordinator : IDisposable
{
    private const string MutexName = "AnalysisPipelineStudio.SingleInstance";
    private const string PipeName = "AnalysisPipelineStudio.HandoffPipe";

    private Mutex? _mutex;

    public bool TryAcquireOwnership()
    {
        _mutex = new Mutex(initiallyOwned: true, MutexName, out var createdNew);
        return createdNew;
    }

    /// <summary>Called by the already-running instance to receive workflow ids requested by later headless launches.</summary>
    public async Task ListenForRequestsAsync(Action<string> onWorkflowRequested, CancellationToken ct)
    {
        while (!ct.IsCancellationRequested)
        {
            using var server = new NamedPipeServerStream(PipeName, PipeDirection.In, 1, PipeTransmissionMode.Byte, PipeOptions.Asynchronous);
            try
            {
                await server.WaitForConnectionAsync(ct).ConfigureAwait(false);
                using var reader = new StreamReader(server);
                var workflowId = await reader.ReadLineAsync(ct).ConfigureAwait(false);
                if (!string.IsNullOrWhiteSpace(workflowId)) onWorkflowRequested(workflowId);
            }
            catch (OperationCanceledException)
            {
                break;
            }
            catch (IOException)
            {
                // Client disconnected mid-write -- ignore and keep listening.
            }
        }
    }

    /// <summary>Called by a headless launch that found another instance already running.</summary>
    public static async Task<bool> TrySendToRunningInstanceAsync(string workflowId, int timeoutMs = 3000)
    {
        try
        {
            await using var client = new NamedPipeClientStream(".", PipeName, PipeDirection.Out);
            await client.ConnectAsync(timeoutMs).ConfigureAwait(false);
            await using var writer = new StreamWriter(client) { AutoFlush = true };
            await writer.WriteLineAsync(workflowId).ConfigureAwait(false);
            return true;
        }
        catch (Exception)
        {
            return false;
        }
    }

    public void Dispose()
    {
        _mutex?.ReleaseMutex();
        _mutex?.Dispose();
    }
}
