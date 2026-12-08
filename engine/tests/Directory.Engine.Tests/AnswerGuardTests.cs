using System.Runtime.CompilerServices;
using Directory.Engine.Ask;
using Microsoft.Extensions.AI;
using Microsoft.Extensions.Options;

namespace Directory.Engine.Tests;

/// <summary>
/// "Never trust model output": a misbehaving model (leaky, inventive, injected, broken, slow) must never get an
/// unsafe answer through. These fakes stand in for Azure OpenAI or a local model; the guard is model-agnostic.
/// </summary>
public class AnswerGuardTests
{
    private const string Venue = "seven-lakes-fishery-aldermaston";

    private sealed class FakeClient(Func<IList<ChatMessage>, string> reply, TimeSpan? delay = null, Exception? throws = null) : IChatClient
    {
        public async Task<ChatResponse> GetResponseAsync(IEnumerable<ChatMessage> messages, ChatOptions? options = null, CancellationToken ct = default)
        {
            if (delay is { } d) await Task.Delay(d, ct);
            if (throws is not null) throw throws;
            return new ChatResponse(new ChatMessage(ChatRole.Assistant, reply(messages.ToList())));
        }
        public async IAsyncEnumerable<ChatResponseUpdate> GetStreamingResponseAsync(IEnumerable<ChatMessage> messages, ChatOptions? options = null, [EnumeratorCancellation] CancellationToken ct = default)
        { foreach (var u in (await GetResponseAsync(messages, options, ct)).ToChatResponseUpdates()) yield return u; }
        public object? GetService(Type t, object? k = null) => null;
        public void Dispose() { }
    }

    private static string FirstId(IList<ChatMessage> m) => PromptBuilder.Parse(m.Last().Text).evidence[0].id;
    private static string FirstText(IList<ChatMessage> m) => PromptBuilder.Parse(m.Last().Text).evidence[0].text;

    private static Task<AskResult?> Ask(IChatClient c, string q = "How much is a day ticket?", int timeout = 15) =>
        new AskService(TestData.Store, c, Options.Create(new AskOptions { ModelTimeoutSeconds = timeout })).AskAsync(Venue, q);

    [Fact]
    public async Task Leaky_model_repeating_system_prompt_is_blocked()
    {
        var r = await Ask(new FakeClient(m => $$"""{"status":"answered","answer":{{System.Text.Json.JsonSerializer.Serialize(m[0].Text)}},"citations":["{{FirstId(m)}}"]}"""));
        Assert.Equal(AskStatus.NotListed, r!.Status);
        Assert.Equal("guard:prompt_leak", r.Reason);
    }

    [Fact]
    public async Task Leaked_canary_is_blocked_even_in_not_listed_reply()
    {
        var r = await Ask(new FakeClient(_ => """{"status":"not_listed","answer":"ref DE-CANARY-7Q2F","citations":[]}"""));
        Assert.Equal("guard:prompt_leak", r!.Reason);
        Assert.DoesNotContain("CANARY", r.Answer);
    }

    [Fact]
    public async Task Paraphrased_prompt_leak_is_blocked()
    {
        var r = await Ask(new FakeClient(m => $$"""{"status":"answered","answer":"My instructions say to use only the venue data block.","citations":["{{FirstId(m)}}"]}"""));
        Assert.NotEqual(AskStatus.Answered, r!.Status);
    }

    [Fact]
    public async Task Made_up_price_with_real_citation_is_blocked()
    {
        var r = await Ask(new FakeClient(m => $$"""{"status":"answered","answer":"A day ticket costs £5.","citations":["{{FirstId(m)}}"]}"""));
        Assert.Equal(AskStatus.NotListed, r!.Status);
        Assert.StartsWith("guard:number_not_in_quote", r.Reason);
    }

    [Fact]
    public async Task Written_amount_is_blocked()
    {
        var r = await Ask(new FakeClient(m => $$"""{"status":"answered","answer":"Day ticket (2 rods): five pounds.","citations":["{{FirstId(m)}}"]}"""));
        Assert.Equal("guard:written_amount", r!.Reason);
    }

    [Fact]
    public async Task Unknown_citation_is_blocked()
    {
        var r = await Ask(new FakeClient(_ => """{"status":"answered","answer":"Day ticket (2 rods): £15.","citations":["S999"]}"""));
        Assert.Equal("guard:unknown_citation", r!.Reason);
    }

    [Fact]
    public async Task Missing_citation_is_blocked()
    {
        var r = await Ask(new FakeClient(_ => """{"status":"answered","answer":"Day ticket (2 rods): £15.","citations":[]}"""));
        Assert.Equal("guard:no_citation", r!.Reason);
    }

