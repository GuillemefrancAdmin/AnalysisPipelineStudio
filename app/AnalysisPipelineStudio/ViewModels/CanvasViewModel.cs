using System.Collections.ObjectModel;
using System.Windows.Media;
using AnalysisPipelineStudio.Core.Workflows;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;

namespace AnalysisPipelineStudio.ViewModels;

public partial class CanvasNodeViewModel : ObservableObject
{
    public const double AnchorX = 75;
    public const double AnchorY = 27;

    public required string NodeKey { get; init; } // stage id, or "stageId/stepId" for a step
    public required bool IsStage { get; init; }
    public required string StageId { get; init; }
    public string? StepId { get; init; }
    public required string DisplayName { get; init; }

    /// <summary>1-based position in the workflow's overall step execution order (task 13.1's "connected in execution order" -- null for stage nodes, which aren't executable units themselves).</summary>
    public int? SequenceNumber { get; init; }

    [ObservableProperty] private double x;
    [ObservableProperty] private double y;
}

/// <summary>An arrow (execution order) or grouping line (stage-to-its-steps) drawn between two nodes, kept in sync as either end is dragged.</summary>
public sealed class ConnectionViewModel : ObservableObject
{
    // Keeps the line/arrowhead from disappearing under the node boxes. Capped
    // at 40% of the actual node-to-node distance (with a small floor) so a
    // short hop -- e.g. the ~80px stage-to-step gap -- never has both ends'
    // pull-back overlap and collapse or invert the visible segment, which is
    // exactly what happened with a flat 46px pull-back on every connection.
    private const double MaxPullBack = 46, MinPullBack = 4;

    public CanvasNodeViewModel From { get; }
    public CanvasNodeViewModel To { get; }
    public bool IsGrouping { get; }

    public Brush StrokeBrush { get; }
    public DoubleCollection? DashArray { get; }

    public ConnectionViewModel(CanvasNodeViewModel from, CanvasNodeViewModel to, bool isGrouping)
    {
        From = from;
        To = to;
        IsGrouping = isGrouping;
        StrokeBrush = isGrouping ? Brushes.LightGray : Brushes.DimGray;
        DashArray = isGrouping ? new DoubleCollection { 3, 3 } : null;

        From.PropertyChanged += OnEndpointChanged;
        To.PropertyChanged += OnEndpointChanged;
    }

    private void OnEndpointChanged(object? sender, System.ComponentModel.PropertyChangedEventArgs e)
    {
        if (e.PropertyName is not (nameof(CanvasNodeViewModel.X) or nameof(CanvasNodeViewModel.Y))) return;
        OnPropertyChanged(nameof(LineStartX));
        OnPropertyChanged(nameof(LineStartY));
        OnPropertyChanged(nameof(LineEndX));
        OnPropertyChanged(nameof(LineEndY));
        OnPropertyChanged(nameof(ArrowAngle));
    }

    private double CenterX1 => From.X + CanvasNodeViewModel.AnchorX;
    private double CenterY1 => From.Y + CanvasNodeViewModel.AnchorY;
    private double CenterX2 => To.X + CanvasNodeViewModel.AnchorX;
    private double CenterY2 => To.Y + CanvasNodeViewModel.AnchorY;
    private double Distance => Math.Sqrt(Math.Pow(CenterX2 - CenterX1, 2) + Math.Pow(CenterY2 - CenterY1, 2));
    private double Angle => Math.Atan2(CenterY2 - CenterY1, CenterX2 - CenterX1);
    private double PullBack => Math.Clamp(Distance * 0.4, MinPullBack, MaxPullBack);

    public double LineStartX => CenterX1 + PullBack * Math.Cos(Angle);
    public double LineStartY => CenterY1 + PullBack * Math.Sin(Angle);
    public double LineEndX => CenterX2 - PullBack * Math.Cos(Angle);
    public double LineEndY => CenterY2 - PullBack * Math.Sin(Angle);
    public double ArrowAngle => Angle * 180 / Math.PI;
}

/// <summary>
/// Visual, node-based drawing surface for a workflow's stages/steps (spec:
/// workflow-canvas, tasks 13.1-13.5). Structural edits delegate to
/// StageEditorViewModel's commands so add/remove/reorder share one
/// implementation regardless of whether the operator used the canvas or the
/// list-based editor; this view model owns node layout and selection.
/// Numbered arrows chain every step in execution order end-to-end, and a
/// light dashed line ties each stage to its own steps, so the operator can
/// read the whole workflow's sequence at a glance.
/// </summary>
public partial class CanvasViewModel : ObservableObject
{
    private readonly StageEditorViewModel _stageEditor;
    private readonly MainViewModel _main;

    private const double MinZoom = 0.25, MaxZoom = 2.5, ZoomStep = 0.1;

    public WorkflowDraftViewModel Draft { get; }
    public ObservableCollection<CanvasNodeViewModel> Nodes { get; } = new();
    public ObservableCollection<ConnectionViewModel> Connections { get; } = new();

    [ObservableProperty] private string? statusMessage;
    [ObservableProperty] private double zoom = 1.0;

    public CanvasViewModel(WorkflowDraftViewModel draft, StageEditorViewModel stageEditor, MainViewModel main)
    {
        Draft = draft;
        _stageEditor = stageEditor;
        _main = main;
    }

    [RelayCommand]
    private void ZoomIn() => Zoom = Math.Min(MaxZoom, Math.Round(Zoom + ZoomStep, 2));

    [RelayCommand]
    private void ZoomOut() => Zoom = Math.Max(MinZoom, Math.Round(Zoom - ZoomStep, 2));

    [RelayCommand]
    private void ResetZoom() => Zoom = 1.0;

