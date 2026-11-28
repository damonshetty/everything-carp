namespace Directory.Engine.Freshness.Fetching;

/// <summary>At most one request per host every <see cref="MinInterval"/> (robots.txt requests count too).</summary>
public sealed class HostRateLimiter
{
    private readonly Dictionary<string, DateTimeOffset> _last = new(StringComparer.OrdinalIgnoreCase);
    private readonly SemaphoreSlim _gate = new(1, 1);
    private readonly TimeProvider _time;
    private readonly Func<TimeSpan, CancellationToken, Task> _delay;
    public TimeSpan MinInterval { get; }

    public HostRateLimiter(TimeSpan minInterval, TimeProvider? time = null, Func<TimeSpan, CancellationToken, Task>? delay = null)
    {
        MinInterval = minInterval;
        _time = time ?? TimeProvider.System;
        _delay = delay ?? ((t, ct) => Task.Delay(t, ct));
    }

    /// <summary>Waits until this host may be contacted again, then reserves the slot. Returns how long it waited.</summary>
    public async Task<TimeSpan> WaitTurnAsync(string host, TimeSpan? hostSpecificInterval = null, CancellationToken ct = default)
    {
        await _gate.WaitAsync(ct);
        try
        {
            var interval = hostSpecificInterval is { } h && h > MinInterval ? h : MinInterval;
            var now = _time.GetUtcNow();
            var waited = TimeSpan.Zero;
            if (_last.TryGetValue(host, out var last) && now - last < interval)
            {
                waited = interval - (now - last);
                await _delay(waited, ct);
            }
            _last[host] = _time.GetUtcNow() > now + waited ? _time.GetUtcNow() : now + waited;
            return waited;
        }
        finally { _gate.Release(); }
    }
}
