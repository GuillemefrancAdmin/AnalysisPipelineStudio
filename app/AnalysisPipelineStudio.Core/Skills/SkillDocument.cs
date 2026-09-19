using System.Text;
using System.Text.RegularExpressions;

namespace AnalysisPipelineStudio.Core.Skills;

/// <summary>One named section of a SKILL.md body, in original document order.</summary>
public sealed record SkillSection(string Heading, string Body);

/// <summary>
/// Parses/writes a step's SKILL.md (frontmatter + Role/Mission/Inputs/Responsibilities/
/// Workflow/Expected output/Quality rules sections -- design.md Decision 4, task 12.4).
/// Every section actually present in the file -- known or not -- round-trips through
/// Sections in original order, so a file that drifts from the expected shape (extra
/// headings like "Schema coverage") never silently loses content on save (task 12.5 /
/// design.md Risks: raw-Markdown fallback).
/// </summary>
public sealed class SkillDocument
{
    private static readonly string[] KnownHeadingOrder =
    {
        "Role", "Mission", "Inputs", "Responsibilities", "Workflow", "Expected output", "Quality rules",
    };

    public string Title { get; set; } = "";
    public string FrontmatterName { get; set; } = "";
    public string FrontmatterDescription { get; set; } = "";
    public List<SkillSection> Sections { get; set; } = new();

    public string? GetSection(string heading) =>
        Sections.FirstOrDefault(s => string.Equals(s.Heading, heading, StringComparison.OrdinalIgnoreCase))?.Body;

    public void SetSection(string heading, string body)
    {
        var idx = Sections.FindIndex(s => string.Equals(s.Heading, heading, StringComparison.OrdinalIgnoreCase));
        if (idx >= 0) Sections[idx] = new SkillSection(Sections[idx].Heading, body);
        else Sections.Add(new SkillSection(heading, body));
    }

    /// <summary>Whether every section found in the file is one of the expected headings -- true means the structured form editor covers 100% of the content; false means content lives outside the known fields and only the raw editor is safe to use.</summary>
    public bool IsFullyStructured =>
        Sections.All(s => KnownHeadingOrder.Contains(s.Heading, StringComparer.OrdinalIgnoreCase));

    private static readonly Regex FrontmatterRegex = new(@"\A---\r?\n(.*?)\r?\n---\r?\n", RegexOptions.Singleline);
    private static readonly Regex HeadingRegex = new(@"^##\s+(.+?)\s*$", RegexOptions.Multiline);
    private static readonly Regex TitleRegex = new(@"^#\s+(.+?)\s*$", RegexOptions.Multiline);

    public static SkillDocument Parse(string rawMarkdown)
    {
        var doc = new SkillDocument();
        var body = rawMarkdown;

        var fmMatch = FrontmatterRegex.Match(rawMarkdown);
        if (fmMatch.Success)
        {
            body = rawMarkdown[fmMatch.Length..];
            foreach (var line in fmMatch.Groups[1].Value.Split('\n'))
            {
                var trimmed = line.TrimEnd('\r');
                var colon = trimmed.IndexOf(':');
                if (colon < 0) continue;
                var key = trimmed[..colon].Trim();
                var value = trimmed[(colon + 1)..].Trim();
                if (key.Equals("name", StringComparison.OrdinalIgnoreCase)) doc.FrontmatterName = value;
                else if (key.Equals("description", StringComparison.OrdinalIgnoreCase)) doc.FrontmatterDescription = value;
            }
        }

        var titleMatch = TitleRegex.Match(body);
        if (titleMatch.Success) doc.Title = titleMatch.Groups[1].Value.Trim();

        var headingMatches = HeadingRegex.Matches(body).Cast<Match>().ToList();
        for (var i = 0; i < headingMatches.Count; i++)
        {
            var heading = headingMatches[i].Groups[1].Value.Trim();
            var start = headingMatches[i].Index + headingMatches[i].Length;
            var end = i + 1 < headingMatches.Count ? headingMatches[i + 1].Index : body.Length;
            var content = body[start..end].Trim('\r', '\n');
            doc.Sections.Add(new SkillSection(heading, content));
        }

        return doc;
    }

    public string ToMarkdown()
    {
        var sb = new StringBuilder();
        sb.Append("---\n");
        sb.Append($"name: {FrontmatterName}\n");
        sb.Append($"description: {FrontmatterDescription}\n");
        sb.Append("---\n\n");
        sb.Append($"# {Title}\n\n");

        // Known sections first, in the canonical order, then anything else in
        // its original relative order -- keeps structured-editor saves and
        // raw-fallback saves both stable and diff-friendly.
        var written = new HashSet<string>(StringComparer.OrdinalIgnoreCase);
        foreach (var heading in KnownHeadingOrder)
        {
            var section = Sections.FirstOrDefault(s => string.Equals(s.Heading, heading, StringComparison.OrdinalIgnoreCase));
            if (section is null) continue;
            AppendSection(sb, section);
            written.Add(heading);
        }
        foreach (var section in Sections)
        {
            if (written.Contains(section.Heading)) continue;
            AppendSection(sb, section);
        }

        return sb.ToString().TrimEnd('\n') + "\n";
    }

    private static void AppendSection(StringBuilder sb, SkillSection section)
    {
        sb.Append($"## {section.Heading}\n");
        sb.Append(section.Body.Trim('\r', '\n'));
        sb.Append("\n\n");
    }
}
