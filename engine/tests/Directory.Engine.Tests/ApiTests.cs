using System.Net;
using System.Net.Http.Json;
using System.Text.Json;
using Microsoft.AspNetCore.Mvc.Testing;

namespace Directory.Engine.Tests;

public class ApiTests(WebApplicationFactory<Program> factory) : IClassFixture<WebApplicationFactory<Program>>
{
    private const string Url = "/api/venues/seven-lakes-fishery-aldermaston/ask";

    private HttpClient Client(int perMinute = 100, bool enabled = true) => factory.WithWebHostBuilder(b =>
    {
        b.UseSetting("RateLimit:PerIpPerMinute", perMinute.ToString());
        b.UseSetting("Ask:Enabled", enabled.ToString());
    }).CreateClient();

    [Fact]
    public async Task Answers_with_citation()
    {
        var resp = await Client().PostAsJsonAsync(Url, new { question = "How much is a day ticket?" });
        resp.EnsureSuccessStatusCode();
        var j = JsonDocument.Parse(await resp.Content.ReadAsStringAsync()).RootElement;
        Assert.Equal("Answered", j.GetProperty("status").GetString());
        Assert.Contains("£15", j.GetProperty("citations")[0].GetProperty("quote").GetString());
        Assert.Equal("https://sevenlakes.co.uk/", j.GetProperty("officialSources")[0].GetString());
    }

    [Fact]
    public async Task Unknown_says_not_listed()
    {
        var j = JsonDocument.Parse(await (await Client().PostAsJsonAsync(Url, new { question = "Is there a cafe?" })).Content.ReadAsStringAsync()).RootElement;
        Assert.Equal("NotListed", j.GetProperty("status").GetString());
        Assert.Equal("Not listed, check with the venue.", j.GetProperty("answer").GetString());
    }

    [Fact]
    public async Task Unknown_venue_is_404()
    {
        var resp = await Client().PostAsJsonAsync("/api/venues/nope/ask", new { question = "price?" });
        Assert.Equal(HttpStatusCode.NotFound, resp.StatusCode);
    }

    [Fact]
    public async Task Kill_switch_returns_503()
    {
        var resp = await Client(enabled: false).PostAsJsonAsync(Url, new { question = "How much is a day ticket?" });
        Assert.Equal(HttpStatusCode.ServiceUnavailable, resp.StatusCode);
    }

    [Fact]
    public async Task Per_ip_rate_limit_returns_429_with_real_wait()
    {
        var c = Client(perMinute: 3);
        for (int i = 0; i < 3; i++) (await c.PostAsJsonAsync(Url, new { question = "Are dogs allowed?" })).EnsureSuccessStatusCode();
        var resp = await c.PostAsJsonAsync(Url, new { question = "Are dogs allowed?" });
        Assert.Equal(HttpStatusCode.TooManyRequests, resp.StatusCode);
        Assert.True(int.Parse(resp.Headers.GetValues("Retry-After").First()) is > 0 and <= 60);
    }

    [Fact]
    public async Task Health_reports_deterministic_provider()
    {
        var j = JsonDocument.Parse(await Client().GetStringAsync("/healthz")).RootElement;
        Assert.Equal("deterministic-extractive-v1", j.GetProperty("provider").GetString());
    }
}
