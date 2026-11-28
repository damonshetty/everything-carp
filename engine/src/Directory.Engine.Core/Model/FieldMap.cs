using System.Text.Json;

namespace Directory.Engine.Core.Model;

/// <summary>How one flat export column becomes a <see cref="VenueFact"/>.</summary>
public sealed record FieldSpec(string Key, string Label, FactCategory Category = FactCategory.General, string? Unit = null);

/// <summary>
/// Maps a directory's flat export (one JSON object per venue, string fields) to the generic <see cref="Venue"/> model.
/// Each directory ships its own map file (config/fieldmaps/carp.json, later golf.json); the engine code stays the same.
/// </summary>
public sealed class FieldMap
{
    public string IdField { get; init; } = "venue_id";
    public string NameField { get; init; } = "post_title";
    public string TypeField { get; init; } = "venue_type";
    public string WebsiteField { get; init; } = "website";
    public string SourceUrlsField { get; init; } = "source_urls";
    public string LastCheckedField { get; init; } = "last_checked";
    public string? FreeTextField { get; init; }
    /// <summary>Only venues whose record says the facts came from an official source are loaded (e.g. source_official = yes).</summary>
    public string? OfficialFlagField { get; init; } = "source_official";
    public List<FieldSpec> Fields { get; init; } = new();

    public static FieldMap Load(string path) =>
        JsonSerializer.Deserialize<FieldMap>(File.ReadAllText(path), Json.Options) ?? throw new InvalidDataException($"Empty field map: {path}");

    public Venue? ToVenue(IReadOnlyDictionary<string, string?> row)
    {
        string Get(string k) => row.TryGetValue(k, out var v) && v is not null ? v.Trim() : "";
        if (OfficialFlagField is { } of && !string.Equals(Get(of), "yes", StringComparison.OrdinalIgnoreCase)) return null;
        var id = Get(IdField);
        if (id.Length == 0) return null;
        var facts = new List<VenueFact>();
        var sources = Get(SourceUrlsField).Split(new[] { ';', ' ', '\n' }, StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries)
            .Where(u => Uri.TryCreate(u, UriKind.Absolute, out var x) && x.Scheme is "https" or "http").Distinct().ToList();
        foreach (var f in Fields)
        {
            var v = Get(f.Key);
            if (v.Length == 0) continue;
            facts.Add(new VenueFact(f.Key, f.Label, v, f.Category, f.Unit));
        }
        var site = Get(WebsiteField);
        return new Venue(id, Get(NameField), Get(TypeField), site.Length > 0 ? site : null, facts, sources,
            Get(LastCheckedField) is { Length: > 0 } lc ? lc : null,
            FreeTextField is { } ft && Get(ft) is { Length: > 0 } t ? t : null);
    }
}
