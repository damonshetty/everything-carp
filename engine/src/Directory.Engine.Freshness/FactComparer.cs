using System.Globalization;
using System.Text.RegularExpressions;
using Directory.Engine.Core.Model;

namespace Directory.Engine.Freshness;

/// <summary>
/// Compares a venue's stored facts with the visible, injection-filtered text of its official pages.
/// Conservative: it only raises flags with the page lines that caused them; it never decides a new value.
/// </summary>
public static partial class FactComparer
{
    public sealed record Outcome(List<FreshnessFlag> Flags, int Checked, int Confirmed);

    public static Outcome Compare(Venue v, IReadOnlyList<(string url, IReadOnlyList<string> lines)> pages)
    {
        var flags = new List<FreshnessFlag>();
        int checkedN = 0, confirmed = 0;
        var all = pages.SelectMany(p => p.lines.Select(l => (p.url, line: l))).ToList();
        string? firstUrl = pages.FirstOrDefault().url;
        FreshnessFlag F(VenueFact f, FlagKind k, Confidence c, string why, IEnumerable<(string url, string line)> obs) =>
            new(v.Id, v.Name, f.Key, f.Label, f.DisplayValue, k, c, why, obs.Select(o => Trim(o.line)).Distinct().Take(3).ToList(), obs.Select(o => o.url).FirstOrDefault() ?? firstUrl);

        var pageAmounts = all.SelectMany(x => Amounts(x.line).Select(a => (a, x))).ToList();
        var pageTimes = all.SelectMany(x => Times(x.line).Select(t => (t, x))).ToList();

        foreach (var f in v.Facts)
        {
            if (f.Category == FactCategory.Price && f.Unit == "GBP" && decimal.TryParse(f.Value, NumberStyles.Number, CultureInfo.InvariantCulture, out var amount))
            {
                checkedN++;
                if (pageAmounts.Any(p => p.a == amount)) { confirmed++; continue; }
                var keys = LabelKeywords(f.Label);
                var near = pageAmounts.Where(p => keys.Any(k => p.x.line.Contains(k, StringComparison.OrdinalIgnoreCase))).Select(p => p.x).ToList();
                if (near.Count > 0)
                    flags.Add(F(f, FlagKind.SuspectedChange, Confidence.Medium, $"Stored {f.DisplayValue} not found; the official page shows other amounts near '{string.Join("/", keys)}'.", near));
                else if (pageAmounts.Count == 0)
                    flags.Add(F(f, FlagKind.NotFoundOnPage, Confidence.Low, "No prices visible on the fetched official pages (may be in a PDF, image or booking system).", Array.Empty<(string, string)>()));
                else
                    flags.Add(F(f, FlagKind.NotFoundOnPage, Confidence.Low, $"Stored {f.DisplayValue} not found on the fetched official pages.", Array.Empty<(string, string)>()));
            }
            else if (f.Category == FactCategory.OpeningTimes)
            {
                var stored = Times(f.Value).Distinct().ToList();
                if (stored.Count == 0) continue;
                checkedN++;
                var found = pageTimes.Select(p => p.t).ToHashSet();
                var missing = stored.Where(t => !found.Contains(t)).ToList();
                if (missing.Count == 0) { confirmed++; continue; }
                if (pageTimes.Count == 0)
                    flags.Add(F(f, FlagKind.NotFoundOnPage, Confidence.Low, "No times visible on the fetched official pages.", Array.Empty<(string, string)>()));
                else if (missing.Count * 2 >= stored.Count)
                    flags.Add(F(f, FlagKind.SuspectedChange, Confidence.Medium, $"Stored times {string.Join(", ", missing)} not seen; the official page shows other times.", pageTimes.Select(p => p.x)));
                else confirmed++;
            }
            else if (f.Key.Contains("night_fishing") && f.Category == FactCategory.Rule && IsYesNo(f.Value, out var yes))
            {
                checkedN++;
                var contra = all.Where(x => yes ? NoNight().IsMatch(x.line) : YesNight().IsMatch(x.line)).ToList();
                if (contra.Count > 0) flags.Add(F(f, FlagKind.SuspectedChange, yes ? Confidence.High : Confidence.Medium, yes ? "Listing says night fishing is allowed; the official page suggests it is not." : "Listing says no night fishing; the official page mentions night fishing.", contra));
                else confirmed++;
            }
            else if (f.Key == "dogs" && IsYesNo(f.Value, out var dogsYes))
            {
                checkedN++;
                var contra = all.Where(x => dogsYes ? NoDogs().IsMatch(x.line) : DogsWelcome().IsMatch(x.line)).ToList();
                if (contra.Count > 0) flags.Add(F(f, FlagKind.SuspectedChange, Confidence.Medium, "The official page seems to contradict the dogs policy.", contra));
                else confirmed++;
            }
            else if (f.Category == FactCategory.Rule && f.Key.EndsWith("_rules"))
            {
                var keywords = RuleKeywords().Matches(f.Value.ToLowerInvariant()).Select(m => m.Value.EndsWith("s") && !m.Value.EndsWith("ss") ? m.Value[..^1] : m.Value).Distinct().ToList();
                // Only judge rules when a rules page was actually read; a prices page not mentioning "barbless" proves nothing.
                var rulesRead = pages.Any(p => p.url.Contains("rule", StringComparison.OrdinalIgnoreCase)) || all.Any(x => x.line.Contains("rules", StringComparison.OrdinalIgnoreCase));
                if (keywords.Count == 0 || all.Count == 0 || !rulesRead) continue;
                checkedN++;
                var text = string.Join("\n", all.Select(x => x.line)).ToLowerInvariant();
                var missing = keywords.Where(k => !text.Contains(k)).ToList();
                if (missing.Count == 0) { confirmed++; continue; }
                flags.Add(F(f, FlagKind.SuspectedChange, Confidence.Low, $"Rule words not seen on the official pages: {string.Join(", ", missing)}.", Array.Empty<(string, string)>()));
            }
        }

        var closure = all.Where(x => Closure().IsMatch(x.line)).ToList();
        if (closure.Count > 0)
            flags.Add(new(v.Id, v.Name, "closure", "Closure notice", "(open)", FlagKind.ClosureNotice, Confidence.High,
                "The official page mentions a closure.", closure.Select(c => Trim(c.line)).Distinct().Take(3).ToList(), closure[0].url));
        return new(flags, checkedN, confirmed);
    }

