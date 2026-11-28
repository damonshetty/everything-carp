using TurnerSoftware.RobotsExclusionTools;

namespace Directory.Engine.Freshness.Fetching;

public enum RobotsVerdict { Allowed, Disallowed, Unreachable }

public sealed record RobotsDecision(RobotsVerdict Verdict, string Reason, TimeSpan? CrawlDelay = null)
{
    public bool IsAllowed => Verdict == RobotsVerdict.Allowed;
}

/// <summary>
/// robots.txt handling following RFC 9309:
///  - 2xx: parse and obey (Allow/Disallow, wildcards, longest match) via TurnerSoftware.RobotsExclusionTools.
///  - 4xx (e.g. 404): no robots file, so access is allowed.
///  - 5xx, timeout or network error: treat as complete disallow (we do not fetch).
/// Crawl-delay is honoured when it is longer than our own 10-second floor.
/// </summary>
public sealed class RobotsPolicy
{
    public string ProductToken { get; }
    private readonly RobotsFileParser _parser = new();

    public RobotsPolicy(string productToken) => ProductToken = productToken;

    public RobotsDecision Evaluate(Uri pageUri, int? robotsStatus, string? robotsBody)
    {
        if (robotsStatus is null) return new(RobotsVerdict.Unreachable, "robots.txt unreachable - treated as disallow (RFC 9309 2.3.1.4)");
        var s = robotsStatus.Value;
        if (s >= 500) return new(RobotsVerdict.Unreachable, $"robots.txt HTTP {s} - treated as disallow (RFC 9309 2.3.1.4)");
        if (s >= 400) return new(RobotsVerdict.Allowed, $"robots.txt HTTP {s} - no rules, allowed (RFC 9309 2.3.1.3)");
        if (s < 200 || s >= 300) return new(RobotsVerdict.Unreachable, $"robots.txt HTTP {s} - unexpected, treated as disallow");

        var robotsUri = new Uri(pageUri, "/robots.txt");
        var file = _parser.FromString(robotsBody ?? "", robotsUri);
        TimeSpan? delay = null;
        if (file.TryGetEntryForUserAgent(ProductToken, out var entry) && entry.CrawlDelay is int cd && cd > 0)
            delay = TimeSpan.FromSeconds(cd);
        return file.IsAllowedAccess(pageUri, ProductToken)
            ? new(RobotsVerdict.Allowed, "allowed by robots.txt", delay)
            : new(RobotsVerdict.Disallowed, "disallowed by robots.txt", delay);
    }
}
