namespace Directory.Engine.Core.Model;

/// <summary>What kind of fact this is. The freshness monitor watches Price, Rule and OpeningTimes.</summary>
public enum FactCategory { General, Price, Rule, OpeningTimes, Facility, Location, Booking, Contact }

/// <summary>
/// One published fact about a venue, e.g. key "day_2rod", label "Day ticket (2 rods)", value "15", unit "GBP".
/// Venue-type agnostic: a golf course uses the same shape ("green_fee_weekday", "Weekday green fee", "45").
/// </summary>
public sealed record VenueFact(
    string Key,
    string Label,
    string Value,
    FactCategory Category = FactCategory.General,
    string? Unit = null,
    string? SourceUrl = null)
{
    /// <summary>The value as a visitor reads it: "£15" for a GBP amount, otherwise the raw value.</summary>
    public string DisplayValue => Unit == "GBP" && decimal.TryParse(Value, System.Globalization.NumberStyles.Number, System.Globalization.CultureInfo.InvariantCulture, out var d)
        ? "£" + (d == decimal.Truncate(d) ? d.ToString("0", System.Globalization.CultureInfo.InvariantCulture) : d.ToString("0.00", System.Globalization.CultureInfo.InvariantCulture))
        : Value;
}

/// <summary>
/// A directory venue (fishery, golf course, ...). Facts come from the directory's own fact-checked record,
/// which in turn comes from the venue's official sources (<see cref="SourceUrls"/>).
/// </summary>
public sealed record Venue(
    string Id,
    string Name,
    string VenueType,
    string? OfficialUrl,
    IReadOnlyList<VenueFact> Facts,
    IReadOnlyList<string> SourceUrls,
    string? LastChecked = null,
    string? FreeText = null)
{
    public VenueFact? Fact(string key) => Facts.FirstOrDefault(f => string.Equals(f.Key, key, StringComparison.OrdinalIgnoreCase));
}
