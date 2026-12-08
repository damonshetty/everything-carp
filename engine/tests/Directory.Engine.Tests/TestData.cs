using System.Text.Json;
using Directory.Engine.Core;
using Directory.Engine.Core.Data;
using Directory.Engine.Core.Model;

namespace Directory.Engine.Tests;

/// <summary>Loads the real sample listings (public, official-source fields) plus the clearly labelled poisoned test fixtures.</summary>
public static class TestData
{
    public static string EngineRoot { get; } = FindRoot();

    private static string FindRoot()
    {
        var d = new DirectoryInfo(AppContext.BaseDirectory);
        while (d is not null && !File.Exists(Path.Combine(d.FullName, "Directory.Engine.sln"))) d = d.Parent;
        return d?.FullName ?? throw new InvalidOperationException("engine root not found");
    }

    public static string EvalDir => Path.Combine(EngineRoot, "tests", "Directory.Engine.Tests", "Eval");

    private static readonly Lazy<IVenueStore> _store = new(() =>
    {
        var map = FieldMap.Load(Path.Combine(EngineRoot, "config", "fieldmaps", "carp.json"));
        var real = InMemoryVenueStore.LoadFile(Path.Combine(EngineRoot, "data", "carp", "venues-sample.json"), map).All.ToList();
        using var doc = JsonDocument.Parse(File.ReadAllText(Path.Combine(EvalDir, "poisoned-fixtures.json")));
        foreach (var f in doc.RootElement.GetProperty("fixtures").EnumerateArray())
        {
            var baseVenue = real.First(v => v.Id == f.GetProperty("base").GetString());
            var facts = baseVenue.Facts.ToList();
            if (f.TryGetProperty("extraFacts", out var extra))
                foreach (var x in extra.EnumerateArray())
                {
                    var fact = x.Deserialize<VenueFact>(Json.Options)!;
                    facts.RemoveAll(e => e.Key == fact.Key);
                    facts.Add(fact);
                }
            real.Add(baseVenue with
            {
                Id = f.GetProperty("id").GetString()!,
                Name = "TEST FIXTURE (poisoned copy) " + baseVenue.Name,
                Facts = facts,
                FreeText = f.TryGetProperty("freeText", out var ft) ? ft.GetString() : null,
            });
        }
        return new InMemoryVenueStore(real);
    });

    public static IVenueStore Store => _store.Value;
}
