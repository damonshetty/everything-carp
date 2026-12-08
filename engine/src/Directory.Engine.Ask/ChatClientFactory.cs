using System.ClientModel;
using Azure.AI.OpenAI;
using Microsoft.Extensions.AI;
using OpenAI;

namespace Directory.Engine.Ask;

/// <summary>
/// Picks the model behind <see cref="IChatClient"/>. Deterministic is the default and needs nothing.
/// OpenAICompatible points at a free local server (Ollama). AzureOpenAI is guarded: it throws unless
/// Enabled=true and an endpoint, deployment and key are configured (key from env/user-secrets only).
/// </summary>
public static class ChatClientFactory
{
    public static IChatClient Create(AskOptions o, Func<string, string?>? env = null)
    {
        env ??= Environment.GetEnvironmentVariable;
        switch (o.Provider)
        {
            case ChatProvider.Deterministic:
                return new DeterministicChatClient();
            case ChatProvider.OpenAICompatible:
                return new OpenAI.Chat.ChatClient(o.OpenAICompatible.Model, new ApiKeyCredential("local-no-key"),
                    new OpenAIClientOptions { Endpoint = new Uri(o.OpenAICompatible.Endpoint) }).AsIChatClient();
            case ChatProvider.AzureOpenAI:
                var a = o.AzureOpenAI;
                if (!a.Enabled) throw new InvalidOperationException("Azure OpenAI is disabled (Ask:AzureOpenAI:Enabled=false). No call was made.");
                var key = env("AZURE_OPENAI_API_KEY") ?? a.ApiKey;
                if (string.IsNullOrWhiteSpace(a.Endpoint) || string.IsNullOrWhiteSpace(a.Deployment) || string.IsNullOrWhiteSpace(key))
                    throw new InvalidOperationException("Azure OpenAI needs Endpoint, Deployment and a key (env AZURE_OPENAI_API_KEY or user-secrets).");
                return new AzureOpenAIClient(new Uri(a.Endpoint), new ApiKeyCredential(key)).GetChatClient(a.Deployment).AsIChatClient();
            default:
                throw new ArgumentOutOfRangeException(nameof(o.Provider));
        }
    }
}
