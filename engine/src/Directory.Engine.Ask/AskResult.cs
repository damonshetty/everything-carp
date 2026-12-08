namespace Directory.Engine.Ask;

public enum AskStatus { Answered, NotListed, Blocked }

public sealed record Citation(string Id, string Quote, string? FactKey, string? SourceUrl);

/// <summary>What a visitor gets back. Every answered fact carries the exact sentence it came from.</summary>
public sealed record AskResult(
    string VenueId,
    AskStatus Status,
    string Answer,
    IReadOnlyList<Citation> Citations,
    string Reason,
    string Provider,
    string TraceId,
    IReadOnlyList<string> OfficialSources)
{
    public bool Answered => Status == AskStatus.Answered;
}
