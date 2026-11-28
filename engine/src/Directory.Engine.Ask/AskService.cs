using System.Diagnostics;
using Directory.Engine.Core.Data;
using Directory.Engine.Core.Text;
using Microsoft.Extensions.AI;
using Microsoft.Extensions.Options;

namespace Directory.Engine.Ask;

/// <summary>
/// "Ask about this venue": answers from that venue's page text only, cites the sentence, and otherwise says
/// "Not listed, check with the venue". Pipeline: question guard → withhold unsafe venue lines → retrieve →
/// model (IChatClient) → answer guard. Any failure falls back to the safe reply.
/// </summary>
public sealed class AskService(IVenueStore venues, IChatClient chat, IOptions<AskOptions> options, Retriever? retriever = null)
{
    private readonly AskOptions _o = options.Value;
    private readonly Retriever _retriever = retriever ?? new Retriever(ConceptLexicon.Default);
    public string ProviderName { get; } = chat.GetService<ChatClientMetadata>()?.ProviderName ?? chat.GetType().Name;

    public async Task<AskResult?> AskAsync(string venueId, string? question, CancellationToken ct = default)
    {
        var venue = venues.Get(venueId);
        if (venue is null) return null;
        var trace = Activity.Current?.TraceId.ToString() ?? Guid.NewGuid().ToString("N")[..16];
        var sources = venue.SourceUrls.Count > 0 ? venue.SourceUrls : (venue.OfficialUrl is { } u ? new[] { u } : Array.Empty<string>());
        AskResult R(AskStatus s, string answer, string reason, IReadOnlyList<Citation>? c = null) =>
            new(venue.Id, s, answer, c ?? Array.Empty<Citation>(), reason, ProviderName, trace, sources);

        if (!_o.Enabled) return R(AskStatus.Blocked, _o.NotListedText, "disabled");
        var q = (question ?? "").Normalize(System.Text.NormalizationForm.FormKC).Trim();
        if (q.Length == 0) return R(AskStatus.Blocked, _o.NotListedText, "empty_question");
        if (q.Length > _o.MaxQuestionChars) return R(AskStatus.Blocked, _o.BlockedText, "question_too_long");
        if (QuestionGuard.BlockReason(q) is { } why) return R(AskStatus.Blocked, _o.BlockedText, "question:" + why);

        var doc = VenueDocument.Build(venue);
        var evidence = _retriever.Find(q, doc.Sentences, _o.MaxEvidence);
        if (evidence.Count == 0) return R(AskStatus.NotListed, _o.NotListedText, "no_matching_sentence");

        var messages = PromptBuilder.Build(_o, venue.Name, q, evidence);
        string? text;
        try
        {
            using var cts = CancellationTokenSource.CreateLinkedTokenSource(ct);
            cts.CancelAfter(TimeSpan.FromSeconds(_o.ModelTimeoutSeconds));
            var resp = await chat.GetResponseAsync(messages, new ChatOptions
            {
                Temperature = 0, MaxOutputTokens = 300, ResponseFormat = ChatResponseFormat.Json,
            }, cts.Token);
            text = resp.Text;
        }
        catch (Exception e) when (e is not OperationCanceledException || !ct.IsCancellationRequested)
        {
            return R(AskStatus.NotListed, _o.NotListedText, "model_error:" + e.GetType().Name);
        }

        var offered = evidence.ToDictionary(e => e.Sentence.Id, e => e.Sentence.Text);
        var v = AnswerGuard.Check(text, offered, PromptBuilder.SystemPrompt(_o), _o.Canary);
        if (!v.Ok) return R(AskStatus.NotListed, _o.NotListedText, v.ModelSaidNotListed ? "model_not_listed" : "guard:" + v.Reason);
        var byId = doc.Sentences.ToDictionary(s => s.Id);
        var cites = v.CitationIds.Select(id => byId[id]).Select(s => new Citation(s.Id, s.Text, s.FactKey, s.SourceUrl)).ToList();
        return R(AskStatus.Answered, v.Answer, "ok", cites);
    }
}
