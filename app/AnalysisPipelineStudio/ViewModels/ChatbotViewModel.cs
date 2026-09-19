using System.Collections.ObjectModel;
using AnalysisPipelineStudio.Core.Assistant;
using AnalysisPipelineStudio.Core.Hosting;
using AnalysisPipelineStudio.Core.Workflows;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;

namespace AnalysisPipelineStudio.ViewModels;

/// <summary>
/// Persistent chatbot panel, available from workflow management, the
/// dashboard, the canvas, and the stage editor (spec: workflow-assistant,
/// task 6.1) -- hosted once in the main shell rather than duplicated per
/// view, since it always acts on the currently selected workflow.
/// </summary>
public partial class ChatbotViewModel : ObservableObject
{
    private readonly WorkflowAssistantService _assistant;

    [ObservableProperty] private string? selectedWorkflowId;
    [ObservableProperty] private string inputText = "";
    [ObservableProperty] private bool isBusy;

    public ObservableCollection<ChatMessageEntry> Messages { get; } = new();
    public ObservableCollection<PendingConfirmation> PendingConfirmations { get; } = new();
    public ObservableCollection<ChatbotActionLogEntry> ActionLog { get; } = new();

    public ChatbotViewModel(PipelineHostedService host)
    {
        _assistant = new WorkflowAssistantService(host.Paths, host.AppConfig, host.Catalog, new WorkflowEditorService(host.Paths), host.RunController, host.Store, new Core.Assistant.ChatbotActionLog());
        _assistant.ActionLog.EntryAdded += entry => System.Windows.Application.Current?.Dispatcher.Invoke(() => ActionLog.Insert(0, entry));
    }

    [RelayCommand]
    private async Task SendAsync()
    {
        if (string.IsNullOrWhiteSpace(InputText) || IsBusy) return;
        var message = InputText;
        InputText = "";
        IsBusy = true;
        try
        {
            await _assistant.SendAsync(message, SelectedWorkflowId).ConfigureAwait(false);
            RefreshFromAssistant();
        }
        finally
        {
            IsBusy = false;
        }
    }

    [RelayCommand]
    private async Task ConfirmAsync(PendingConfirmation? pending)
    {
        if (pending is null) return;
        await _assistant.ConfirmAsync(pending.Id).ConfigureAwait(false);
        RefreshFromAssistant();
    }

    [RelayCommand]
    private void Decline(PendingConfirmation? pending)
    {
        if (pending is null) return;
        _assistant.Decline(pending.Id);
        RefreshFromAssistant();
    }

    private void RefreshFromAssistant()
    {
        Messages.Clear();
        foreach (var m in _assistant.History) Messages.Add(m);
        PendingConfirmations.Clear();
        foreach (var p in _assistant.PendingConfirmations) PendingConfirmations.Add(p);
    }
}
