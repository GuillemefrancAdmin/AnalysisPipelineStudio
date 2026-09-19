using AnalysisPipelineStudio.Core.Config;
using AnalysisPipelineStudio.Core.Skills;
using AnalysisPipelineStudio.Core.StateManagement;
using AnalysisPipelineStudio.Core.Workflows;

namespace AnalysisPipelineStudio.Core.Engine;

public sealed record StepRunLog(string StageId, string StepId, double ElapsedSeconds, long TotalTokens, bool Failed);

/// <summary>
/// Runs one file through a workflow's stages/steps sequentially (tasks
/// 8.2-8.6), generalizing run_analysis_pipeline.ps1's Invoke-FileAnalysis to
/// any workflow's manifest instead of the hardcoded 9-stage chain. Each step
/// receives the source file content plus every prior step's saved output in
/// this file's run, labeled by step display name -- a general default since,
/// unlike the legacy script's hand-curated per-stage context, an arbitrary
/// operator-defined workflow has no fixed notion of "which prior stage
/// matters to this one." A workflow author controls relevance through each
/// step's own SKILL.md instructions instead.
/// </summary>
public sealed class PipelineRunner
{
    private readonly AppPaths _paths;
    private readonly StateStore _store;
    private readonly OllamaClient _client;
    private readonly AppConfig _appConfig;

    public PipelineRunner(AppPaths paths, StateStore store, OllamaClient client, AppConfig appConfig)
    {
        _paths = paths;
        _store = store;
        _client = client;
        _appConfig = appConfig;
    }

