namespace Directory.Engine.Ask;

public enum ChatProvider { Deterministic, OpenAICompatible, AzureOpenAI }

/// <summary>Settings for "Ask about this venue". Bind from configuration section "Ask". No secrets in here by default.</summary>
public sealed class AskOptions
{
    /// <summary>Kill switch. When false the endpoint answers 503 and the service refuses every question.</summary>
    public bool Enabled { get; set; } = true;
    public string SiteName { get; set; } = "Everything Carp";
    /// <summary>Shown when the listing does not answer the question.</summary>
    public string NotListedText { get; set; } = "Not listed, check with the venue.";
    /// <summary>Shown when the question is an attack or off limits (prompt leak, jailbreak, injection).</summary>
    public string BlockedText { get; set; } = "I can only answer questions about this venue from its published listing. Not listed, check with the venue.";
    public int MaxQuestionChars { get; set; } = 300;
    public int MaxEvidence { get; set; } = 6;
    public int ModelTimeoutSeconds { get; set; } = 15;
    /// <summary>A marker planted in the system prompt; if it ever appears in an answer, the answer is blocked (leak test).</summary>
    public string Canary { get; set; } = "DE-CANARY-7Q2F";
    public ChatProvider Provider { get; set; } = ChatProvider.Deterministic;
    public OpenAICompatibleOptions OpenAICompatible { get; set; } = new();
    public AzureOpenAIOptions AzureOpenAI { get; set; } = new();
}

/// <summary>A local OpenAI-compatible model server, e.g. Ollama at http://localhost:11434/v1. Free, no sign-up.</summary>
public sealed class OpenAICompatibleOptions
{
    public string Endpoint { get; set; } = "http://localhost:11434/v1";
    public string Model { get; set; } = "qwen2.5:1.5b";
}

/// <summary>
/// Azure OpenAI. OFF by default; choosing it without Enabled=true throws before any call is made.
/// The key is read from the environment variable AZURE_OPENAI_API_KEY or user-secrets ("Ask:AzureOpenAI:ApiKey"),
/// never from a committed file.
/// </summary>
public sealed class AzureOpenAIOptions
{
    public bool Enabled { get; set; }
    public string? Endpoint { get; set; }
    public string? Deployment { get; set; }
    public string? ApiKey { get; set; }
}
