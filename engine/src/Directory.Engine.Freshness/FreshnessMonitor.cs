using Directory.Engine.Core.Model;
using Directory.Engine.Core.Text;
using Directory.Engine.Freshness.Fetching;

namespace Directory.Engine.Freshness;

/// <summary>
/// Visits each venue's OFFICIAL source pages (only the exact URLs on record; no link following), politely
/// (robots.txt, honest UA, 1 request / host / 10 s, cache), and flags facts that may have changed.
/// Read-only: the only things it writes are its own report, cache and run-marker files.
/// </summary>
public sealed class FreshnessMonitor(FreshnessOptions options, PoliteFetcher fetcher, TimeProvider? time = null)
{
    private readonly TimeProvider _time = time ?? TimeProvider.System;

    public async Task<FreshnessReport> RunAsync(IEnumerable<Venue> venues, CancellationToken ct = default)
    {
        var started = _time.GetUtcNow();
        var flags = new List<FreshnessFlag>();
        var notes = new List<FetchNote>();
        int checkedVenues = 0, skipped = 0, pages = 0, facts = 0, confirmed = 0;
        var exclude = options.ExcludeVenueIds.ToHashSet(StringComparer.OrdinalIgnoreCase);

        foreach (var v in venues)
        {
            ct.ThrowIfCancellationRequested();
            if (checkedVenues >= options.MaxVenues) break;
            var urls = OfficialUrls(v).Take(options.MaxUrlsPerVenue).ToList();
            if (exclude.Contains(v.Id) || urls.Count == 0) { skipped++; continue; }
            checkedVenues++;
            var hosts = urls.Select(u => Bare(new Uri(u).Host)).ToHashSet(StringComparer.OrdinalIgnoreCase);
            var got = new List<(string url, IReadOnlyList<string> lines)>();
            foreach (var url in urls)
            {
                var r = await fetcher.FetchAsync(url, target => Uri.TryCreate(target, UriKind.Absolute, out var t) && t.Scheme is "https" or "http" && hosts.Contains(Bare(t.Host)), ct);
                notes.Add(new FetchNote(v.Id, url, r.Outcome.ToString(), r.Status, r.Detail));
                if (!r.HasBody) continue;
                pages++;
                var (kept, _) = InjectionFilter.Filter(HtmlText.ToLines(r.Body!));
                got.Add((r.FinalUrl, kept));
            }
            if (got.Count == 0)
            {
                flags.Add(new(v.Id, v.Name, "fetch", "Official pages", string.Join(" ", urls), FlagKind.FetchProblem, Confidence.Low,
                    "None of the official pages could be read (robots.txt, error or redirect off-site). Check by hand.",
                    notes.Where(n => n.VenueId == v.Id).Select(n => $"{n.Url}: {n.Outcome} {n.Detail}").Take(3).ToList(), urls[0]));
                continue;
            }
            var o = FactComparer.Compare(v, got);
            flags.AddRange(o.Flags);
            facts += o.Checked; confirmed += o.Confirmed;
        }
        var runId = "fresh-" + started.ToString("yyyyMMdd-HHmmss");
        return new FreshnessReport(runId, started, _time.GetUtcNow(), options.UserAgent, checkedVenues, skipped, pages, fetcher.NetworkRequests, facts, confirmed,
            flags.OrderByDescending(f => f.Confidence).ThenBy(f => f.VenueId).ToList(), notes);
    }

    public static IEnumerable<string> OfficialUrls(Venue v)
    {
        var seen = new HashSet<string>(StringComparer.OrdinalIgnoreCase);
        foreach (var u in v.SourceUrls.Concat(v.OfficialUrl is { } o ? new[] { o } : Array.Empty<string>()))
            if (Uri.TryCreate(u, UriKind.Absolute, out var x) && x.Scheme is "https" or "http" && seen.Add(x.ToString())) yield return x.ToString();
    }

    private static string Bare(string host) => host.StartsWith("www.", StringComparison.OrdinalIgnoreCase) ? host[4..] : host;
}