    public async Task<FileState> RunFileAsync(
        string workflowId, WorkflowDefinition workflow, WorkflowManifest manifest,
        QueueFileEntry entry, StallGuard stallGuard, QueueManifest? currentManifest,
        Action<StepRunLog>? onStepComplete, CancellationToken ct)
    {
        var sourcePath = Path.Combine(_paths.RepoRoot, entry.Path.Replace('/', Path.DirectorySeparatorChar));
        var state = await _store.ReadStateAsync(workflowId, entry.StateFile, ct).ConfigureAwait(false)
            ?? throw new InvalidOperationException($"Missing state file for {entry.Path}");

        state.Status = FileStatus.InProgress;
        state.StartedAt ??= DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ");
        state.BlockerOrError = null;

        var outRelDir = Path.GetDirectoryName(entry.Path)?.Replace('\\', '/') ?? "";
        var outDir = Path.Combine(_paths.OutputsDir(workflowId), outRelDir.Replace('/', Path.DirectorySeparatorChar));
        Directory.CreateDirectory(outDir);
        var intermediatesDir = Path.Combine(outDir, "intermediates");
        Directory.CreateDirectory(intermediatesDir);

        var code = await File.ReadAllTextAsync(sourcePath, ct).ConfigureAwait(false);
        var allSteps = manifest.AllStepsInOrder().ToList();

        var resumeIndex = ResolveResumeIndex(allSteps, state);
        var fileBudgetSeconds = stallGuard.FileBudgetSeconds(currentManifest);
        var elapsedBeforeThisFile = state.TokenUsage.RunTotalElapsedSeconds;

        for (var i = resumeIndex; i < allSteps.Count; i++)
        {
            var (stage, step) = allSteps[i];
            var settings = ModelResolver.Resolve(_appConfig, workflow, stage, step);

            string content;
            var attempt = 0;
            while (true)
            {
                var elapsedThisFile = state.TokenUsage.RunTotalElapsedSeconds - elapsedBeforeThisFile;
                var budget = stallGuard.RemainingBudget(fileBudgetSeconds, attempt, elapsedThisFile);
                var effectiveTimeout = TimeSpan.FromSeconds(Math.Min(budget.TotalSeconds, settings.TimeoutSeconds));

                var skillPath = Path.Combine(_paths.WorkflowDir(workflowId), step.SkillPath.Replace('/', Path.DirectorySeparatorChar));
                var skill = SkillDocument.Parse(await File.ReadAllTextAsync(skillPath, ct).ConfigureAwait(false));
                var systemPrompt = BuildSystemPrompt(skill);
                var userContent = await BuildUserContentAsync(code, entry.Path, intermediatesDir, allSteps, i, ct).ConfigureAwait(false);

                var startedAt = DateTime.UtcNow;
                try
                {
                    var result = await _client.ChatAsync(settings.Endpoint, settings.Model, systemPrompt, userContent, settings.Temperature, effectiveTimeout, ct: ct).ConfigureAwait(false);
                    content = OutputMerger.StripCodeFence(result.Content);
                    var endedAt = DateTime.UtcNow;
                    RecordAgentTiming(state, step.Id, settings.Model, startedAt, endedAt, result.Usage);
                    onStepComplete?.Invoke(new StepRunLog(stage.Id, step.Id, (endedAt - startedAt).TotalSeconds, result.Usage.TotalTokens, false));
                    break;
                }
                catch (Exception) when (attempt == 0)
                {
                    // Stall/failure retry once with extra margin (task 9.3), then fall through to blocking.
                    attempt++;
                    continue;
                }
                catch (Exception ex)
                {
                    state.Status = FileStatus.Blocked;
                    state.BlockerOrError = ex.Message;
                    state.NextAction = $"retry_from_{state.LastCompletedStage ?? step.Id}";
                    state.UpdatedAt = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ");
                    onStepComplete?.Invoke(new StepRunLog(stage.Id, step.Id, 0, 0, true));
                    await _store.SaveStateAsync(workflowId, entry.StateFile, state, ct).ConfigureAwait(false);
                    return state;
                }
            }

            await File.WriteAllTextAsync(Path.Combine(intermediatesDir, $"{step.Id}.txt"), content, ct).ConfigureAwait(false);
            state.LastCompletedStep = $"{stage.Id}.{step.Id}";
            if (i == allSteps.Count - 1 || allSteps[i + 1].Stage.Id != stage.Id)
                state.LastCompletedStage = stage.Id; // every step in this stage is now done
            state.UpdatedAt = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ");
            await _store.SaveStateAsync(workflowId, entry.StateFile, state, ct).ConfigureAwait(false);
        }

        await FinalizeOutputAsync(workflowId, workflow, entry, outDir, intermediatesDir, allSteps, state, ct).ConfigureAwait(false);
        stallGuard.RecordCompletedFile(state.TokenUsage.RunTotalElapsedSeconds - elapsedBeforeThisFile);
        return state;
    }

    private static int ResolveResumeIndex(List<(StageDefinition Stage, StepDefinition Step)> allSteps, FileState state)
    {
        if (!string.IsNullOrEmpty(state.LastCompletedStep))
        {
            var idx = allSteps.FindIndex(t => $"{t.Stage.Id}.{t.Step.Id}" == state.LastCompletedStep);
            if (idx >= 0) return idx + 1;
        }
        if (!string.IsNullOrEmpty(state.LastCompletedStage))
        {
            var lastIdxInStage = allSteps.FindLastIndex(t => t.Stage.Id == state.LastCompletedStage);
            if (lastIdxInStage >= 0) return lastIdxInStage + 1;
        }
        return 0;
    }

    private static string BuildSystemPrompt(SkillDocument skill)
    {
        var parts = new List<string>();
        foreach (var heading in new[] { "Role", "Mission", "Inputs", "Responsibilities", "Workflow", "Expected output", "Quality rules" })
        {
            var body = skill.GetSection(heading);
            if (!string.IsNullOrWhiteSpace(body)) parts.Add($"{heading}:\n{body}");
        }
        return string.Join("\n\n", parts);
    }

