using System.Collections.Concurrent;

namespace AnalysisPipelineStudio.Core.Assistant;

/// <summary>
/// Records every chatbot-initiated write (auto-applied or confirmed),
/// distinguishable from manual edits, viewable by the operator (task 6.7).
/// In-memory for the process lifetime -- an audit trail of *this session's*
/// chatbot activity; the underlying file changes it describes are already
/// durable (and git-diffable) on disk.
/// </summary>
public sealed class ChatbotActionLog
{
    private readonly ConcurrentQueue<ChatbotActionLogEntry> _entries = new();

    public event Action<ChatbotActionLogEntry>? EntryAdded;

    public void Record(ChatbotActionLogEntry entry)
    {
        _entries.Enqueue(entry);
        EntryAdded?.Invoke(entry);
    }

    public IReadOnlyList<ChatbotActionLogEntry> Entries => _entries.ToList();
}
