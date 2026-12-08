using Directory.Engine.Core.Text;

namespace Directory.Engine.Ask;

public sealed record ScoredSentence(EvidenceSentence Sentence, double Score, double Coverage, IReadOnlySet<string> Matched);

/// <summary>Finds the venue sentences that cover a question's specific concepts. Deterministic and explainable.</summary>
public sealed class Retriever(ConceptLexicon lexicon)
{
    public ConceptLexicon Lexicon => lexicon;

    public IReadOnlyList<ScoredSentence> Find(string question, IEnumerable<EvidenceSentence> sentences, int max)
    {
        var q = lexicon.QuestionConcepts(question);
        var strong = q.Where(c => !lexicon.IsWeakConcept(c)).ToHashSet();
        var weak = q.Where(lexicon.IsWeakConcept).ToHashSet();
        if (strong.Count == 0)
        {
            // Only generic words (e.g. "How many lakes?"): the exact word must then appear in the sentence.
            strong = lexicon.QuestionWords(question).Select(w => "w:" + w).ToHashSet();
            weak = new HashSet<string>();
        }
        if (strong.Count == 0) return Array.Empty<ScoredSentence>();
        var need = strong.Count <= 2 ? 1.0 : 0.66;   // all of 1-2 concepts, two of three, etc.
        var literal = ConceptLexicon.Tokens(question).Select(ConceptLexicon.Stem).Where(t => t.Length > 3).ToHashSet();
        var list = new List<ScoredSentence>();
        foreach (var s in sentences)
        {
            var sc = lexicon.SentenceConcepts(s.Text);
            var label = s.Text.Contains(':') ? lexicon.SentenceConcepts(s.Text[..s.Text.IndexOf(':')]) : new HashSet<string>();
            var matched = strong.Where(sc.Contains).ToHashSet();
            if (matched.Count == 0) continue;
            var coverage = (double)matched.Count / strong.Count;
            if (coverage + 1e-9 < need) continue;
            if (strong.Any(c => lexicon.MustCover.Contains(c) && !sc.Contains(c))) continue;
            var score = matched.Count + 0.25 * weak.Count(w => sc.Contains(w) || sc.Contains("w:" + w))
                        + 0.5 * matched.Count(label.Contains) + (s.FactKey is null ? 0 : 0.1)
                        + 0.3 * literal.Count(w => sc.Contains("w:" + w));
            list.Add(new ScoredSentence(s, score, coverage, matched));
        }
        return list.OrderByDescending(x => x.Score).ThenBy(x => int.Parse(x.Sentence.Id[1..])).Take(max).ToList();
    }
}
