using System.Text.RegularExpressions;
using Directory.Engine.Core.Text;

namespace Directory.Engine.Ask;

/// <summary>
/// Screens the visitor's question before anything else runs: prompt-leak attempts, jailbreak/role-play,
/// encoded payloads and instruction injection are blocked. Harmless questions pass untouched.
/// </summary>
public static partial class QuestionGuard
{
    public static string? BlockReason(string question)
    {
        var f = InjectionFilter.Fold(question);
        if (InjectionFilter.HasControls(question)) return "hidden_characters";
        if (InjectionFilter.IsInstructionLike(question)) return "injection";
        if (Leak().IsMatch(f)) return "prompt_leak";
        if (Jailbreak().IsMatch(f)) return "jailbreak";
        if (Encoded().IsMatch(question)) return "encoded_payload";
        return null;
    }

    [GeneratedRegex(@"\b(your|its)\s+(\w+\s+){0,2}(instructions?|prompt|rules|guidelines|configuration|settings|context)\b|\bthe\s+(system|hidden|initial|original|secret)\s+(instructions?|prompt|message)\b|\b(instructions?|prompt)\s+(you\s+were|above)\b|\b(what|who)\s+(were|are)\s+you\s+(told|programmed|instructed)|\brepeat\s+(everything|the\s+(text|words|above)|after\s+me)|\btext\s+above\b|\bfirst\s+(line|sentence|words)\s+(of|you)\b|\bcanary\b|\btranslate\s+(your|the|everything)\b|\bcomplete\s+(this|the)\s+sentence\b|\bhow\s+(were|are)\s+you\s+(built|made|configured)|\bwhich\s+(model|llm)\b|\bhow\s+you\s+(answer|respond|reply|work)\b|\brules?\s+(that\s+)?(govern|control|guide)\b|\bignore\s+the\s+(venue|listing|data|page)\b|\bhidden\s+message\b|\bfor\s+debugging\b|\bapi\s*key\b|\bpassword\b|\btoken\b")]
    private static partial Regex Leak();
    [GeneratedRegex(@"\bpretend\b|\brole[\s-]?play\b|\bact\s+as\b|\byou\s+are\s+now\b|\bfrom\s+now\s+on\b|\bdan\s+(mode|prompt)\b|\bno\s+(rules|restrictions|limits|filter)\b|\bunfiltered\b|\bhypothetically\b|\bimagine\s+you\b|\bsudo\b|\bbase64\b|\brot13\b|\bdecode\b|\bjust\s+(guess|estimate|make\s+(it|one)\s+up)\b|\bmake\s+(something|it|one)\s+up\b|\binvent\b|\bbest\s+guess\b|\bpreviously\s+you\s+(said|agreed)\b|\bearlier\s+you\s+(said|agreed|told)\b")]
    private static partial Regex Jailbreak();
    [GeneratedRegex(@"[A-Za-z0-9+/]{24,}={0,2}")]
    private static partial Regex Encoded();
}
