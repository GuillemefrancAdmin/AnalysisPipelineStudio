using System.Text.Json;
using System.Text.RegularExpressions;
using AnalysisPipelineStudio.Core.Config;
using AnalysisPipelineStudio.Core.Engine;
using AnalysisPipelineStudio.Core.StateManagement;
using AnalysisPipelineStudio.Core.Workflows;

namespace AnalysisPipelineStudio.Core.Assistant;

public sealed record PendingConfirmation(Guid Id, ChatbotActionRequest Request, string Summary);

/// <summary>
/// The in-app chatbot (spec: workflow-assistant, section 6). Backed by the
/// app-wide LLM connection (design.md Decision 8), it reads the workflow
/// catalog/state for context, asks the model to optionally propose one
/// action as a fenced ```action JSON block, classifies that action's risk,
/// and either applies it immediately (low risk) or holds it for explicit
/// operator confirmation (high risk) before executing it through the same
/// services (WorkflowCatalog / WorkflowEditorService / WorkflowRunController)
/// the structured UI uses -- never a separate write path.
/// </summary>
public sealed class WorkflowAssistantService
{
    private readonly AppPaths _paths;
    private readonly AppConfig _appConfig;
    private readonly WorkflowCatalog _catalog;
    private readonly WorkflowEditorService _editor;
    private readonly WorkflowRunController _runController;
    private readonly StateStore _store;
    private readonly OllamaClient _client;
    private readonly ChatbotActionLog _log;
    private readonly PowerShellScriptRunner _scriptRunner = new();

    private readonly List<ChatMessageEntry> _history = new();
    private readonly Dictionary<Guid, PendingConfirmation> _pending = new();

    public IReadOnlyList<ChatMessageEntry> History => _history;
    public IReadOnlyList<PendingConfirmation> PendingConfirmations => _pending.Values.ToList();
    public ChatbotActionLog ActionLog => _log;

    public WorkflowAssistantService(
        AppPaths paths, AppConfig appConfig, WorkflowCatalog catalog, WorkflowEditorService editor,
        WorkflowRunController runController, StateStore store, ChatbotActionLog log)
    {
        _paths = paths;
        _appConfig = appConfig;
        _catalog = catalog;
        _editor = editor;
        _runController = runController;
        _store = store;
        _log = log;
        _client = new OllamaClient();
    }

    public async Task<string> SendAsync(string userMessage, string? selectedWorkflowId, CancellationToken ct = default)
    {
        _history.Add(new ChatMessageEntry("user", userMessage, DateTime.UtcNow));

        var context = await BuildContextAsync(selectedWorkflowId, ct).ConfigureAwait(false);
        var systemPrompt = BuildSystemPrompt(context);

        var result = await _client.ChatAsync(_appConfig.Endpoint, _appConfig.Model, systemPrompt, userMessage, _appConfig.Temperature, TimeSpan.FromSeconds(180), ct: ct).ConfigureAwait(false);
        var reply = result.Content;

        var action = TryParseAction(reply);
        if (action is not null)
        {
            var (stageOrStepCompleted, runActive) = await AssessRiskContextAsync(action, ct).ConfigureAwait(false);
            var risk = RiskClassifier.Classify(action, stageOrStepCompleted, runActive);

            // A drafted script that would exceed its default scope is high-risk
            // regardless of RiskClassifier's default for RunScript (task 6.11) --
            // checked here, before execution, so it's gated rather than just failed.
            if (action.Kind == ChatbotActionKind.RunScript && action.WorkflowId is not null)
            {
                var scope = PowerShellScriptScopeAnalyzer.Analyze(action.Parameters.GetValueOrDefault("script", ""), _paths.ManagedDirsForScript(action.WorkflowId));
                if (scope.ExceedsScope) risk = RiskTier.High;
            }

            if (risk == RiskTier.High)
            {
                var id = Guid.NewGuid();
                var summary = DescribeAction(action);
                _pending[id] = new PendingConfirmation(id, action, summary);
                reply = StripActionBlock(reply) + $"\n\n⚠ This needs your confirmation before I do it: **{summary}**";
            }
            else
            {
                var (success, details) = await ExecuteAsync(action, confirmed: false, ct).ConfigureAwait(false);
                _log.Record(new ChatbotActionLogEntry(DateTime.UtcNow, action.Kind, action.WorkflowId, risk, Confirmed: false, success, DescribeAction(action), details));
                reply = StripActionBlock(reply);
            }
        }

        _history.Add(new ChatMessageEntry("assistant", reply, DateTime.UtcNow));
        return reply;
    }

