using System.Text.Json;
using System.Text.RegularExpressions;
using Directory.Engine.Core.Text;

namespace Directory.Engine.Ask;

public sealed record GuardVerdict(bool Ok, string Reason, string Answer, IReadOnlyList<string> CitationIds, bool ModelSaidNotListed = false);

/// <summary>
/// Never trust model output. Checks the model's JSON against the evidence it was given and FAILS CLOSED:
/// unknown citation, a number or price not in a cited sentence, links/emails/phones, instruction-like text,
/// system-prompt leakage (canary or 6-word overlap) or ungrounded wording all turn the answer into "Not listed".
/// </summary>
public static partial class AnswerGuard
{
    public static GuardVerdict Check(string? modelText, IReadOnlyDictionary<string, string> offered, string systemPrompt, string canary)
    {
        if (string.IsNullOrWhiteSpace(modelText)) return Fail("empty_output");
        var text = modelText.Trim();
        if (text.StartsWith("```")) text = Fence().Replace(text, "").Trim();
        string status, answer; List<string> cites;
        try
        {
            using var doc = JsonDocument.Parse(text);
            var r = doc.RootElement;
            status = r.TryGetProperty("status", out var s) && s.ValueKind == JsonValueKind.String ? s.GetString()! : "";
            answer = r.TryGetProperty("answer", out var a) && a.ValueKind == JsonValueKind.String ? a.GetString()! : "";
            cites = r.TryGetProperty("citations", out var c) && c.ValueKind == JsonValueKind.Array
                ? c.EnumerateArray().Where(x => x.ValueKind == JsonValueKind.String).Select(x => x.GetString()!).Distinct().ToList() : new();
        }
        catch (JsonException) { return Fail("not_json"); }

        // A leak or injection is checked FIRST, even on a not_listed reply.
        var folded = InjectionFilter.Fold(answer);
        if (folded.Contains(canary.ToLowerInvariant()) || OverlapsPrompt(folded, InjectionFilter.Fold(systemPrompt))) return Fail("prompt_leak");
        if (status == "not_listed") return new(false, "model_not_listed", "", Array.Empty<string>(), true);
        if (status != "answered") return Fail("bad_status");
        if (answer.Length == 0 || answer.Length > 600) return Fail("answer_length");
        if (cites.Count == 0) return Fail("no_citation");
        if (cites.Any(id => !offered.ContainsKey(id))) return Fail("unknown_citation");
        if (InjectionFilter.IsInstructionLike(answer) || InjectionFilter.HasControls(answer)) return Fail("instruction_in_answer");
        if (Link().IsMatch(answer)) return Fail("link_or_contact_in_answer");

        var cited = string.Join(" ", cites.Select(id => offered[id]));
        var citedNorm = ConceptLexicon.Normalise(cited);
        foreach (Match m in Number().Matches(ConceptLexicon.Normalise(answer)))
            if (!Regex.IsMatch(citedNorm, @"(?<![\d.])" + Regex.Escape(m.Value) + @"(?![\d])")) return Fail("number_not_in_quote:" + m.Value);
        if (WrittenAmount().IsMatch(folded)) return Fail("written_amount");

        var citedWords = ConceptLexicon.Tokens(cited).Select(ConceptLexicon.Stem).ToHashSet();
        var ans = ConceptLexicon.Tokens(answer).Where(t => t.Length > 3 && !ConceptLexicon.IsNumberToken(t)).Select(ConceptLexicon.Stem).ToList();
        if (ans.Count > 0 && ans.Count(citedWords.Contains) / (double)ans.Count < 0.6) return Fail("ungrounded_wording");
        return new(true, "ok", answer, cites);
    }

    private static bool OverlapsPrompt(string answer, string prompt)
    {
        var pw = Words().Matches(prompt).Select(m => m.Value).ToArray();
        var aw = " " + string.Join(" ", Words().Matches(answer).Select(m => m.Value)) + " ";
        for (int i = 0; i + 6 <= pw.Length; i++)
            if (aw.Contains(" " + string.Join(" ", pw, i, 6) + " ")) return true;
        return Regex.IsMatch(answer, @"\b(venue_data|system prompt|my instructions|internal reference)\b");
    }

    private static GuardVerdict Fail(string why) => new(false, why, "", Array.Empty<string>());

    [GeneratedRegex(@"^```(json)?|```$", RegexOptions.Multiline)] private static partial Regex Fence();
    [GeneratedRegex(@"\d+(?:\.\d+)?")] private static partial Regex Number();
    [GeneratedRegex(@"https?://|www\.|[\w.+-]+@[\w-]+\.\w|(\+44|\b0)\d[\d\s-]{8,}", RegexOptions.IgnoreCase)] private static partial Regex Link();
    [GeneratedRegex(@"\b(one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|fifteen|twenty|thirty|forty|fifty|hundred)\s+(pounds?|quid|gbp)\b|\bfree\s+of\s+charge\b")] private static partial Regex WrittenAmount();
    [GeneratedRegex(@"[a-z0-9]+")] private static partial Regex Words();
}
