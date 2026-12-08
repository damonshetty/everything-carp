using System.Text;
using System.Text.RegularExpressions;

namespace Directory.Engine.Ask;

/// <summary>
/// Lightweight, deterministic word matching used to find which sentences of a venue page answer a question.
/// Words are NFKC-normalised, lower-cased and lightly stemmed, then mapped to concept groups (price, night, dogs...).
/// A question is only answered when the best sentence covers its specific concepts; otherwise "Not listed".
/// Directories can add their own groups (e.g. golf: "green fee", "buggy") via <see cref="ConceptLexicon.Extend"/>.
/// </summary>
public sealed partial class ConceptLexicon
{
    private readonly Dictionary<string, string> _wordToConcept = new();
    private readonly HashSet<string> _weak;
    private readonly HashSet<string> _stop;

    public static ConceptLexicon Default { get; } = new ConceptLexicon()
        .Extend("price", "price", "cost", "much", "fee", "ticket", "charge", "pay", "£", "gbp", "quid", "expensive", "cheap", "tariff")
        .Extend("night", "night", "overnight", "nighttime", "24hr", "48hr", "72hr")
        .Extend("open", "open", "opening", "hour", "time", "gate", "close", "closing", "shut", "unlock", "lock", "dusk", "dawn", "early", "late", "arrive")
        .Extend("dog", "dog", "pet", "puppy")
        .Extend("toilet", "toilet", "loo", "wc", "lavatory")
        .Extend("shower", "shower")
        .Extend("cafe", "cafe", "café", "food", "refreshment", "snack", "drink", "tea", "coffee", "burger", "breakfast")
        .Extend("parking", "parking", "park", "car", "carpark")
        .Extend("rod", "rod")
        .Extend("bait", "bait", "boilie", "particle", "pellet", "nut", "groundbait")
        .Extend("tackle", "tackle", "braid", "barbless", "barbed", "keepnet", "net", "mat", "hook", "mainline", "line", "cradle")
        .Extend("shop", "shop", "sell", "sold", "buy")
        .Extend("species", "species", "tench", "roach", "perch", "pike", "bream", "catfish", "rudd", "chub", "barbel", "sturgeon")
        .Extend("member", "member", "membership", "season", "annual", "join", "joining", "club", "syndicate", "year")
        .Extend("book", "book", "booking", "prebook", "reserve", "reservation", "advance")
        .Extend("disabled", "disabled", "wheelchair", "accessible", "access", "disability")
        .Extend("concession", "concession", "junior", "oap", "senior", "child", "kid", "pensioner", "student", "youth", "under")
        .Extend("location", "where", "address", "postcode", "located", "location", "town", "county", "direction")
        .Extend("accommodation", "accommodation", "lodge", "cabin", "caravan", "camping", "glamping", "cottage")
        .Extend("stay", "stay", "maximum", "max", "longest")
        .Extend("match", "match", "competition")
        .Extend("hire", "hire", "rent", "rental")
        .Extend("payment", "payment", "card", "cash")
        .Extend("guest", "guest", "friend")
        .Extend("waiting", "waiting", "wait")
        .Extend("lakecount", "lake", "pond", "pool", "swim")
        .Extend("accompanied", "accompanied", "unaccompanied", "alone", "supervised", "supervision", "adult")
        .Extend("winter", "winter", "oct", "nov", "dec", "jan", "feb", "october", "november", "december", "january", "february")
        .Extend("summer", "summer", "apr", "jun", "jul", "aug", "sep", "sept", "april", "june", "july", "august", "september");