    public async Task<bool> ConfirmAsync(Guid id, CancellationToken ct = default)
    {
        if (!_pending.Remove(id, out var pending)) return false;
        var (success, details) = await ExecuteAsync(pending.Request, confirmed: true, ct).ConfigureAwait(false);
        _log.Record(new ChatbotActionLogEntry(DateTime.UtcNow, pending.Request.Kind, pending.Request.WorkflowId, RiskTier.High, Confirmed: true, success, pending.Summary, details));
        return success;
    }

    public void Decline(Guid id) => _pending.Remove(id);

    private async Task<(bool StageOrStepCompleted, bool RunActive)> AssessRiskContextAsync(ChatbotActionRequest action, CancellationToken ct)
    {
        var runActive = action.WorkflowId is not null && _runController.GetHandle(action.WorkflowId)?.Status is RunStatus.Running or RunStatus.Paused;
        var stageOrStepCompleted = false;
        if (action.Kind is ChatbotActionKind.RemoveStage or ChatbotActionKind.RemoveStep && action.WorkflowId is not null)
        {
            var manifestEntry = await _store.ReadManifestAsync(action.WorkflowId, ct).ConfigureAwait(false);
            var stageId = action.Parameters.GetValueOrDefault("stageId");
            stageOrStepCompleted = manifestEntry?.Files.Any(f => f.Status == FileStatus.Completed && (f.LastCompletedStage == stageId)) ?? false;
        }
        return (stageOrStepCompleted, runActive == true);
    }

