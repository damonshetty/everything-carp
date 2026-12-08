using System.Net;
using System.Net.Http.Headers;
using System.Text;

namespace Directory.Engine.Freshness.Fetching;

public sealed class FetchOptions
{
    public string ProductToken { get; set; } = "EverythingCarpChangeChecker";
    public string UserAgent { get; set; } = "EverythingCarpChangeChecker/0.1 (+https://everythingcarp.co.uk/how-we-check/; local prototype; polite: robots.txt, 1 req/10s/host)";
    public int MinSecondsPerHost { get; set; } = 10;
    public int TimeoutSeconds { get; set; } = 20;
    public int CacheTtlHours { get; set; } = 24;
    public int MaxBytes { get; set; } = 2_000_000;
    public int MaxRedirects { get; set; } = 3;
    public int MaxCrawlDelaySeconds { get; set; } = 60;
    public string CacheDir { get; set; } = "data/runtime/cache";
}

public enum FetchOutcome { Ok, FromCache, NotModified, RobotsDisallowed, RobotsUnreachable, HttpError, Timeout, NetworkError, NotHtml, TooLarge, OffsiteRedirect, CrawlDelayTooLong }

public sealed record FetchResult(string Url, string FinalUrl, FetchOutcome Outcome, int? Status, DateTimeOffset FetchedAt, string? Body, string Detail)
{
    public bool HasBody => Body is not null && Outcome is FetchOutcome.Ok or FetchOutcome.FromCache or FetchOutcome.NotModified;
}

/// <summary>
/// Fetches only the exact official URLs it is given. No link following, no crawling.
/// robots.txt first, 1 request per host per 10 s, timeouts, size cap, file cache with conditional GET,
/// and redirects followed only within the venue's own official host.
/// </summary>
public sealed class PoliteFetcher
{
    private readonly HttpClient _http;
    private readonly FetchOptions _o;
    private readonly HostRateLimiter _limiter;
    private readonly ResponseCache _cache;
    private readonly RobotsPolicy _robots;
    private readonly TimeProvider _time;
    private readonly Dictionary<string, RobotsDecisionSource> _robotsByOrigin = new();
    public int NetworkRequests { get; private set; }

    private sealed record RobotsDecisionSource(int? Status, string? Body);

    public PoliteFetcher(FetchOptions o, HttpMessageHandler? handler = null, HostRateLimiter? limiter = null, TimeProvider? time = null)
    {
        _o = o;
        _time = time ?? TimeProvider.System;
        _http = new HttpClient(handler ?? new SocketsHttpHandler
        {
            AllowAutoRedirect = false,
            AutomaticDecompression = DecompressionMethods.All,
            PooledConnectionLifetime = TimeSpan.FromMinutes(5),
        }) { Timeout = TimeSpan.FromSeconds(o.TimeoutSeconds) };
        _http.DefaultRequestHeaders.UserAgent.ParseAdd(o.UserAgent);
        _http.DefaultRequestHeaders.Accept.ParseAdd("text/html,application/xhtml+xml,text/plain;q=0.9,*/*;q=0.1");
        _http.DefaultRequestHeaders.AcceptLanguage.ParseAdd("en-GB,en;q=0.8");
        _limiter = limiter ?? new HostRateLimiter(TimeSpan.FromSeconds(o.MinSecondsPerHost), _time);
        _cache = new ResponseCache(o.CacheDir);
        _robots = new RobotsPolicy(o.ProductToken);
    }