    public static IEnumerable<decimal> Amounts(string line)
    {
        foreach (Match m in Money().Matches(line.Normalize(System.Text.NormalizationForm.FormKC)))
            if (decimal.TryParse(m.Groups["a"].Success ? m.Groups["a"].Value : m.Groups["b"].Value, NumberStyles.Number, CultureInfo.InvariantCulture, out var d)) yield return d;
    }

    /// <summary>Times as HH:mm, from "07:00", "7.30am", "9pm", "7am".</summary>
    public static IEnumerable<string> Times(string text)
    {
        foreach (Match m in Time().Matches(text.ToLowerInvariant()))
        {
            int h = int.Parse(m.Groups["h"].Value), min = m.Groups["m"].Success ? int.Parse(m.Groups["m"].Value) : 0;
            var ap = m.Groups["ap"].Value;
            if (!m.Groups["m"].Success && ap.Length == 0) continue; // a bare number is not a time
            if (ap == "pm" && h < 12) h += 12;
            if (ap == "am" && h == 12) h = 0;
            if (h > 23 || min > 59) continue;
            yield return $"{h:00}:{min:00}";
        }
    }

    private static List<string> LabelKeywords(string label)
    {
        var l = label.ToLowerInvariant();
        var k = new List<string>();
        foreach (var w in new[] { "day", "night", "24", "48", "half", "concession", "junior", "membership", "joining", "guest", "evening", "season" })
            if (l.Contains(w)) k.Add(w);
        if (l.Contains("adult")) k.Add("adult");
        return k.Count > 0 ? k : new List<string> { "ticket" };
    }

    private static bool IsYesNo(string v, out bool yes) { yes = v.Trim().Equals("yes", StringComparison.OrdinalIgnoreCase); return yes || v.Trim().Equals("no", StringComparison.OrdinalIgnoreCase); }
    private static string Trim(string s) => s.Length <= 200 ? s : s[..197] + "...";

    [GeneratedRegex(@"£\s?(?<a>\d{1,4}(?:\.\d{2})?)|(?<b>\d{1,4}(?:\.\d{2})?)\s?(?:gbp|pounds)\b", RegexOptions.IgnoreCase)] private static partial Regex Money();
    [GeneratedRegex(@"\b(?<h>\d{1,2})(?:[:.](?<m>\d{2}))?\s?(?<ap>am|pm)?\b")] private static partial Regex Time();
    [GeneratedRegex(@"\bno\s+night\s+fishing\b|\bnight\s+fishing\s+(is\s+)?(not|no\s+longer)\s+(allowed|permitted|available)\b|\bday\s+(tickets?\s+)?only\b", RegexOptions.IgnoreCase)] private static partial Regex NoNight();
    [GeneratedRegex(@"\bnight\s+fishing\s+(is\s+)?(now\s+)?(allowed|permitted|available)\b|\bovernight\s+(sessions?|tickets?)\b", RegexOptions.IgnoreCase)] private static partial Regex YesNight();
    [GeneratedRegex(@"\bno\s+dogs\b|\bdogs\s+(are\s+)?not\s+(allowed|permitted)\b", RegexOptions.IgnoreCase)] private static partial Regex NoDogs();
    [GeneratedRegex(@"\bdogs\s+(are\s+)?(welcome|allowed|permitted)\b", RegexOptions.IgnoreCase)] private static partial Regex DogsWelcome();
    [GeneratedRegex(@"\b(temporarily\s+closed|closed\s+until|closed\s+for\s+(the\s+)?(season|works|maintenance|spawning|winter)|fishery\s+(is\s+)?(now\s+)?closed|lakes?\s+(is\s+|are\s+)?closed|permanently\s+closed)\b", RegexOptions.IgnoreCase)] private static partial Regex Closure();
    [GeneratedRegex(@"\b(barbless|barbed|braid|keepnets?|boilies|nuts|particles|pellets|groundbait|bait\s?boats?|leadcore|unhooking\s+mat|cradle|licence|catapults?|spods?|zig)\b")] private static partial Regex RuleKeywords();
}