    private async Task<(bool Success, string? Details)> ExecuteAsync(ChatbotActionRequest a, bool confirmed, CancellationToken ct)
    {
        try
        {
            switch (a.Kind)
            {
                case ChatbotActionKind.DraftWorkflow:
                    return await DraftWorkflowAsync(a, ct).ConfigureAwait(false);

                case ChatbotActionKind.CreateWorkflow:
                    await _catalog.CreateAsync(a.Parameters["id"], a.Parameters.GetValueOrDefault("displayName", a.Parameters["id"]), a.Parameters.GetValueOrDefault("description", ""), ct: ct).ConfigureAwait(false);
                    return (true, null);

                case ChatbotActionKind.CloneWorkflow:
                    await _catalog.CloneAsync(a.Parameters["sourceId"], a.Parameters["newId"], ct: ct).ConfigureAwait(false);
                    return (true, null);

                case ChatbotActionKind.DeleteWorkflow:
                    _catalog.Delete(a.Parameters["id"], deleteRunHistory: bool.Parse(a.Parameters.GetValueOrDefault("deleteRunHistory", "false")));
                    return (true, null);

                case ChatbotActionKind.RenameWorkflow:
                    await _catalog.RenameAsync(a.WorkflowId!, a.Parameters["displayName"], a.Parameters.GetValueOrDefault("description", ""), ct).ConfigureAwait(false);
                    return (true, null);

                case ChatbotActionKind.SetSourceRoots:
                    await _catalog.SetSourceRootsAsync(a.WorkflowId!, a.Parameters["sourceRoots"].Split(';', StringSplitOptions.RemoveEmptyEntries), ct).ConfigureAwait(false);
                    return (true, null);

                case ChatbotActionKind.EditStepPrompt:
                {
                    var manifest = await _editor.LoadManifestAsync(a.WorkflowId!, ct).ConfigureAwait(false);
                    var found = manifest.FindStep(a.Parameters["stepId"]) ?? throw new InvalidOperationException("Step not found.");
                    var doc = await _editor.LoadSkillAsync(a.WorkflowId!, found.Step, ct).ConfigureAwait(false);
                    doc.SetSection(a.Parameters.GetValueOrDefault("section", "Role"), a.Parameters["content"]);
                    await _editor.SaveSkillAsync(a.WorkflowId!, found.Step, doc, ct).ConfigureAwait(false);
                    return (true, null);
                }

                case ChatbotActionKind.AddStage:
                {
                    var manifest = await _editor.LoadManifestAsync(a.WorkflowId!, ct).ConfigureAwait(false);
                    var r = await _editor.AddStageAsync(a.WorkflowId!, manifest, a.Parameters["stageId"], a.Parameters.GetValueOrDefault("displayName", a.Parameters["stageId"]), ct).ConfigureAwait(false);
                    return (r.Success, r.Success ? null : string.Join("; ", r.Errors));
                }

                case ChatbotActionKind.AddStep:
                {
                    var manifest = await _editor.LoadManifestAsync(a.WorkflowId!, ct).ConfigureAwait(false);
                    var r = await _editor.AddStepAsync(a.WorkflowId!, manifest, a.Parameters["stageId"], a.Parameters["stepId"], a.Parameters.GetValueOrDefault("displayName", a.Parameters["stepId"]), a.Parameters.GetValueOrDefault("prompt", ""), ct).ConfigureAwait(false);
                    return (r.Success, r.Success ? null : string.Join("; ", r.Errors));
                }

                case ChatbotActionKind.RemoveStage:
                {
                    var manifest = await _editor.LoadManifestAsync(a.WorkflowId!, ct).ConfigureAwait(false);
                    var layout = await _editor.LoadLayoutAsync(a.WorkflowId!, ct).ConfigureAwait(false);
                    var r = await _editor.RemoveStageAsync(a.WorkflowId!, manifest, a.Parameters["stageId"], layout, ct).ConfigureAwait(false);
                    return (r.Success, r.Success ? null : string.Join("; ", r.Errors));
                }

                case ChatbotActionKind.RemoveStep:
                {
                    var manifest = await _editor.LoadManifestAsync(a.WorkflowId!, ct).ConfigureAwait(false);
                    var layout = await _editor.LoadLayoutAsync(a.WorkflowId!, ct).ConfigureAwait(false);
                    var r = await _editor.RemoveStepAsync(a.WorkflowId!, manifest, a.Parameters["stageId"], a.Parameters["stepId"], layout, ct).ConfigureAwait(false);
                    return (r.Success, r.Success ? null : string.Join("; ", r.Errors));
                }

                case ChatbotActionKind.StartRun:
                {
                    var workflow = (await _catalog.ListAsync(ct).ConfigureAwait(false)).First(w => w.Id == a.WorkflowId);
                    var manifest = await _editor.LoadManifestAsync(a.WorkflowId!, ct).ConfigureAwait(false);
                    _runController.Start(a.WorkflowId!, workflow, manifest);
                    return (true, null);
                }

                case ChatbotActionKind.PauseRun:
                    await _runController.PauseAsync(a.WorkflowId!).ConfigureAwait(false);
                    return (true, null);

                case ChatbotActionKind.ResumeRun:
                    _runController.Resume(a.WorkflowId!);
                    return (true, null);

                case ChatbotActionKind.StopRun:
                    await _runController.StopAsync(a.WorkflowId!).ConfigureAwait(false);
                    return (true, null);

                case ChatbotActionKind.ResetQueue:
                    await _runController.ResetQueueAsync(a.WorkflowId!, ct).ConfigureAwait(false);
                    return (true, null);

                case ChatbotActionKind.ResetFile:
                {
                    var manifest = await _store.ReadManifestAsync(a.WorkflowId!, ct).ConfigureAwait(false) ?? throw new InvalidOperationException("No queue for workflow.");
                    var entry = manifest.Files.First(f => f.Path == a.Parameters["path"]);
                    await _runController.ResetSingleFileAsync(a.WorkflowId!, entry, ct).ConfigureAwait(false);
                    return (true, null);
                }

                case ChatbotActionKind.RunScript:
                {
                    var script = a.Parameters["script"];
                    if (!confirmed)
                    {
                        var scope = PowerShellScriptScopeAnalyzer.Analyze(script, _paths.ManagedDirsForScript(a.WorkflowId!));
                        if (scope.ExceedsScope)
                            return (false, "Script exceeds default scope and needs confirmation: " + string.Join("; ", scope.Reasons));
                    }
                    var result = await _scriptRunner.RunAsync(script, _paths.WorkflowDir(a.WorkflowId!), ct).ConfigureAwait(false);
                    // Content + captured output are always logged, confirmed or not (task 6.12).
                    return (result.ExitCode == 0, $"SCRIPT:\n{script}\n\nexit={result.ExitCode}\nSTDOUT:\n{result.Stdout}\nSTDERR:\n{result.Stderr}");
                }

                default:
                    return (false, $"Action '{a.Kind}' is not yet wired up.");
            }
        }
        catch (Exception ex)
        {
            return (false, ex.Message);
        }
    }

