using System.Threading.RateLimiting;
using Directory.Engine.Ask;
using Directory.Engine.Core.Data;
using Directory.Engine.Core.Model;
using Microsoft.AspNetCore.RateLimiting;
using Microsoft.Extensions.AI;
using Microsoft.Extensions.Options;

var builder = WebApplication.CreateBuilder(args);

// Config: appsettings.json (no secrets) + env vars (DIRENGINE_ prefix) + user-secrets in Development.
builder.Configuration.AddEnvironmentVariables("DIRENGINE_");
builder.Services.Configure<AskOptions>(builder.Configuration.GetSection("Ask"));
builder.Services.AddSingleton<IVenueStore>(sp =>
{
    var cfg = sp.GetRequiredService<IConfiguration>();
    var env = sp.GetRequiredService<IWebHostEnvironment>();
    string Resolve(string p) => Path.IsPathRooted(p) ? p : Path.GetFullPath(Path.Combine(env.ContentRootPath, p));
    var mapPath = cfg["Venues:FieldMap"];
    var map = string.IsNullOrWhiteSpace(mapPath) ? null : FieldMap.Load(Resolve(mapPath));
    return InMemoryVenueStore.LoadFile(Resolve(cfg["Venues:Path"] ?? throw new InvalidOperationException("Venues:Path not set")), map);
});
builder.Services.AddSingleton<IChatClient>(sp => ChatClientFactory.Create(sp.GetRequiredService<IOptions<AskOptions>>().Value));
builder.Services.AddSingleton<AskService>();
builder.Services.ConfigureHttpJsonOptions(o => o.SerializerOptions.Converters.Add(new System.Text.Json.Serialization.JsonStringEnumConverter()));

var perMinute = builder.Configuration.GetValue("RateLimit:PerIpPerMinute", 10);
var globalPerMinute = builder.Configuration.GetValue("RateLimit:GlobalPerMinute", 300);
builder.Services.AddRateLimiter(o =>
{
    o.RejectionStatusCode = StatusCodes.Status429TooManyRequests;
    o.GlobalLimiter = PartitionedRateLimiter.Create<HttpContext, string>(_ =>
        RateLimitPartition.GetFixedWindowLimiter("global", _ => new FixedWindowRateLimiterOptions { PermitLimit = globalPerMinute, Window = TimeSpan.FromMinutes(1) }));
    o.AddPolicy("per-ip", ctx => RateLimitPartition.GetFixedWindowLimiter(
        ctx.Connection.RemoteIpAddress?.ToString() ?? "unknown",
        _ => new FixedWindowRateLimiterOptions { PermitLimit = perMinute, Window = TimeSpan.FromMinutes(1), QueueLimit = 0 }));
    o.OnRejected = async (ctx, ct) =>
    {
        var wait = ctx.Lease.TryGetMetadata(MetadataName.RetryAfter, out var ra) ? (int)Math.Ceiling(ra.TotalSeconds) : 60;
        ctx.HttpContext.Response.Headers.RetryAfter = wait.ToString();
        await ctx.HttpContext.Response.WriteAsJsonAsync(new { error = "rate_limited", retryAfterSeconds = wait }, ct);
    };
});
var origins = builder.Configuration.GetSection("Cors:AllowedOrigins").Get<string[]>() ?? Array.Empty<string>();
builder.Services.AddCors(o => o.AddDefaultPolicy(p => p.WithOrigins(origins).WithMethods("POST", "GET").WithHeaders("Content-Type")));

var app = builder.Build();
app.UseCors();
app.UseRateLimiter();

app.MapGet("/healthz", (AskService s, IOptions<AskOptions> o) => Results.Ok(new { status = "ok", provider = s.ProviderName, enabled = o.Value.Enabled }));

app.MapPost("/api/venues/{venueId}/ask", async (string venueId, AskRequest body, AskService service, IOptions<AskOptions> o, CancellationToken ct) =>
{
    if (!o.Value.Enabled) return Results.Json(new { error = "disabled", message = o.Value.NotListedText }, statusCode: 503);
    var result = await service.AskAsync(venueId, body?.Question, ct);
    return result is null ? Results.NotFound(new { error = "unknown_venue" }) : Results.Ok(result);
}).RequireRateLimiting("per-ip");

app.Run();

public sealed record AskRequest(string? Question);

public partial class Program;