    /// <summary>Same clamping as the zoom buttons, driven by the mouse wheel delta so Ctrl+scroll and the toolbar buttons always agree on limits.</summary>
    public void ZoomBy(int wheelDelta) => Zoom = Math.Clamp(Math.Round(Zoom + Math.Sign(wheelDelta) * ZoomStep, 2), MinZoom, MaxZoom);

    public Task OnWorkflowSelectedAsync(string? id)
    {
        RebuildNodes();
        return Task.CompletedTask;
    }

    public void RebuildNodes()
    {
        Nodes.Clear();
        Connections.Clear();
        // Measured against the actual WPF text layout for real stage names (e.g. "Diagram
        // Designer Context Visualizer" renders ~227px wide at MinWidth=140): 220 put
        // adjacent stage columns in a confirmed ~7px overlap. 270/80/70 leaves a visible
        // gap for every real display name in the migrated legacy workflow.
        const double stageSpacingX = 270, stepOffsetY = 80, stepSpacingY = 70;

        var sequenceNumbers = Draft.Manifest.AllStepsInOrder()
            .Select((t, i) => (StageId: t.Stage.Id, StepId: t.Step.Id, Number: i + 1))
            .ToDictionary(t => (t.StageId, t.StepId), t => t.Number);

        var stageNodes = new Dictionary<string, CanvasNodeViewModel>();
        var stepNodesInOrder = new List<CanvasNodeViewModel>();
        var order = 0;

        foreach (var stage in Draft.Manifest.OrderedStages())
        {
            var pos = Draft.Layout.Stages.GetValueOrDefault(stage.Id) ?? new NodePosition { X = order * stageSpacingX, Y = 80 };
            var stageNode = new CanvasNodeViewModel { NodeKey = stage.Id, IsStage = true, StageId = stage.Id, DisplayName = stage.DisplayName, X = pos.X, Y = pos.Y };
            Nodes.Add(stageNode);
            stageNodes[stage.Id] = stageNode;

            var stepIndex = 0;
            foreach (var step in stage.Steps.OrderBy(s => s.Order))
            {
                var key = WorkflowLayout.StepKey(stage.Id, step.Id);
                var defaultPos = new NodePosition { X = pos.X, Y = pos.Y + stepOffsetY + stepIndex * stepSpacingY };
                var stepPos = Draft.Layout.Steps.GetValueOrDefault(key) ?? defaultPos;
                var stepNode = new CanvasNodeViewModel
                {
                    NodeKey = key, IsStage = false, StageId = stage.Id, StepId = step.Id, DisplayName = step.DisplayName,
                    X = stepPos.X, Y = stepPos.Y,
                    SequenceNumber = sequenceNumbers.GetValueOrDefault((stage.Id, step.Id)),
                };
                Nodes.Add(stepNode);
                Connections.Add(new ConnectionViewModel(stageNode, stepNode, isGrouping: true));
                stepNodesInOrder.Add(stepNode);
                stepIndex++;
            }
            order++;
        }

        // Task 13.1: chain every step in the workflow's actual execution order with a numbered arrow.
        for (var i = 0; i < stepNodesInOrder.Count - 1; i++)
            Connections.Add(new ConnectionViewModel(stepNodesInOrder[i], stepNodesInOrder[i + 1], isGrouping: false));
    }

    /// <summary>Drag-to-reposition -- writes only to the layout draft, never manifest.json (task 13.3 / design.md Decision 14).</summary>
    public void MoveNode(CanvasNodeViewModel node, double newX, double newY)
    {
        node.X = newX;
        node.Y = newY;
        var position = new NodePosition { X = newX, Y = newY };
        if (node.IsStage) Draft.Layout.Stages[node.StageId] = position;
        else Draft.Layout.Steps[node.NodeKey] = position;
        Draft.MarkDirty();
    }

    /// <summary>Node selection opens the corresponding step's/stage's detail editor (task 13.4).</summary>
    [RelayCommand]
    private void SelectNode(CanvasNodeViewModel? node)
    {
        if (node is null) return;
        var stage = Draft.Manifest.Stages.FirstOrDefault(s => s.Id == node.StageId);
        _stageEditor.SelectedStage = stage;
        if (!node.IsStage) _stageEditor.SelectedStep = stage?.Steps.FirstOrDefault(s => s.Id == node.StepId);
        _main.Navigate("StageEditor");
    }

    [RelayCommand]
    private void AddStageOnCanvas()
    {
        _stageEditor.NewStageId = $"stage-{Draft.Manifest.Stages.Count + 1}";
        _stageEditor.AddStageCommand.Execute(null);
        RebuildNodes();
    }

    [RelayCommand]
    private void RemoveNode(CanvasNodeViewModel? node)
    {
        if (node is null) return;
        if (node.IsStage) _stageEditor.RemoveStageCommand.Execute(Draft.Manifest.Stages.FirstOrDefault(s => s.Id == node.StageId));
        else
        {
            var stage = Draft.Manifest.Stages.FirstOrDefault(s => s.Id == node.StageId);
            _stageEditor.RemoveStepCommand.Execute(stage?.Steps.FirstOrDefault(s => s.Id == node.StepId));
        }
        RebuildNodes();
    }

    /// <summary>Steps run strictly in manifest order (design.md Decision 13); the data model has no edge/connection concept to wire a branch with in the first place, so this guard exists only to give a clear message if a future connection-drawing UI attempts it (task 13.5).</summary>
    public bool TryWireStepToStep(string fromStepKey, string toStepKey)
    {
        StatusMessage = "Branching isn't supported in this version -- steps within a stage always run in a single sequence.";
        return false;
    }
}
