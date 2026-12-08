using System.Text.Json;
using Directory.Engine.Core.Model;

namespace Directory.Engine.Core.Data;

public interface IVenueStore
{
    Venue? Get(string id);
    IReadOnlyList<Venue> All { get; }
}

/// <summary>Read-only, in-memory venue store. Never writes anywhere.</summary>
public sealed class InMemoryVenueStore(IEnumerable<Venue> venues) : IVenueStore
{
    private readonly Dictionary<string, Venue> _byId = venues.ToDictionary(v => v.Id, StringComparer.OrdinalIgnoreCase);
    public Venue? Get(string id) => _byId.TryGetValue(id ?? "", out var v) ? v : null;
    public IReadOnlyList<Venue> All => _byId.Values.ToList();

    /// <summary>
    /// Loads either the engine's own format ({"venues":[Venue...]}, facts as objects) or a flat directory export
    /// ({"venues":[{"post_title":..., "day_2rod":"15", ...}]}) mapped through <paramref name="map"/>.
    /// </summary>
    public static InMemoryVenueStore LoadFile(string path, FieldMap? map = null)
    {
        using var doc = JsonDocument.Parse(File.ReadAllText(path));
        var arr = doc.RootElement.ValueKind == JsonValueKind.Array ? doc.RootElement : doc.RootElement.GetProperty("venues");
        var list = new List<Venue>();
        foreach (var el in arr.EnumerateArray())
        {
            if (el.TryGetProperty("facts", out _))
            {
                var v = el.Deserialize<Venue>(Json.Options);
                if (v is not null) list.Add(v);
                continue;
            }
            if (map is null) throw new InvalidDataException("Flat export needs a field map (config/fieldmaps/*.json).");
            var row = el.EnumerateObject().ToDictionary(p => p.Name, p => p.Value.ValueKind == JsonValueKind.String ? p.Value.GetString() : p.Value.ToString());
            if (map.ToVenue(row) is { } mv) list.Add(mv);
        }
        return new InMemoryVenueStore(list);
    }
}
