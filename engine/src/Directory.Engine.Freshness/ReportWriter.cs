using System.Text;
using System.Text.Json;
using Directory.Engine.Core;

namespace Directory.Engine.Freshness;

/// <summary>Writes the review report (JSON for tools, Markdown for people) and the weekly run marker.</summary>
public static class ReportWriter
{
    public static (string json, string md) Write(FreshnessReport r, string outDir)
    {
        System.IO.Directory.CreateDirectory(outDir);
        var json = Path.Combine(outDir, r.RunId + ".json");
        var md = Path.Combine(outDir, r.RunId + ".md");
        File.WriteAllText(json, JsonSerializer.Serialize(r, Json.Options));
        File.WriteAllText(md, ToMarkdown(r));
        return (json, md);
    }

    public static string ToMarkdown(FreshnessReport r)
    {
        var sb = new StringBuilder();
        sb.AppendLine($"# Venue freshness review — {r.RunId}");
        sb.AppendLine();
        sb.AppendLine($"> {r.Note}");
        sb.AppendLine();
        sb.AppendLine($"- Venues checked: {r.VenuesChecked} (skipped {r.VenuesSkipped})");
        sb.AppendLine($"- Official pages read: {r.PagesFetched}; network requests: {r.NetworkRequests}");
        sb.AppendLine($"- Facts checked: {r.FactsChecked}; still matching: {r.FactsConfirmed}; flags: {r.Flags.Count}");
        sb.AppendLine($"- User-Agent: `{r.UserAgent}`");
        sb.AppendLine();
        sb.AppendLine("| Confidence | Venue | Fact | Listed | Flag | Why | Seen on official page |");
        sb.AppendLine("|---|---|---|---|---|---|---|");
        foreach (var f in r.Flags)
            sb.AppendLine($"| {f.Confidence} | {Esc(f.VenueName)} | {Esc(f.Label)} | {Esc(f.Stored)} | {f.Kind} | {Esc(f.Why)} | {Esc(string.Join(" / ", f.Observed))} {(f.SourceUrl is null ? "" : $"([source]({f.SourceUrl}))")} |");
        return sb.ToString();
    }

    private static string Esc(string s) => s.Replace("|", "\\|").Replace("\n", " ");
}

/// <summary>Enforces "weekly at most": refuses a new run within MinDaysBetweenRuns of the last one unless forced.</summary>
public sealed class RunGuard(string stateDir, TimeProvider? time = null)
{
    private readonly TimeProvider _time = time ?? TimeProvider.System;
    private string Marker => Path.Combine(stateDir, "last-run.txt");

    public bool MayRun(double minDays, out string why)
    {
        if (!File.Exists(Marker)) { why = "no previous run"; return true; }
        if (!DateTimeOffset.TryParse(File.ReadAllText(Marker).Trim(), out var last)) { why = "unreadable marker"; return true; }
        var age = _time.GetUtcNow() - last;
        if (age.TotalDays >= minDays) { why = $"last run {age.TotalDays:0.0} days ago"; return true; }
        why = $"last run only {age.TotalDays:0.0} days ago (minimum {minDays})";
        return false;
    }

    public void Record() { System.IO.Directory.CreateDirectory(stateDir); File.WriteAllText(Marker, _time.GetUtcNow().ToString("O")); }
}
