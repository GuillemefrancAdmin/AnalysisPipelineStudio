using System.Security.Cryptography;
using AnalysisPipelineStudio.Core.Json;
using AnalysisPipelineStudio.Core.Workflows;

namespace AnalysisPipelineStudio.Core.Migration;

public enum MigrationOutcome { AlreadyMigrated, Migrated, VerificationFailed }

public sealed record MigrationResult(MigrationOutcome Outcome, int FilesMoved, string Log);

/// <summary>
/// One-time, idempotent migration of the repository's existing skills/,
/// templates/source-code-analysis-schema.json, and .analysis-state/ content
/// into workflows/legacy-source-analysis/ and .analysis-state/legacy-source-analysis/
/// (design.md Decision 10, Migration Plan; tasks 2.1-2.8).
///
/// Implemented as a copy-then-verify-then-delete-original, not a raw move, so a
/// crash mid-migration never leaves the repository in a state with neither a
/// complete new layout nor an intact old one (task 2.7's checksum verification
/// gate is what makes deleting the originals safe).
/// </summary>
public sealed class LegacyMigration
{
    public const string LegacyWorkflowId = "legacy-source-analysis";

    // Order matches $StageAgents in scripts/run_analysis_pipeline.ps1 / the
    // agent order in documentation/diagram.md. file-queue-orchestrator-agent
    // is excluded -- it is the queue-discovery engine itself, not an LLM stage.
    private static readonly string[] StageOrder =
    {
        "sanitizer-context-ingestion-agent",
        "business-domain-extractor",
        "source-ast-structural-mapper",
        "business-logic-extractor",
        "security-compliance-analyst",
        "performance-scalability-analyst",
        "test-validation-analyst",
        "diagram-designer-context-visualizer",
        "architecture-spec-writer",
    };

    private readonly AppPaths _paths;

    public LegacyMigration(AppPaths paths)
    {
        _paths = paths;
    }

    public bool AlreadyMigrated => Directory.Exists(_paths.WorkflowDir(LegacyWorkflowId));

    public async Task<MigrationResult> RunAsync(CancellationToken ct = default)
    {
        if (AlreadyMigrated) return new MigrationResult(MigrationOutcome.AlreadyMigrated, 0, "workflows/legacy-source-analysis already exists; nothing to do.");

        var log = new System.Text.StringBuilder();
        var oldSkillsDir = Path.Combine(_paths.RepoRoot, "skills");
        var oldSchemaFile = Path.Combine(_paths.RepoRoot, "templates", "source-code-analysis-schema.json");
        var oldStateRoot = _paths.StateRoot;
        var oldSubdirs = new[] { "queue", "states", "checkpoints", "locks", "outputs" };

        Directory.CreateDirectory(_paths.WorkflowDir(LegacyWorkflowId));
        Directory.CreateDirectory(_paths.SkillsDir(LegacyWorkflowId));

        // 2.1 -- each existing stage becomes a stage with exactly one step,
        // reusing the stage id as its sole step's id.
        var manifest = new WorkflowManifest();
        var layout = new WorkflowLayout();
        var order = 0;
        var filesMoved = 0;
        // Matches CanvasViewModel's spacing constants -- 220/60 measured to overlap
        // by ~7px against real stage display names (see CanvasViewModel.RebuildNodes).
        const double layoutSpacingX = 270, layoutY = 80, layoutStepOffsetY = 80;

        foreach (var stageId in StageOrder)
        {
            var srcSkill = Path.Combine(oldSkillsDir, stageId, "SKILL.md");
            if (!File.Exists(srcSkill))
            {
                log.AppendLine($"WARNING: expected skill file missing, skipping stage '{stageId}': {srcSkill}");
                continue;
            }
            var destSkill = _paths.SkillPath(LegacyWorkflowId, stageId, stageId);
            Directory.CreateDirectory(Path.GetDirectoryName(destSkill)!);
            File.Copy(srcSkill, destSkill, overwrite: true);
            filesMoved++;

            var displayName = ToDisplayName(stageId);
            manifest.Stages.Add(new StageDefinition
            {
                Id = stageId,
                DisplayName = displayName,
                Order = order,
                Steps = new System.Collections.ObjectModel.ObservableCollection<StepDefinition>
                {
                    new()
                    {
                        Id = stageId,
                        DisplayName = displayName,
                        Order = 0,
                        SkillPath = $"skills/{stageId}/{stageId}/SKILL.md",
                    },
                },
            });
            layout.Stages[stageId] = new NodePosition { X = order * layoutSpacingX, Y = layoutY };
            layout.Steps[WorkflowLayout.StepKey(stageId, stageId)] = new NodePosition { X = order * layoutSpacingX, Y = layoutY + layoutStepOffsetY };
            order++;
        }

        // 2.3 / 2.5
        await JsonDefaults.WriteAsync(_paths.ManifestJson(LegacyWorkflowId), manifest, ct).ConfigureAwait(false);
        await JsonDefaults.WriteAsync(_paths.LayoutJson(LegacyWorkflowId), layout, ct).ConfigureAwait(false);

        // 2.4
        var workflowDef = new WorkflowDefinition
        {
            Id = LegacyWorkflowId,
            DisplayName = "Legacy Source Analysis",
            Description = "9-stage COBOL/4GL/PHP legacy source and business-process analysis pipeline, migrated from the original skills/ + .analysis-state/ layout.",
            SourceRoots = new List<string> { "source code", "Processus affaires" },
            CreatedAt = DateTime.UtcNow.ToString("yyyy-MM-ddTHH:mm:ssZ"),
        };
        await JsonDefaults.WriteAsync(_paths.WorkflowJson(LegacyWorkflowId), workflowDef, ct).ConfigureAwait(false);

        // 2.2
        if (File.Exists(oldSchemaFile))
        {
            File.Copy(oldSchemaFile, _paths.SchemaJson(LegacyWorkflowId), overwrite: true);
            filesMoved++;
        }
        else
        {
            log.AppendLine($"WARNING: legacy schema file missing at {oldSchemaFile}");
        }

        // 2.6 -- copy .analysis-state/{queue,states,checkpoints,locks,outputs}
        // into .analysis-state/<workflow-id>/{...}, preserving every file.
        Directory.CreateDirectory(_paths.WorkflowStateDir(LegacyWorkflowId));
        foreach (var sub in oldSubdirs)
        {
            var src = Path.Combine(oldStateRoot, sub);
            var dest = Path.Combine(_paths.WorkflowStateDir(LegacyWorkflowId), sub);
            if (!Directory.Exists(src)) continue;
            filesMoved += CopyDirectoryRecursive(src, dest);
        }

        // 2.7 -- verify before removing anything from the original paths.
        // Skills verification is per-stage since the destination layout
        // (skills/<id>/<id>/SKILL.md) differs from the source (skills/<id>/SKILL.md).
        var verifyLog = new System.Text.StringBuilder();
        var skillsVerified = true;
        foreach (var stageId in StageOrder)
        {
            var srcSkill = Path.Combine(oldSkillsDir, stageId, "SKILL.md");
            if (!File.Exists(srcSkill)) continue;
            var destSkill = _paths.SkillPath(LegacyWorkflowId, stageId, stageId);
            if (!FilesMatch(srcSkill, destSkill)) { skillsVerified = false; verifyLog.AppendLine($"MISMATCH: {srcSkill} vs {destSkill}"); }
        }

        var schemaVerified = !File.Exists(oldSchemaFile) || FilesMatch(oldSchemaFile, _paths.SchemaJson(LegacyWorkflowId));

        var stateVerified = true;
        foreach (var sub in oldSubdirs)
        {
            var src = Path.Combine(oldStateRoot, sub);
            var dest = Path.Combine(_paths.WorkflowStateDir(LegacyWorkflowId), sub);
            if (!VerifyDirectoryTreeMatches(src, dest, verifyLog)) stateVerified = false;
        }

        if (!skillsVerified || !schemaVerified || !stateVerified)
        {
            log.Append(verifyLog);
            return new MigrationResult(MigrationOutcome.VerificationFailed, filesMoved, log.ToString());
        }

        // Verification passed -- now it's safe to remove the originals (task 2.7/2.8).
        if (Directory.Exists(oldSkillsDir)) Directory.Delete(oldSkillsDir, recursive: true);
        if (File.Exists(oldSchemaFile)) File.Delete(oldSchemaFile);
        foreach (var sub in oldSubdirs)
        {
            var src = Path.Combine(oldStateRoot, sub);
            if (Directory.Exists(src)) Directory.Delete(src, recursive: true);
        }

        log.AppendLine($"Migrated {filesMoved} files into workflows/{LegacyWorkflowId} and .analysis-state/{LegacyWorkflowId}.");
        return new MigrationResult(MigrationOutcome.Migrated, filesMoved, log.ToString());
    }