    /// <param name="isAllowedTarget">Called for every redirect target; only the venue's official host should pass.</param>
    public async Task<FetchResult> FetchAsync(string url, Func<string, bool> isAllowedTarget, CancellationToken ct = default)
    {
        var cached = _cache.Get(url);
        var now = _time.GetUtcNow();
        if (cached is not null && now - cached.FetchedAt < TimeSpan.FromHours(_o.CacheTtlHours))
            return new(url, cached.Url, FetchOutcome.FromCache, cached.Status, cached.FetchedAt, cached.Body, "served from local cache (within TTL)");

        var current = new Uri(url);
        for (int hop = 0; hop <= _o.MaxRedirects; hop++)
        {
            var robots = await RobotsForAsync(current, ct);
            if (!robots.IsAllowed)
                return new(url, current.ToString(), robots.Verdict == RobotsVerdict.Disallowed ? FetchOutcome.RobotsDisallowed : FetchOutcome.RobotsUnreachable, null, now, null, robots.Reason);
            if (robots.CrawlDelay is { } cd && cd.TotalSeconds > _o.MaxCrawlDelaySeconds)
                return new(url, current.ToString(), FetchOutcome.CrawlDelayTooLong, null, now, null, $"Crawl-delay {cd.TotalSeconds}s - skipped");

            await _limiter.WaitTurnAsync(current.Host, robots.CrawlDelay, ct);
            using var req = new HttpRequestMessage(HttpMethod.Get, current);
            if (cached is not null && hop == 0)
            {
                if (cached.ETag is not null) req.Headers.TryAddWithoutValidation("If-None-Match", cached.ETag);
                if (cached.LastModified is not null) req.Headers.TryAddWithoutValidation("If-Modified-Since", cached.LastModified);
            }
            HttpResponseMessage resp;
            try { NetworkRequests++; resp = await _http.SendAsync(req, HttpCompletionOption.ResponseHeadersRead, ct); }
            catch (TaskCanceledException) when (!ct.IsCancellationRequested) { return new(url, current.ToString(), FetchOutcome.Timeout, null, _time.GetUtcNow(), null, $"timeout after {_o.TimeoutSeconds}s"); }
            catch (HttpRequestException e) { return new(url, current.ToString(), FetchOutcome.NetworkError, null, _time.GetUtcNow(), null, e.Message); }

            using (resp)
            {
                var status = (int)resp.StatusCode;
                var fetchedAt = _time.GetUtcNow();
                if (status == 304 && cached is not null)
                {
                    _cache.Put(cached with { FetchedAt = fetchedAt });
                    return new(url, cached.Url, FetchOutcome.NotModified, 304, fetchedAt, cached.Body, "304 Not Modified - cached body reused");
                }
                if (status is >= 300 and < 400 && resp.Headers.Location is { } loc)
                {
                    var next = loc.IsAbsoluteUri ? loc : new Uri(current, loc);
                    if (!isAllowedTarget(next.ToString()))
                        return new(url, next.ToString(), FetchOutcome.OffsiteRedirect, status, fetchedAt, null, $"redirect to non-official host {next.Host} - not followed");
                    current = next;
                    continue;
                }
                if (status < 200 || status >= 300)
                    return new(url, current.ToString(), FetchOutcome.HttpError, status, fetchedAt, null, $"HTTP {status}");
                var ctype = resp.Content.Headers.ContentType?.MediaType ?? "";
                if (ctype.Length > 0 && !ctype.Contains("html") && !ctype.StartsWith("text/"))
                    return new(url, current.ToString(), FetchOutcome.NotHtml, status, fetchedAt, null, $"content-type {ctype} skipped");
                if (resp.Content.Headers.ContentLength > _o.MaxBytes)
                    return new(url, current.ToString(), FetchOutcome.TooLarge, status, fetchedAt, null, "too large");
                var body = await ReadCappedAsync(resp, ct);
                if (body is null) return new(url, current.ToString(), FetchOutcome.TooLarge, status, fetchedAt, null, "too large");
                _cache.Put(new CachedResponse(url, status, fetchedAt, resp.Headers.ETag?.ToString(), resp.Content.Headers.LastModified?.ToString("R"), ctype, body));
                return new(url, current.ToString(), FetchOutcome.Ok, status, fetchedAt, body, hop > 0 ? $"followed {hop} same-site redirect(s)" : "ok");
            }
        }
        return new(url, current.ToString(), FetchOutcome.HttpError, null, _time.GetUtcNow(), null, "too many redirects");
    }

    private async Task<RobotsDecision> RobotsForAsync(Uri page, CancellationToken ct)
    {
        var origin = page.GetLeftPart(UriPartial.Authority);
        if (!_robotsByOrigin.TryGetValue(origin, out var src))
        {
            var robotsUrl = origin + "/robots.txt";
            var c = _cache.Get(robotsUrl);
            if (c is not null && _time.GetUtcNow() - c.FetchedAt < TimeSpan.FromHours(_o.CacheTtlHours))
                src = new(c.Status, c.Body);
            else
            {
                src = await FetchRobotsAsync(new Uri(robotsUrl), ct);
                if (src.Status is not null) _cache.Put(new CachedResponse(robotsUrl, src.Status.Value, _time.GetUtcNow(), null, null, "text/plain", src.Body ?? ""));
            }
            _robotsByOrigin[origin] = src;
        }
        return _robots.Evaluate(page, src.Status, src.Body);
    }

    private async Task<RobotsDecisionSource> FetchRobotsAsync(Uri robotsUri, CancellationToken ct)
    {
        // RFC 9309: follow up to 5 redirects for robots.txt.
        var current = robotsUri;
        for (int i = 0; i <= 5; i++)
        {
            await _limiter.WaitTurnAsync(current.Host, null, ct);
            try
            {
                NetworkRequests++;
                using var resp = await _http.GetAsync(current, HttpCompletionOption.ResponseHeadersRead, ct);
                var s = (int)resp.StatusCode;
                if (s is >= 300 and < 400 && resp.Headers.Location is { } loc) { current = loc.IsAbsoluteUri ? loc : new Uri(current, loc); continue; }
                if (s is >= 200 and < 300) return new(s, await ReadCappedAsync(resp, ct, 500_000) ?? "");
                return new(s, null);
            }
            catch (TaskCanceledException) when (!ct.IsCancellationRequested) { return new(null, null); }
            catch (HttpRequestException) { return new(null, null); }
        }
        return new(null, null);
    }

    private async Task<string?> ReadCappedAsync(HttpResponseMessage resp, CancellationToken ct, int? cap = null)
    {
        var max = cap ?? _o.MaxBytes;
        await using var s = await resp.Content.ReadAsStreamAsync(ct);
        using var ms = new MemoryStream();
        var buf = new byte[81920];
        int n;
        while ((n = await s.ReadAsync(buf, ct)) > 0)
        {
            ms.Write(buf, 0, n);
            if (ms.Length > max) return null;
        }
        var charset = resp.Content.Headers.ContentType?.CharSet?.Trim('"');
        Encoding enc;
        try { enc = charset is { Length: > 0 } ? Encoding.GetEncoding(charset) : Encoding.UTF8; } catch { enc = Encoding.UTF8; }
        return enc.GetString(ms.ToArray());
    }
}
