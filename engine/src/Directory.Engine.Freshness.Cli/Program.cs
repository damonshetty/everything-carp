using Directory.Engine.Core.Data;
using Directory.Engine.Core.Model;
using Directory.Engine.Freshness;
using Directory.Engine.Freshness.Fetching;

// Venue freshness monitor (flags only). Example:
//   dotnet run -- --venues ../../data/carp/venues-sample.json --fieldmap ../../config/fieldmaps/carp.json --out ./freshness-out --max-venues 10
// Options: --only id1,id2  --exclude id  --dry-run (list URLs, no network)  --force (ignore weekly guard)  --min-days 6.5
//          --user-agent "..." --product-token Name --site-contact https://...  --seconds-per-host 10
var a = Args.Parse(args);
var o = new FreshnessOptions();
if (a.Get("max-venues") is { } mv) o.MaxVenues = Math.Clamp(int.Parse(mv), 1, 150); // hard cap per run
if (a.Get("max-urls") is { } mu) o.MaxUrlsPerVenue = int.Parse(mu);
if (a.Get("seconds-per-host") is { } sp) o.MinSecondsPerHost = Math.Max(5, int.Parse(sp)); // never faster than 1 req / 5 s / host
if (a.Get("min-days") is { } md) o.MinDaysBetweenRuns = double.Parse(md, System.Globalization.CultureInfo.InvariantCulture);
if (a.Get("product-token") is { } pt) o.ProductToken = pt;
if (a.Get("user-agent") is { } ua) o.UserAgent = ua;
if (a.Get("exclude") is { } ex) o.ExcludeVenueIds.AddRange(ex.Split(',', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries));
var outDir = a.Get("out") ?? "freshness-out";
o.CacheDir = Path.Combine(outDir, "cache");

var venuesPath = a.Get("venues") ?? throw new ArgumentException("--venues <file> is required");
var map = a.Get("fieldmap") is { } fm ? FieldMap.Load(fm) : null;
var store = InMemoryVenueStore.LoadFile(venuesPath, map);
IEnumerable<Venue> venues = store.All;
if (a.Get("only") is { } only)
{
    var ids = only.Split(',', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries).ToHashSet(StringComparer.OrdinalIgnoreCase);
    venues = venues.Where(v => ids.Contains(v.Id));
}

if (a.Has("dry-run"))
{
    foreach (var v in venues.Take(o.MaxVenues))
        Console.WriteLine($"{v.Id}: {string.Join(" ", FreshnessMonitor.OfficialUrls(v).Take(o.MaxUrlsPerVenue))}");
    Console.WriteLine($"Dry run: no network requests. UA would be: {o.UserAgent}");
    return 0;
}

var guard = new RunGuard(outDir);
if (!a.Has("force") && !guard.MayRun(o.MinDaysBetweenRuns, out var why))
{
    Console.Error.WriteLine($"Refusing to run: {why}. Weekly at most. Use --force only for a one-off manual check.");
    return 2;
}

var fetcher = new PoliteFetcher(new FetchOptions
{
    ProductToken = o.ProductToken, UserAgent = o.UserAgent, MinSecondsPerHost = o.MinSecondsPerHost,
    TimeoutSeconds = o.TimeoutSeconds, CacheDir = o.CacheDir,
});
var report = await new FreshnessMonitor(o, fetcher).RunAsync(venues);
var (json, mdPath) = ReportWriter.Write(report, outDir);
guard.Record();
Console.WriteLine($"Checked {report.VenuesChecked} venues, {report.PagesFetched} pages, {report.Flags.Count} flags.");
Console.WriteLine($"Report: {json}\nReview: {mdPath}");
return 0;

sealed class Args
{
    private readonly Dictionary<string, string?> _d = new(StringComparer.OrdinalIgnoreCase);
    public static Args Parse(string[] argv)
    {
        var a = new Args();
        for (int i = 0; i < argv.Length; i++)
        {
            if (!argv[i].StartsWith("--")) continue;
            var k = argv[i][2..];
            string? v = i + 1 < argv.Length && !argv[i + 1].StartsWith("--") ? argv[++i] : null;
            a._d[k] = v;
        }
        return a;
    }
    public string? Get(string k) => _d.TryGetValue(k, out var v) ? v : null;
    public bool Has(string k) => _d.ContainsKey(k);
}