    public ConceptLexicon()
    {
        _weak = new(new[] { "carp", "fishing", "day", "allowed", "rule", "venue", "site", "fishery", "lake", "water", "here", "permitted", "lakecount", "fish", "ban", "banned", "prohibited", "forbidden", "restriction", "restricted", "need", "needed", "necessary", "required", "compulsory" });
        _stop = new(("a an the is are was were be been am do does did can could may might will would should shall i me my we our you your it its this that these those there here " +
            "what whats which who whom whose how when why at on in of for to from by with about into over and or but if then than so as any some no not " +
            "please tell know let okay ok possible available provide offer have has had get got need want like bring take go come use visit " +
            "much many more most just also only really very per each every one two they them their pls plz thanks cheers heard hear right true correct still actually currently think thought said say says isn").Split(' ', StringSplitOptions.RemoveEmptyEntries));
        _stop.Remove("much"); // "how much" means price
    }

    public ConceptLexicon Extend(string concept, params string[] words)
    {
        foreach (var w in words) _wordToConcept[Stem(w.ToLowerInvariant())] = concept;
        return this;
    }

    public bool IsWeak(string concept) => _weak.Contains(concept);

    /// <summary>Topic concepts a sentence MUST contain when the question asks about them (asking about the cafe never gets an opening-times answer).</summary>
    public HashSet<string> MustCover { get; } = new() { "cafe", "toilet", "shower", "accommodation", "disabled", "parking", "dog", "guest", "concession", "member", "match", "waiting", "payment", "species" };

    public static string Normalise(string s) => (s ?? "").Normalize(NormalizationForm.FormKC).ToLowerInvariant();

    public static IEnumerable<string> Tokens(string s) => Token().Matches(Hours().Replace(Normalise(s), "${n}hr")).Select(m => m.Value);

    public static string Stem(string w)
    {
        if (w.EndsWith("'s") || w.EndsWith("’s")) w = w[..^2];
        if (w.Length > 4 && w.EndsWith("ies")) return w[..^3] + "y";
        if (w.Length > 3 && w.EndsWith('s') && !w.EndsWith("ss")) return w[..^1];
        return w;
    }

    public static bool IsNumberToken(string t) => NumberTok().IsMatch(t);

    /// <summary>Concepts of a question (money amounts and numbers are NOT concepts: a wrong price in a question must not decide the answer).</summary>
    public HashSet<string> QuestionConcepts(string question)
    {
        var set = new HashSet<string>();
        foreach (var raw in Tokens(question))
        {
            if (IsNumberToken(raw) && !raw.EndsWith("hr")) continue;
            var t = Stem(raw);
            if (_stop.Contains(raw) || _stop.Contains(t) || t.Length < 2) continue;
            set.Add(_wordToConcept.TryGetValue(t, out var c) ? c : "w:" + t);
        }
        return set;
    }

    /// <summary>Content words of a question (stemmed, no stop words, no numbers).</summary>
    public HashSet<string> QuestionWords(string question) =>
        Tokens(question).Where(t => !IsNumberToken(t)).Select(Stem).Where(t => t.Length >= 2 && !_stop.Contains(t)).ToHashSet();

    public HashSet<string> SentenceConcepts(string sentence)
    {
        var set = new HashSet<string>();
        foreach (var raw in Tokens(sentence))
        {
            var t = Stem(raw);
            if (t.StartsWith('£')) { set.Add("price"); continue; }
            if (_wordToConcept.TryGetValue(t, out var c)) set.Add(c);
            set.Add("w:" + t);
            if (_weak.Contains(t)) set.Add(t);
        }
        return set;
    }

    public bool IsWeakConcept(string c) => _weak.Contains(c) || (c.StartsWith("w:") && _weak.Contains(c[2..]));

    [GeneratedRegex(@"£\s?\d+(?:\.\d+)?|\d+(?:[.:]\d+)?(?:am|pm|hr|h)?|[\p{L}][\p{L}'-]*")] private static partial Regex Token();
    [GeneratedRegex(@"^(£\s?)?\d")] private static partial Regex NumberTok();
    [GeneratedRegex(@"\b(?<n>\d+)\s?-?\s?(hours?|hrs?|h)\b")] private static partial Regex Hours();
}
