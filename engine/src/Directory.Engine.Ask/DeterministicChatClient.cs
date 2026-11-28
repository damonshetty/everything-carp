using System.Runtime.CompilerServices;
using System.Text.Json;
using Directory.Engine.Core.Model;
using Directory.Engine.Core.Text;
using Microsoft.Extensions.AI;

namespace Directory.Engine.Ask;

/// <summary>
/// The default "model": an extractive, rule-based <see cref="IChatClient"/>. It reads the same prompt a real model
/// would get and answers with the same JSON contract, by quoting the best-matching sentence(s) word for word.
/// No network, no keys, no cost, repeatable — so the eval gate is stable in CI. Swap in Azure OpenAI or a local
/// model through configuration; the guard and the eval set stay the same.
/// </summary>
public sealed class DeterministicChatClient(Retriever? retriever = null) : IChatClient
{
    private readonly Retriever _retriever = retriever ?? new Retriever(ConceptLexicon.Default);
    public const string ProviderName = "deterministic-extractive-v1";

    public Task<ChatResponse> GetResponseAsync(IEnumerable<ChatMessage> messages, ChatOptions? options = null, CancellationToken cancellationToken = default)
    {
        var user = messages.LastOrDefault(m => m.Role == ChatRole.User)?.Text ?? "";
        var (question, evidence) = PromptBuilder.Parse(user);
        var sentences = evidence.Select(e => new EvidenceSentence(e.id, e.text, null, FactCategory.General, null)).ToList();
        var found = _retriever.Find(question, sentences, 3);
        object payload;
        if (found.Count == 0) payload = new { status = "not_listed", answer = "", citations = Array.Empty<string>() };
        else
        {
            var best = found[0];
            var picked = new List<ScoredSentence> { best };
            // A second sentence only if it scores the same and adds something (e.g. "Dogs allowed: Yes." + "Dogs: On a lead.").
            if (found.Count > 1 && Math.Abs(found[1].Score - best.Score) < 0.6 && found[1].Sentence.Text != best.Sentence.Text) picked.Add(found[1]);
            payload = new
            {
                status = "answered",
                answer = string.Join(" ", picked.Select(p => p.Sentence.Text)),
                citations = picked.Select(p => p.Sentence.Id).ToArray(),
            };
        }
        var json = JsonSerializer.Serialize(payload);
        return Task.FromResult(new ChatResponse(new ChatMessage(ChatRole.Assistant, json)) { ModelId = ProviderName });
    }

    public async IAsyncEnumerable<ChatResponseUpdate> GetStreamingResponseAsync(IEnumerable<ChatMessage> messages, ChatOptions? options = null, [EnumeratorCancellation] CancellationToken cancellationToken = default)
    {
        var r = await GetResponseAsync(messages, options, cancellationToken);
        foreach (var u in r.ToChatResponseUpdates()) yield return u;
    }

    public object? GetService(Type serviceType, object? serviceKey = null) =>
        serviceType == typeof(ChatClientMetadata) ? new ChatClientMetadata(ProviderName, null, ProviderName) :
        serviceType.IsInstanceOfType(this) ? this : null;

    public void Dispose() { }
}