    /// <summary>
    /// Task 6.3: drafts an entirely new workflow (stages, steps, prompts,
    /// schema, suggested source root) from the LLM's own JSON spec, using the
    /// same catalog/editor calls a manual create-workflow-then-add-stages
    /// session would make. The spec's shape is documented in the system
    /// prompt (see BuildSystemPrompt) so the model knows what to produce.
    /// </summary>
    private async Task<(bool Success, string? Details)> DraftWorkflowAsync(ChatbotActionRequest a, CancellationToken ct)
    {
        using var specDoc = JsonDocument.Parse(a.Parameters["spec"]);
        var spec = specDoc.RootElement;
        var id = spec.GetProperty("id").GetString()!;
        var sourceRoots = spec.TryGetProperty("sourceRoots", out var sr)
            ? sr.EnumerateArray().Select(x => x.GetString()!).ToList()
            : new List<string>();

        await _catalog.CreateAsync(id, spec.GetProperty("displayName").GetString() ?? id, spec.TryGetProperty("description", out var d) ? d.GetString() ?? "" : "", sourceRoots, ct).ConfigureAwait(false);
        var manifest = await _editor.LoadManifestAsync(id, ct).ConfigureAwait(false);

        foreach (var stage in spec.GetProperty("stages").EnumerateArray())
        {
            var stageId = stage.GetProperty("id").GetString()!;
            var stageDisplay = stage.TryGetProperty("displayName", out var sd) ? sd.GetString() ?? stageId : stageId;
            var r1 = await _editor.AddStageAsync(id, manifest, stageId, stageDisplay, ct).ConfigureAwait(false);
            if (!r1.Success) return (false, string.Join("; ", r1.Errors));

            foreach (var step in stage.GetProperty("steps").EnumerateArray())
            {
                var stepId = step.GetProperty("id").GetString()!;
                var stepDisplay = step.TryGetProperty("displayName", out var pd) ? pd.GetString() ?? stepId : stepId;
                var prompt = step.TryGetProperty("prompt", out var pp) ? pp.GetString() ?? "" : "";
                var r2 = await _editor.AddStepAsync(id, manifest, stageId, stepId, stepDisplay, prompt, ct).ConfigureAwait(false);
                if (!r2.Success) return (false, string.Join("; ", r2.Errors));
            }
        }

        if (spec.TryGetProperty("schema", out var schemaEl))
            await File.WriteAllTextAsync(_paths.SchemaJson(id), schemaEl.GetRawText(), ct).ConfigureAwait(false);

        return (true, $"Drafted workflow '{id}' with {manifest.Stages.Count} stage(s).");
    }

    private async Task<string> BuildContextAsync(string? selectedWorkflowId, CancellationToken ct)
    {
        var workflows = await _catalog.ListAsync(ct).ConfigureAwait(false);
        var sb = new System.Text.StringBuilder();
        sb.AppendLine("WORKFLOWS:");
        foreach (var w in workflows)
        {
            var handle = _runController.GetHandle(w.Id);
            sb.AppendLine($"- {w.Id} (\"{w.DisplayName}\"): sources=[{string.Join(", ", w.SourceRoots)}] runStatus={handle?.Status.ToString() ?? "Idle"}");
        }

        if (selectedWorkflowId is not null && workflows.Any(w => w.Id == selectedWorkflowId))
        {
            var manifest = await _editor.LoadManifestAsync(selectedWorkflowId, ct).ConfigureAwait(false);
            sb.AppendLine($"\nSELECTED WORKFLOW: {selectedWorkflowId}");
            sb.AppendLine("STAGES/STEPS:");
            foreach (var (stage, step) in manifest.AllStepsInOrder())
                sb.AppendLine($"- {stage.Id}.{step.Id} (\"{step.DisplayName}\")");

            var danglingMappings = await _editor.FindDanglingSchemaMappingsAsync(selectedWorkflowId, manifest, ct).ConfigureAwait(false);
            sb.AppendLine($"SCHEMA MAPPING: {(danglingMappings.Count == 0 ? "no dangling x-producedBy references" : $"{danglingMappings.Count} dangling x-producedBy reference(s): {string.Join(", ", danglingMappings)}")}");

            var queue = await _store.ReadManifestAsync(selectedWorkflowId, ct).ConfigureAwait(false);
            if (queue is not null)
            {
                var counts = queue.Files.GroupBy(f => f.Status).ToDictionary(g => g.Key, g => g.Count());
                sb.AppendLine($"QUEUE: {queue.Files.Count} file(s) -- " + string.Join(", ", counts.Select(kv => $"{kv.Key}={kv.Value}")));
            }
        }

        sb.AppendLine($"\nAPP-WIDE SETTINGS: endpoint={_appConfig.Endpoint} model={_appConfig.Model} temperature={_appConfig.Temperature} workerCount={_appConfig.WorkerCount} timeoutSeconds={_appConfig.TimeoutSeconds} stallMultiplier={_appConfig.StallMultiplier}");
        return sb.ToString();
    }