    private static string ToDisplayName(string kebabId) =>
        string.Join(' ', kebabId.Split('-').Select(w => char.ToUpperInvariant(w[0]) + w[1..]));

    private static int CopyDirectoryRecursive(string sourceDir, string destDir)
    {
        Directory.CreateDirectory(destDir);
        var count = 0;
        foreach (var file in Directory.GetFiles(sourceDir))
        {
            File.Copy(file, Path.Combine(destDir, Path.GetFileName(file)), overwrite: true);
            count++;
        }
        foreach (var dir in Directory.GetDirectories(sourceDir))
            count += CopyDirectoryRecursive(dir, Path.Combine(destDir, Path.GetFileName(dir)));
        return count;
    }

    private static bool VerifyDirectoryTreeMatches(string sourceDir, string destDir, System.Text.StringBuilder log)
    {
        if (!Directory.Exists(sourceDir)) return true; // nothing to verify
        if (!Directory.Exists(destDir)) { log.AppendLine($"MISSING destination dir: {destDir}"); return false; }

        var srcFiles = Directory.GetFiles(sourceDir, "*", SearchOption.AllDirectories);
        var ok = true;
        foreach (var srcFile in srcFiles)
        {
            var rel = Path.GetRelativePath(sourceDir, srcFile);
            var destFile = Path.Combine(destDir, rel);
            if (!File.Exists(destFile)) { log.AppendLine($"MISSING: {destFile}"); ok = false; continue; }
            if (!FilesMatch(srcFile, destFile)) { log.AppendLine($"CHECKSUM MISMATCH: {srcFile} vs {destFile}"); ok = false; }
        }
        var destFileCount = Directory.GetFiles(destDir, "*", SearchOption.AllDirectories).Length;
        if (destFileCount != srcFiles.Length) { log.AppendLine($"FILE COUNT MISMATCH under {destDir}: source={srcFiles.Length} dest={destFileCount}"); ok = false; }
        return ok;
    }

    private static bool FilesMatch(string a, string b)
    {
        using var sha = SHA256.Create();
        using var fa = File.OpenRead(a);
        using var fb = File.OpenRead(b);
        var ha = sha.ComputeHash(fa);
        var hb = sha.ComputeHash(fb);
        return ha.AsSpan().SequenceEqual(hb);
    }
}
