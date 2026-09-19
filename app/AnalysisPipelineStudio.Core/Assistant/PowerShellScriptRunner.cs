using System.Diagnostics;
using System.Text.RegularExpressions;

namespace AnalysisPipelineStudio.Core.Assistant;

public sealed record ScriptRunResult(string Stdout, string Stderr, int ExitCode);
public sealed record ScriptScopeCheck(bool ExceedsScope, IReadOnlyList<string> Reasons);

/// <summary>
/// Drafts-to-execution path for chatbot-authored PowerShell (tasks 6.9-6.11).
/// Scope analysis is a static, best-effort scan -- not a real sandbox -- so it
/// errs toward flagging anything ambiguous as exceeding scope rather than
/// silently allowing it; the risk gate (task 6.11) is the actual safety net.
/// </summary>
public static class PowerShellScriptScopeAnalyzer
{
    private static readonly string[] NetworkPatterns =
    {
        "Invoke-WebRequest", "Invoke-RestMethod", "Net.WebClient", "System.Net.Http",
        "Start-BitsTransfer", "curl ", "wget ", "iwr ", "irm ",
    };

    private static readonly string[] DestructiveOrSystemPatterns =
    {
        "Remove-Item", "rm ", "del ", "rd ", "Format-Volume", "Stop-Process", "Stop-Computer",
        "Restart-Computer", "Set-ExecutionPolicy", "New-ScheduledTask", "Register-ScheduledTask",
        "Set-Content", "Out-File", "Move-Item", "Rename-Item",
    };

    private static readonly Regex WindowsPath = new(@"[A-Za-z]:\\[^\s""'|;]+", RegexOptions.Compiled);

    public static ScriptScopeCheck Analyze(string script, IEnumerable<string> allowedDirs)
    {
        var allowed = allowedDirs.Select(d => d.TrimEnd('\\') + "\\").ToList();
        var reasons = new List<string>();

        foreach (var pattern in NetworkPatterns)
            if (script.Contains(pattern, StringComparison.OrdinalIgnoreCase))
                reasons.Add($"uses network access ('{pattern.Trim()}') -- default scope has no network access");

        foreach (Match m in WindowsPath.Matches(script))
        {
            var path = m.Value.TrimEnd('\\') + "\\";
            if (!allowed.Any(a => path.StartsWith(a, StringComparison.OrdinalIgnoreCase)))
                reasons.Add($"references a path outside the workflow's managed directories: {m.Value}");
        }

        foreach (var pattern in DestructiveOrSystemPatterns)
            if (script.Contains(pattern, StringComparison.OrdinalIgnoreCase))
                reasons.Add($"performs a delete/overwrite/system-level action ('{pattern.Trim()}')");

        return new ScriptScopeCheck(reasons.Count > 0, reasons);
    }
}

public sealed class PowerShellScriptRunner
{
    public async Task<ScriptRunResult> RunAsync(string script, string workingDirectory, CancellationToken ct = default)
    {
        var psi = new ProcessStartInfo("powershell.exe", "-NoProfile -NonInteractive -ExecutionPolicy Bypass -Command -")
        {
            RedirectStandardInput = true,
            RedirectStandardOutput = true,
            RedirectStandardError = true,
            UseShellExecute = false,
            CreateNoWindow = true,
            WorkingDirectory = workingDirectory,
        };

        using var process = Process.Start(psi) ?? throw new InvalidOperationException("Failed to start powershell.exe.");
        await process.StandardInput.WriteAsync(script).ConfigureAwait(false);
        process.StandardInput.Close();

        var stdoutTask = process.StandardOutput.ReadToEndAsync(ct);
        var stderrTask = process.StandardError.ReadToEndAsync(ct);
        await process.WaitForExitAsync(ct).ConfigureAwait(false);

        return new ScriptRunResult(await stdoutTask.ConfigureAwait(false), await stderrTask.ConfigureAwait(false), process.ExitCode);
    }
}
