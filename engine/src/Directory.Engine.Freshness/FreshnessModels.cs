namespace Directory.Engine.Freshness;

public enum FlagKind { SuspectedChange, NotFoundOnPage, ClosureNotice, FetchProblem }
public enum Confidence { Low, Medium, High }

/// <summary>One thing a human should look at. It is a SUSPICION, never an automatic change.</summary>
public sealed record FreshnessFlag(
    string VenueId,
    string VenueName,
    string FactKey,
    string Label,
    string Stored,
    FlagKind Kind,
    Confidence Confidence,
    string Why,
    IReadOnlyList<string> Observed,
    string? SourceUrl);

public sealed record FetchNote(string VenueId, string Url, string Outcome, int? Status, string Detail);

public sealed record FreshnessReport(
    string RunId,
    DateTimeOffset StartedAt,
    DateTimeOffset FinishedAt,
    string UserAgent,
    int VenuesChecked,
    int VenuesSkipped,
    int PagesFetched,
    int NetworkRequests,
    int FactsChecked,
    int FactsConfirmed,
    IReadOnlyList<FreshnessFlag> Flags,
    IReadOnlyList<FetchNote> Fetches)
{
    public string Note => "Flags only. Nothing was written to any website or database. A person must check each flag against the venue's official page before any listing changes.";
}

/// <summary>Polite-crawling and run settings. Bind from "Freshness" config or CLI flags.</summary>
public sealed class FreshnessOptions
{
    /// <summary>robots.txt product token (what robots.txt rules match on).</summary>
    public string ProductToken { get; set; } = "EverythingCarpFreshnessBot";
    /// <summary>Honest User-Agent: names the site and a contact page.</summary>
    public string UserAgent { get; set; } = "EverythingCarpFreshnessBot/1.0 (+https://everythingcarp.co.uk/contact/; checks published venue facts against official pages; weekly at most)";
    public int MinSecondsPerHost { get; set; } = 10;
    public int TimeoutSeconds { get; set; } = 20;
    public int MaxVenues { get; set; } = 25;
    public int MaxUrlsPerVenue { get; set; } = 4;
    public double MinDaysBetweenRuns { get; set; } = 6.5;
    public string CacheDir { get; set; } = "freshness-cache";
    public List<string> ExcludeVenueIds { get; set; } = new();
}
