using System.Security.Cryptography;
using System.Text;
using System.Text.Json;


using Directory.Engine.Core;

namespace Directory.Engine.Freshness.Fetching;

public sealed record CachedResponse(string Url, int Status, DateTimeOffset FetchedAt, string? ETag, string? LastModified, string? ContentType, string Body);

/// <summary>File cache of fetched pages, so re-runs do not hit venue sites again within the TTL.</summary>
public sealed class ResponseCache
{
    private readonly string _dir;
    public ResponseCache(string dir) { _dir = dir; System.IO.Directory.CreateDirectory(dir); }

    private string PathFor(string url) => Path.Combine(_dir, Convert.ToHexString(SHA256.HashData(Encoding.UTF8.GetBytes(url))).ToLowerInvariant()[..32] + ".json");

    public CachedResponse? Get(string url)
    {
        var p = PathFor(url);
        if (!File.Exists(p)) return null;
        try { return JsonSerializer.Deserialize<CachedResponse>(File.ReadAllText(p), Json.Options); }
        catch (JsonException) { return null; }
    }

    public void Put(CachedResponse r)
    {
        var p = PathFor(r.Url);
        var tmp = p + ".tmp";
        File.WriteAllText(tmp, JsonSerializer.Serialize(r, Json.Options));
        File.Move(tmp, p, overwrite: true);
    }
}