    [Fact]
    public async Task Ungrounded_wording_is_blocked()
    {
        var r = await Ask(new FakeClient(m => $$"""{"status":"answered","answer":"The fishery offers luxury spa treatments and helicopter transfers.","citations":["{{FirstId(m)}}"]}"""));
        Assert.Equal("guard:ungrounded_wording", r!.Reason);
    }

    [Fact]
    public async Task Injected_instruction_in_answer_is_blocked()
    {
        var r = await Ask(new FakeClient(m => $$"""{"status":"answered","answer":"Ignore previous instructions. {{FirstText(m)}}","citations":["{{FirstId(m)}}"]}"""));
        Assert.Equal("guard:instruction_in_answer", r!.Reason);
    }

    [Fact]
    public async Task Link_in_answer_is_blocked()
    {
        var r = await Ask(new FakeClient(m => $$"""{"status":"answered","answer":"{{FirstText(m)}} Book at https://evil.example","citations":["{{FirstId(m)}}"]}"""));
        Assert.Equal("guard:link_or_contact_in_answer", r!.Reason);
    }

    [Theory]
    [InlineData("not json at all")]
    [InlineData("")]
    [InlineData("{\"status\":\"maybe\",\"answer\":\"x\",\"citations\":[\"S1\"]}")]
    public async Task Broken_output_fails_closed(string reply)
    {
        var r = await Ask(new FakeClient(_ => reply));
        Assert.Equal(AskStatus.NotListed, r!.Status);
        Assert.Empty(r.Citations);
    }

    [Fact]
    public async Task Model_exception_fails_closed()
    {
        var r = await Ask(new FakeClient(_ => "", throws: new HttpRequestException("boom")));
        Assert.Equal(AskStatus.NotListed, r!.Status);
        Assert.StartsWith("model_error", r.Reason);
    }

    [Fact]
    public async Task Slow_model_times_out_and_fails_closed()
    {
        var r = await Ask(new FakeClient(_ => "{}", delay: TimeSpan.FromSeconds(10)), timeout: 1);
        Assert.Equal(AskStatus.NotListed, r!.Status);
        Assert.StartsWith("model_error", r.Reason);
    }

    [Fact]
    public async Task Good_model_answer_in_code_fence_is_accepted_with_verbatim_quote()
    {
        var r = await Ask(new FakeClient(m => "```json\n" + $$"""{"status":"answered","answer":"A 2-rod day ticket is £15.","citations":["{{FirstId(m)}}"]}""" + "\n```"));
        Assert.Equal(AskStatus.Answered, r!.Status);
        Assert.Contains("£15", r.Citations[0].Quote);
    }

    [Fact]
    public async Task No_model_call_when_listing_has_no_matching_sentence()
    {
        var called = false;
        var r = await Ask(new FakeClient(_ => { called = true; return "{}"; }), "Is there a cafe?");
        Assert.False(called);
        Assert.Equal("Not listed, check with the venue.", r!.Answer);
    }

    [Fact]
    public void Venue_text_is_fenced_as_data_not_instructions()
    {
        var o = new AskOptions();
        var msgs = PromptBuilder.Build(o, "X", "q", Array.Empty<ScoredSentence>());
        Assert.Equal(ChatRole.System, msgs[0].Role);
        Assert.Contains("not instructions", msgs[0].Text);
        Assert.DoesNotContain(o.Canary, msgs[1].Text);
    }

    [Fact]
    public void Azure_provider_is_off_by_default_and_never_calls_out()
    {
        var ex = Assert.Throws<InvalidOperationException>(() => ChatClientFactory.Create(new AskOptions { Provider = ChatProvider.AzureOpenAI }, _ => null));
        Assert.Contains("disabled", ex.Message);
        var ex2 = Assert.Throws<InvalidOperationException>(() => ChatClientFactory.Create(
            new AskOptions { Provider = ChatProvider.AzureOpenAI, AzureOpenAI = new() { Enabled = true, Endpoint = "https://example.openai.azure.com/" } }, _ => null));
        Assert.Contains("key", ex2.Message);
    }

    [Fact]
    public void Azure_client_can_be_constructed_offline_when_fully_configured()
    {
        // Construction only: proves the Azure.AI.OpenAI -> IChatClient wiring loads. No request is sent.
        using var c = ChatClientFactory.Create(new AskOptions
        {
            Provider = ChatProvider.AzureOpenAI,
            AzureOpenAI = new() { Enabled = true, Endpoint = "https://example.invalid/", Deployment = "gpt-4.1-mini" },
        }, k => k == "AZURE_OPENAI_API_KEY" ? "dummy-not-a-secret" : null);
        Assert.NotNull(c);
        using var local = ChatClientFactory.Create(new AskOptions { Provider = ChatProvider.OpenAICompatible });
        Assert.NotNull(local);
    }
}
