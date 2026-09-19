namespace AnalysisPipelineStudio.Core;

/// <summary>Centralizes every on-disk location the app reads/writes, all relative to the repository root (the app's working directory / install location's parent when run from app/AnalysisPipelineStudio).</summary>
public sealed class AppPaths
{
    public string RepoRoot { get; }

    public AppPaths(string repoRoot)
    {
        RepoRoot = repoRoot;
    }

    public string WorkflowsDir => Path.Combine(RepoRoot, "workflows");
    public string WorkflowDir(string workflowId) => Path.Combine(WorkflowsDir, workflowId);
    public string WorkflowJson(string workflowId) => Path.Combine(WorkflowDir(workflowId), "workflow.json");
    public string ManifestJson(string workflowId) => Path.Combine(WorkflowDir(workflowId), "manifest.json");
    public string LayoutJson(string workflowId) => Path.Combine(WorkflowDir(workflowId), "layout.json");
    public string SchemaJson(string workflowId) => Path.Combine(WorkflowDir(workflowId), "schema.json");
    public string SkillsDir(string workflowId) => Path.Combine(WorkflowDir(workflowId), "skills");
    public string SkillPath(string workflowId, string stageId, string stepId) =>
        Path.Combine(SkillsDir(workflowId), stageId, stepId, "SKILL.md");

    public string StateRoot => Path.Combine(RepoRoot, ".analysis-state");
    public string AppConfigJson => Path.Combine(StateRoot, "app-config.json");
    public string WorkflowStateDir(string workflowId) => Path.Combine(StateRoot, workflowId);
    public string QueueDir(string workflowId) => Path.Combine(WorkflowStateDir(workflowId), "queue");
    public string QueueManifestJson(string workflowId) => Path.Combine(QueueDir(workflowId), "manifest.json");
    public string StatesDir(string workflowId) => Path.Combine(WorkflowStateDir(workflowId), "states");
    public string StatesDoneDir(string workflowId) => Path.Combine(StatesDir(workflowId), "done");
    public string StatesBlockedDir(string workflowId) => Path.Combine(StatesDir(workflowId), "blocked");
    public string CheckpointsDir(string workflowId) => Path.Combine(WorkflowStateDir(workflowId), "checkpoints");
    public string LocksDir(string workflowId) => Path.Combine(WorkflowStateDir(workflowId), "locks");
    public string OutputsDir(string workflowId) => Path.Combine(WorkflowStateDir(workflowId), "outputs");

    public string ScratchDir => Path.Combine(StateRoot, "scratch");

    public IEnumerable<string> ManagedDirsForScript(string workflowId)
    {
        yield return WorkflowDir(workflowId);
        yield return WorkflowStateDir(workflowId);
        yield return ScratchDir;
    }
}