    private static async Task<string> BuildUserContentAsync(
        string code, string relativePath, string intermediatesDir,
        List<(StageDefinition Stage, StepDefinition Step)> allSteps, int currentIndex, CancellationToken ct)
    {
        var parts = new List<string> { $"FILE PATH: {relativePath}", $"CODE:\n{code}" };
        for (var j = 0; j < currentIndex; j++)
        {
            var priorStep = allSteps[j].Step;
            var priorPath = Path.Combine(intermediatesDir, $"{priorStep.Id}.txt");
            if (!File.Exists(priorPath)) continue;
            var priorContent = await File.ReadAllTextAsync(priorPath, ct).ConfigureAwait(false);
            parts.Add($"{priorStep.DisplayName.ToUpperInvariant()} OUTPUT:\n{priorContent}");
        }
        return string.Join("\n\n", parts);
    }

    private static void RecordAgentTiming(FileState state, string stepId, string modelName, DateTime startedAt, DateTime endedAt, ChatUsage usage)
    {
        if (!state.TokenUsage.Agents.TryGetValue(stepId, out var agent))
            state.TokenUsage.Agents[stepId] = agent = new AgentUsage();

        var elapsed = Math.Round((endedAt - startedAt).TotalSeconds, 2);
        agent.ModelName = modelName;
        agent.StartedAt = startedAt.ToString("yyyy-MM-ddTHH:mm:ssZ");
        agent.EndedAt = endedAt.ToString("yyyy-MM-ddTHH:mm:ssZ");
        agent.ElapsedSeconds = elapsed;
        agent.PromptTokens = usage.PromptTokens;
        agent.CompletionTokens = usage.CompletionTokens;
        agent.TotalTokens = usage.TotalTokens;

        state.TokenUsage.RunTotalTokens += usage.TotalTokens;
        state.TokenUsage.RunTotalElapsedSeconds = Math.Round(state.TokenUsage.RunTotalElapsedSeconds + elapsed, 2);
    }

    private async Task FinalizeOutputAsync(
        string workflowId, WorkflowDefinition workflow, QueueFileEntry entry, string outDir, string intermediatesDir,
        List<(StageDefinition Stage, StepDefinition Step)> allSteps, FileState state, CancellationToken ct)
    {
        var schemaPath = _paths.SchemaJson(workflowId);
        var outputRefs = new List<string>();
        var leafName = Path.GetFileName(entry.Path);

        if (File.Exists(schemaPath))
        {
            var schemaText = await File.ReadAllTextAsync(schemaPath, ct).ConfigureAwait(false);
            var schemaNode = System.Text.Json.Nodes.JsonNode.Parse(schemaText)!;
            var rawOutputs = new Dictionary<string, string>();
            foreach (var (_, step) in allSteps)
            {
                var p = Path.Combine(intermediatesDir, $"{step.Id}.txt");
                if (File.Exists(p)) rawOutputs[step.Id] = await File.ReadAllTextAsync(p, ct).ConfigureAwait(false);
            }

            var mergeResult = OutputMerger.Merge(schemaNode, rawOutputs);
            if (mergeResult.Merged is not null)
            {
                var reportPath = Path.Combine(outDir, $"{leafName}.json");
                await File.WriteAllTextAsync(reportPath, mergeResult.Merged.ToJsonString(new System.Text.Json.JsonSerializerOptions { WriteIndented = true }) + "\n", ct).ConfigureAwait(false);
                outputRefs.Add($".analysis-state/{workflowId}/outputs/{Path.GetDirectoryName(entry.Path)?.Replace('\\', '/')}/{leafName}.json".Replace("//", "/"));
                state.Status = FileStatus.Completed;
                state.NextAction = "none";
            }
            else
            {
                state.Status = FileStatus.Blocked;
                state.BlockerOrError = "No schema nodes could be mapped to a produced step output.";
                state.NextAction = "review_schema_mapping";
            }
        }
        else
        {
            state.Status = FileStatus.Completed;
            state.NextAction = "none";
        }

        state.OutputReferences = outputRefs;
        state.UpdatedAt = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ");
        await _store.SaveStateAsync(workflowId, entry.StateFile, state, ct).ConfigureAwait(false);
    }
}
