using System.Text.Json.Nodes;
using System.Text.RegularExpressions;
using Json.Schema;

namespace AnalysisPipelineStudio.Core.Engine;

public sealed record SchemaMappingEntry(string JsonPointer, string StageId, string StepId);

public sealed record MergeResult(JsonNode? Merged, List<string> UnmappedPointers);

/// <summary>
/// Merges each step's raw output into one structured JSON result per the
/// workflow's schema.json x-producedBy mapping (task 8.5), then validates the
/// merged result against the schema (task 8.6). Also used by the schema
/// editor to list/validate node-to-step mappings (tasks 14.2/14.4/14.5).
/// </summary>
public static class OutputMerger
{
    private static readonly Regex CodeFence = new(@"\A```[a-zA-Z0-9]*\s*\r?\n(.*?)\r?\n?```\s*\z", RegexOptions.Singleline);

    public static string StripCodeFence(string text)
    {
        var trimmed = text.Trim();
        var match = CodeFence.Match(trimmed);
        return match.Success ? match.Groups[1].Value : trimmed;
    }

    /// <summary>Finds every "x-producedBy": "&lt;stageId&gt;.&lt;stepId&gt;" keyword in the schema, with its JSON Pointer location.</summary>
    public static List<SchemaMappingEntry> FindMappings(JsonNode schemaRoot)
    {
        var results = new List<SchemaMappingEntry>();
        Walk(schemaRoot, "");
        return results;

        void Walk(JsonNode? node, string pointer)
        {
            if (node is not JsonObject obj) return;
            if (obj.TryGetPropertyValue("x-producedBy", out var producedBy) && producedBy is JsonValue v && v.TryGetValue<string>(out var s))
            {
                var dot = s.IndexOf('.');
                if (dot > 0) results.Add(new SchemaMappingEntry(pointer, s[..dot], s[(dot + 1)..]));
            }
            if (obj.TryGetPropertyValue("properties", out var props) && props is JsonObject propsObj)
                foreach (var (name, child) in propsObj)
                    Walk(child, $"{pointer}/properties/{name}");
            if (obj.TryGetPropertyValue("items", out var items))
                Walk(items, $"{pointer}/items");
        }
    }

    /// <summary>Every x-producedBy value must reference an existing stage.step id (task 14.5).</summary>
    public static List<string> FindDanglingMappings(JsonNode schemaRoot, ISet<string> validStageDotStepIds)
    {
        var mappings = FindMappings(schemaRoot);
        return mappings
            .Where(m => !validStageDotStepIds.Contains($"{m.StageId}.{m.StepId}"))
            .Select(m => m.JsonPointer)
            .ToList();
    }

    public static MergeResult Merge(JsonNode schemaRoot, IReadOnlyDictionary<string, string> stepRawOutputs)
    {
        var unmapped = new List<string>();
        var merged = MergeNode(schemaRoot, "", stepRawOutputs, unmapped);
        return new MergeResult(merged, unmapped);
    }

    private static JsonNode? MergeNode(JsonNode? schemaNode, string pointer, IReadOnlyDictionary<string, string> stepRawOutputs, List<string> unmapped)
    {
        if (schemaNode is not JsonObject schemaObj) return null;

        if (schemaObj.TryGetPropertyValue("x-producedBy", out var producedBy) && producedBy is JsonValue v && v.TryGetValue<string>(out var mapping))
        {
            var dot = mapping.IndexOf('.');
            var stepId = dot > 0 ? mapping[(dot + 1)..] : mapping;
            if (!stepRawOutputs.TryGetValue(stepId, out var raw)) { unmapped.Add(pointer); return null; }
            try { return JsonNode.Parse(StripCodeFence(raw)); }
            catch { return JsonValue.Create(raw); }
        }

        if (schemaObj.TryGetPropertyValue("properties", out var props) && props is JsonObject propsObj)
        {
            var result = new JsonObject();
            var any = false;
            foreach (var (name, childSchema) in propsObj)
            {
                var childValue = MergeNode(childSchema, $"{pointer}/properties/{name}", stepRawOutputs, unmapped);
                if (childValue is null) continue;
                result[name] = childValue;
                any = true;
            }
            return any ? result : null;
        }

        unmapped.Add(pointer);
        return null;
    }

    /// <summary>Well-formedness validation of the merged result against schema.json (task 8.6 / 14.5).</summary>
    public static EvaluationResults Validate(string schemaJson, JsonNode? merged)
    {
        var schema = JsonSchema.FromText(schemaJson);
        var element = merged is null
            ? default
            : System.Text.Json.JsonSerializer.SerializeToElement(merged);
        return schema.Evaluate(element, new EvaluationOptions { OutputFormat = OutputFormat.List });
    }
}
