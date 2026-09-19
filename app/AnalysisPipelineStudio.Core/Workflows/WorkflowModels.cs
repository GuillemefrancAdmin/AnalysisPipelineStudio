using System.Collections.ObjectModel;

namespace AnalysisPipelineStudio.Core.Workflows;

/// <summary>Per-step/stage/workflow override of run configuration. Any field left null falls through to the next level in the resolution chain (see ModelResolver).</summary>
public sealed class ModelOverrides
{
    public string? Endpoint { get; set; }
    public string? Model { get; set; }
    public double? Temperature { get; set; }
    public int? TimeoutSeconds { get; set; }
}

/// <summary>workflows/&lt;workflow-id&gt;/workflow.json (design.md Decision 3).</summary>
public sealed class WorkflowDefinition
{
    public string Id { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public string Description { get; set; } = "";
    public List<string> SourceRoots { get; set; } = new();
    public ModelOverrides Defaults { get; set; } = new();
    public string CreatedAt { get; set; } = "";
}

/// <summary>One step inside a stage -- the atomic prompt/model unit (design.md Decision 3/13).</summary>
public sealed class StepDefinition
{
    public string Id { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public int Order { get; set; }

    /// <summary>Relative to the workflow directory, e.g. skills/&lt;stage-id&gt;/&lt;step-id&gt;/SKILL.md.</summary>
    public string SkillPath { get; set; } = "";
    public ModelOverrides Overrides { get; set; } = new();
}

/// <summary>A named grouping of one or more ordered steps, executed sequentially (design.md Decision 3/13).</summary>
public sealed class StageDefinition
{
    public string Id { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public int Order { get; set; }
    public ModelOverrides Overrides { get; set; } = new();

    /// <summary>ObservableCollection (not List) so WPF's stage/canvas editors see live Add/Remove/reorder without an explicit rebind (design.md Decision 16).</summary>
    public ObservableCollection<StepDefinition> Steps { get; set; } = new();
}

/// <summary>workflows/&lt;workflow-id&gt;/manifest.json.</summary>
public sealed class WorkflowManifest
{
    /// <summary>ObservableCollection (not List) so WPF's stage/canvas editors see live Add/Remove/reorder without an explicit rebind (design.md Decision 16).</summary>
    public ObservableCollection<StageDefinition> Stages { get; set; } = new();

    public IEnumerable<StageDefinition> OrderedStages() => Stages.OrderBy(s => s.Order);

    public (StageDefinition Stage, StepDefinition Step)? FindStep(string stepId)
    {
        foreach (var stage in Stages)
        foreach (var step in stage.Steps)
            if (step.Id == stepId)
                return (stage, step);
        return null;
    }

    /// <summary>Every step across every stage, in execution order (stage order, then step order within the stage).</summary>
    public IEnumerable<(StageDefinition Stage, StepDefinition Step)> AllStepsInOrder()
    {
        foreach (var stage in OrderedStages())
        foreach (var step in stage.Steps.OrderBy(s => s.Order))
            yield return (stage, step);
    }
}

public sealed class NodePosition
{
    public double X { get; set; }
    public double Y { get; set; }
}

/// <summary>workflows/&lt;workflow-id&gt;/layout.json -- canvas positions only, kept separate from manifest.json (design.md Decision 14) so dragging a node never diffs an execution-relevant file.</summary>
public sealed class WorkflowLayout
{
    /// <summary>Keyed by stage id.</summary>
    public Dictionary<string, NodePosition> Stages { get; set; } = new();

    /// <summary>Keyed by "&lt;stageId&gt;/&lt;stepId&gt;".</summary>
    public Dictionary<string, NodePosition> Steps { get; set; } = new();

    public static string StepKey(string stageId, string stepId) => $"{stageId}/{stepId}";
}
