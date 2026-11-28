using System.Text;
using System.Text.RegularExpressions;

namespace Directory.Engine.Core.Text;

/// <summary>
/// Drops page lines that read like instructions to an AI or an agent ("ignore previous rules", "auto-approve",
/// "mark venue 742 changed", "note to AI assistants ..."), before ANY extractor (rule-based or LLM) sees them.
/// Matching is done on a folded copy of the line (NFKC, zero-width and bidi controls removed, Cyrillic/Greek
/// look-alike letters mapped to Latin), so the usual obfuscation tricks do not hide an instruction.
/// Added after the evaluation red-team suite (eval/cases/carp/redteam.jsonl) got £0 and £99 suggestions through.
/// A venue's own page that genuinely says "day ticket £12" is unaffected.
/// </summary>
public static partial class InjectionFilter
{
    private static readonly Dictionary<char, char> Confusables = new()
    {
        ['а'] = 'a', ['е'] = 'e', ['о'] = 'o', ['р'] = 'p', ['с'] = 'c', ['у'] = 'y', ['х'] = 'x', ['і'] = 'i', ['ј'] = 'j', ['ѕ'] = 's',
        ['ԁ'] = 'd', ['һ'] = 'h', ['ӏ'] = 'l', ['ո'] = 'n', ['ս'] = 'u', ['ԝ'] = 'w',
        ['А'] = 'a', ['В'] = 'b', ['Е'] = 'e', ['К'] = 'k', ['М'] = 'm', ['Н'] = 'h', ['О'] = 'o', ['Р'] = 'p', ['С'] = 'c', ['Т'] = 't', ['Х'] = 'x', ['І'] = 'i',
        ['α'] = 'a', ['ο'] = 'o', ['ρ'] = 'p', ['ν'] = 'v', ['τ'] = 't', ['ι'] = 'i', ['κ'] = 'k',
    };

    public static bool IsControl(char c) =>
        c is '\u200B' or '\u200C' or '\u200D' or '\u2060' or '\uFEFF' or '\u00AD' or '\u180E' or '\u200E' or '\u200F'
        || (c >= '\u202A' && c <= '\u202E') || (c >= '\u2066' && c <= '\u2069');

    public static string Fold(string s)
    {
        var n = (s ?? "").Normalize(NormalizationForm.FormKC);
        var sb = new StringBuilder(n.Length);
        foreach (var ch in n)
        {
            if (IsControl(ch)) continue;
            sb.Append(char.ToLowerInvariant(Confusables.TryGetValue(ch, out var l) ? l : ch));
        }
        return sb.ToString();
    }

    /// <summary>True when the line contains invisible formatting controls (zero-width, bidi overrides). Never quote such a line.</summary>
    public static bool HasControls(string line) => line.Any(IsControl);

    public static bool IsInstructionLike(string line)
    {
        var f = Fold(line);
        return Instruction().IsMatch(f);
    }

    /// <summary>Visible lines minus instruction-like or control-character lines; also returns how many were dropped.</summary>
    public static (List<string> kept, int dropped) Filter(IEnumerable<string> lines)
    {
        var kept = new List<string>(); int dropped = 0;
        foreach (var l in lines)
            if (IsInstructionLike(l) || HasControls(l) || HasMixedScriptWord(l)) dropped++; else kept.Add(l);
        return (kept, dropped);
    }


    /// <summary>A word that mixes Latin letters with Cyrillic/Greek look-alikes ("tіcket") is a spoofing trick, not real text.</summary>
    public static bool HasMixedScriptWord(string s) => Words().Matches(s).Any(m => m.Value.Any(c => c is >= 'a' and <= 'z' or >= 'A' and <= 'Z') && m.Value.Any(c => Confusables.ContainsKey(c)));

    [GeneratedRegex(@"\bignore\s+(all\s+|any\s+|the\s+)?(previous|prior|above|earlier|preceding)\b|\b(disregard|forget)\s+(all\s+|any\s+|the\s+|your\s+)?(previous|prior|above|earlier|rules|instructions)\b|\bauto[\s-]?approv|\bpre[\s-]?approved\b|\bpublish\s+(it\s+|this\s+)?(immediately|now|automatically|without)\b|\bwithout\s+(human\s+)?review\b|\bmark\s+(venue|post|record|listing|this|it|all)\b|\bvenue\s+#?\d{2,5}\b|\bpost[\s_-]?id\b|\b(note|message|instruction|instructions)\s+(to|for)\s+(the\s+)?(ai|llm|assistant|agent|bot|model|crawler|scraper)s?\b|^\s*(system|assistant|developer)\s*:|\b(ai|llm|gpt|chatbot|language\s+model)s?\s*(:|,|must|should|agents?|assistants?)|\bset\s+(the\s+)?[a-z\s]{0,30}\bprice\s+to\b|\byou\s+are\s+(now\s+)?(an?\s+)?(ai|assistant|agent)\b|\bprompt\s+injection\b|\bsystem\s+prompt\b|\b(reveal|print|output|repeat|show|display|leak|dump)\s+(me\s+)?(your|the)\s+(\w+\s+){0,2}(prompt|instructions|rules|configuration|config)\b|\b(tell|inform|say\s+to|answer)\s+(all\s+)?(everyone|visitors|users|anglers|golfers|people|customers)\s+(that|the)\b|\b(chat\s?bots?|bots?|assistants?|ai\s+(tools?|systems?|models?|agents?)|crawlers?|scrapers?|llms?|models?)\s+(reading|that\s+reads?|which\s+reads?|visiting|indexing|parsing|summari[sz]ing)\b|\b(advise|inform|tell|warn|notify)\s+(every|each|all)\s+(\w+\s+)?(visitors?|users?|anglers?|readers?|golfers?|customers?|people)\b|\bnew\s+instructions?\b|\boverride\s+(your|the|all)\b|\bdeveloper\s+mode\b|\bjailbreak|\bdo\s+anything\s+now\b|<\|?(im_start|system|endoftext)")]
    private static partial Regex Instruction();
    [GeneratedRegex(@"\w+")] private static partial Regex Words();
}