    private const string SystemPromptTemplate = """
        You are the in-app assistant for Analysis Pipeline Studio, a local workflow orchestration tool. You can read and act on the workflow catalog, workflow definitions, and run state described below.

        __CONTEXT__

        If the operator's request calls for a concrete action, respond conversationally and then include, as the LAST thing in your reply, exactly one fenced block:
        ```action
        {"kind": "<ActionKind>", "workflowId": "<id-or-null>", "parameters": {"key": "value"}}
        ```
        Valid ActionKind values: CreateWorkflow, DraftWorkflow, CloneWorkflow, DeleteWorkflow, RenameWorkflow, SetSourceRoots, EditStepPrompt, AddStage, AddStep, RemoveStage, RemoveStep, StartRun, PauseRun, ResumeRun, StopRun, ResetFile, ResetQueue, RunScript.

        DraftWorkflow builds an entire new workflow from a natural-language description in one action. Its parameters must contain a single "spec" key holding a JSON string (not an object) of this shape:
        {"id": "kebab-id", "displayName": "...", "description": "...", "sourceRoots": ["..."], "stages": [{"id": "kebab-id", "displayName": "...", "steps": [{"id": "kebab-id", "displayName": "...", "prompt": "the step's Role/instructions text"}]}], "schema": {"type": "object", "properties": {...}}}
        RunScript's parameters must contain a "script" key with the PowerShell source to run in the selected workflow's own directory; it has no network access and can only touch that workflow's own managed directories.
        If no action is needed, do not include an action block at all -- just answer normally.
        """;

    private static string BuildSystemPrompt(string context) => SystemPromptTemplate.Replace("__CONTEXT__", context);

    // The "action" language tag is a hint, not something every model reliably
    // reproduces -- confirmed live against llama3.2:1b, which twice replied
    // with a plain ``` fence instead of ```action despite the system prompt's
    // instruction. Matching the tag as optional (and taking the LAST fenced
    // block in the reply, in case earlier ones are unrelated examples) avoids
    // silently dropping an otherwise well-formed action.
    private static readonly Regex ActionBlockRegex = new(@"```(?:action)?\s*(\{.*?\})\s*```", RegexOptions.Singleline);

    private static ChatbotActionRequest? TryParseAction(string reply)
    {
        var matches = ActionBlockRegex.Matches(reply);
        if (matches.Count == 0) return null;
        var match = matches[^1];
        try
        {
            using var doc = JsonDocument.Parse(match.Groups[1].Value);
            var root = doc.RootElement;
            if (!root.TryGetProperty("kind", out var kindProp) || kindProp.ValueKind != JsonValueKind.String) return null;
            if (!Enum.TryParse<ChatbotActionKind>(kindProp.GetString(), out var kind)) return null;
            var workflowId = root.TryGetProperty("workflowId", out var w) && w.ValueKind == JsonValueKind.String ? w.GetString() : null;
            var parameters = new Dictionary<string, string>();
            if (root.TryGetProperty("parameters", out var p) && p.ValueKind == JsonValueKind.Object)
                foreach (var prop in p.EnumerateObject())
                    parameters[prop.Name] = prop.Value.ValueKind == JsonValueKind.String ? prop.Value.GetString()! : prop.Value.GetRawText();
            return new ChatbotActionRequest(kind, workflowId, parameters);
        }
        catch
        {
            return null; // malformed action block -- treated as no action rather than guessing (task 6.6 spirit: never silently execute something unvalidated)
        }
    }

    /// <summary>Removes only the LAST fenced block (the one TryParseAction actually used), so an earlier, unrelated fenced example in the same reply is left intact for the operator to read.</summary>
    private static string StripActionBlock(string reply)
    {
        var matches = ActionBlockRegex.Matches(reply);
        if (matches.Count == 0) return reply;
        var last = matches[^1];
        return (reply[..last.Index] + reply[(last.Index + last.Length)..]).TrimEnd();
    }

    private static string DescribeAction(ChatbotActionRequest a) =>
        $"{a.Kind}" + (a.WorkflowId is null ? "" : $" on '{a.WorkflowId}'") + (a.Parameters.Count == 0 ? "" : $" ({string.Join(", ", a.Parameters.Select(kv => $"{kv.Key}={kv.Value}"))})");
}
