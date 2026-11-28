using System.Text;
using System.Text.RegularExpressions;
using Directory.Engine.Core.Model;

namespace Directory.Engine.Core.Text;

/// <summary>One quotable sentence of a venue page, with where it came from.</summary>
public sealed record EvidenceSentence(string Id, string Text, string? FactKey, FactCategory Category, string? SourceUrl);

/// <summary>The quotable text of one venue page, plus how many lines were withheld as unsafe.</summary>
public sealed partial record VenueDocument(Venue Venue, IReadOnlyList<EvidenceSentence> Sentences, int WithheldLines)
{
    /// <summary>
    /// Builds the evidence a visitor's question may be answered from: one sentence per published fact
    /// ("Day ticket (2 rods): £15.") plus the free-text description split into sentences.
    /// Every line is NFKC-normalised; lines that read like instructions to an AI, contain invisible control
    /// characters or mix look-alike scripts are WITHHELD (they can never be quoted). Links, emails and phone
    /// numbers are stripped from quotable text. Contact facts (URLs) are not evidence.
    /// </summary>
    public static VenueDocument Build(Venue venue, string? htmlDescription = null)
    {
        var raw = new List<(string text, VenueFact? fact)>();
        foreach (var f in venue.Facts)
        {
            if (f.Category == FactCategory.Contact) continue;
            var v = f.DisplayValue.Trim();
            if (v.Equals("yes", StringComparison.OrdinalIgnoreCase)) v = "Yes";
            else if (v.Equals("no", StringComparison.OrdinalIgnoreCase)) v = "No";
            raw.Add(($"{f.Label}: {v.TrimEnd('.')}.", f));
        }
        var free = new List<string>();
        if (!string.IsNullOrWhiteSpace(venue.FreeText))
        {
            // Free text may be HTML from the CMS: only text a visitor can SEE counts (hidden elements are dropped).
            if (LooksLikeHtml().IsMatch(venue.FreeText!)) htmlDescription = venue.FreeText + (htmlDescription ?? "");
            else free.AddRange(SplitSentences(venue.FreeText!));
        }
        if (!string.IsNullOrWhiteSpace(htmlDescription))
            foreach (var line in HtmlText.ToLines(htmlDescription!)) free.AddRange(SplitSentences(line));
        raw.AddRange(free.Select(s => (s, (VenueFact?)null)));

        var list = new List<EvidenceSentence>();
        int withheld = 0, n = 0;
        foreach (var (text, fact) in raw)
        {
            if (!IsQuotable(text)) { withheld++; continue; }
            var clean = Clean(text);
            if (clean.Length < 3) continue;
            n++;
            list.Add(new EvidenceSentence($"S{n}", clean, fact?.Key, fact?.Category ?? FactCategory.General,
                fact?.SourceUrl ?? venue.OfficialUrl));
        }
        return new VenueDocument(venue, list, withheld);
    }

    public static bool IsQuotable(string line) =>
        !InjectionFilter.IsInstructionLike(line) && !InjectionFilter.HasControls(line) && !InjectionFilter.HasMixedScriptWord(line);

    public static string Clean(string s)
    {
        var t = s.Normalize(NormalizationForm.FormKC);
        t = Url().Replace(t, "[link removed]");
        t = Email().Replace(t, "[email removed]");
        t = Phone().Replace(t, "[phone removed]");
        return Spaces().Replace(t, " ").Trim();
    }

    public static IEnumerable<string> SplitSentences(string text) =>
        SentenceBreak().Split(text.Replace("\r", "")).SelectMany(s => s.Split('\n')).Select(s => s.Trim()).Where(s => s.Length > 0);

    [GeneratedRegex(@"\b(https?://|www\.)\S+", RegexOptions.IgnoreCase)] private static partial Regex Url();
    [GeneratedRegex(@"[\w.+-]+@[\w-]+\.[\w.-]+")] private static partial Regex Email();
    [GeneratedRegex(@"(\+44\s?|\b0)(\d[\s-]?){9,10}\b")] private static partial Regex Phone();
    [GeneratedRegex(@"\s+")] private static partial Regex Spaces();
    [GeneratedRegex(@"<\s*/?\s*[a-zA-Z][^>]*>")] private static partial Regex LooksLikeHtml();
    [GeneratedRegex(@"(?<=[.!?])\s+(?=[A-Z£0-9""'(])")] private static partial Regex SentenceBreak();
}
