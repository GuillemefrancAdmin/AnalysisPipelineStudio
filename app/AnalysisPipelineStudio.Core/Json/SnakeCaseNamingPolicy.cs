using System.Text;
using System.Text.Json;

namespace AnalysisPipelineStudio.Core.Json;

/// <summary>
/// Converts PascalCase C# property names to the snake_case field names already
/// used by templates/*.json and every file under .analysis-state/, so the
/// on-disk contract stays byte-for-byte compatible with the .ps1 scripts.
/// </summary>
public sealed class SnakeCaseNamingPolicy : JsonNamingPolicy
{
    public static readonly SnakeCaseNamingPolicy Instance = new();

    public override string ConvertName(string name)
    {
        var sb = new StringBuilder(name.Length + 8);
        for (var i = 0; i < name.Length; i++)
        {
            var c = name[i];
            if (char.IsUpper(c))
            {
                if (i > 0) sb.Append('_');
                sb.Append(char.ToLowerInvariant(c));
            }
            else
            {
                sb.Append(c);
            }
        }
        return sb.ToString();
    }
}
