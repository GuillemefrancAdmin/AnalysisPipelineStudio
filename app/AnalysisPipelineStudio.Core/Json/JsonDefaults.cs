using System.Text.Encodings.Web;
using System.Text.Json;

namespace AnalysisPipelineStudio.Core.Json;

public static class JsonDefaults
{
    /// <summary>
    /// snake_case, indented, no BOM, unescaped-unicode-safe -- matches the
    /// shape Write-Utf8NoBom + ConvertTo-Json produced so existing files stay
    /// diffable and any tooling that greps the raw JSON keeps working.
    /// </summary>
    public static readonly JsonSerializerOptions Options = new()
    {
        PropertyNamingPolicy = SnakeCaseNamingPolicy.Instance,
        WriteIndented = true,
        DefaultIgnoreCondition = System.Text.Json.Serialization.JsonIgnoreCondition.Never,
        Encoder = JavaScriptEncoder.UnsafeRelaxedJsonEscaping,
    };

    private static readonly System.Text.Encoding Utf8NoBom = new System.Text.UTF8Encoding(encoderShouldEmitUTF8Identifier: false);

    public static async Task WriteAsync<T>(string path, T value, CancellationToken ct = default)
    {
        var dir = Path.GetDirectoryName(path);
        if (!string.IsNullOrEmpty(dir)) Directory.CreateDirectory(dir);
        var json = JsonSerializer.Serialize(value, Options) + "\n";
        var tmp = path + ".tmp";
        await File.WriteAllTextAsync(tmp, json, Utf8NoBom, ct).ConfigureAwait(false);
        File.Move(tmp, path, overwrite: true);
    }

    public static async Task<T?> ReadAsync<T>(string path, CancellationToken ct = default)
    {
        if (!File.Exists(path)) return default;
        await using var stream = File.OpenRead(path);
        return await JsonSerializer.DeserializeAsync<T>(stream, Options, ct).ConfigureAwait(false);
    }
}
