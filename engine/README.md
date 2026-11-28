# Directory engine (.NET 8)

A small, reusable .NET 8 engine for Damon's venue directories: **Everything Carp** now, **Golf Directory** later.
It lives in `/engine` and does not touch the WordPress theme, the live site or the database.

| Part | What it does, in plain words |
|---|---|
| **Ask about this venue** (`Directory.Engine.Ask` + `Directory.Engine.Api`) | A visitor asks a question on a venue page. The engine answers **only from that venue's own listing text**, quotes the exact sentence it used, and otherwise says **"Not listed, check with the venue."** Attacks (prompt leaks, jailbreaks, instructions hidden in venue text) are refused. |
| **Venue freshness monitor** (`Directory.Engine.Freshness` + `.Cli`) | Once a week at most, it politely reads each venue's **official** pages and compares them with the stored facts (prices, rules, opening times). It only **flags** suspected changes in a review report (JSON + Markdown). It never writes to the site. |

```
engine/
  Directory.Engine.sln
  config/fieldmaps/carp.json        # how the Carp export maps to the generic venue model
  data/carp/venues-sample.json      # 120 published venues (public, official-source fields only)
  src/Directory.Engine.Core         # venue model, field maps, safe text (NFKC, injection filter, hidden-text removal)
  src/Directory.Engine.Ask          # IChatClient-based Q&A, deterministic default model, answer guard
  src/Directory.Engine.Api          # ASP.NET Core minimal API: POST /api/venues/{id}/ask
  src/Directory.Engine.Freshness    # polite fetcher (robots.txt, rate limit, cache), comparer, report
  src/Directory.Engine.Freshness.Cli
  tests/Directory.Engine.Tests      # xUnit: unit, API, freshness, and the release-blocking eval set
  eval-results/                     # first-run and current eval scores (recorded honestly)
  docs/GOLF-REUSE.md  docs/WORDPRESS-INTEGRATION.md
```

## Quick start
```bash
cd engine
dotnet test                                   # 145 tests incl. 102 eval cases; no network, no keys
dotnet run --project src/Directory.Engine.Api # http://localhost:5000
curl -s -X POST localhost:5000/api/venues/seven-lakes-fishery-aldermaston/ask \
  -H 'content-type: application/json' -d '{"question":"How much is a day ticket?"}'
# freshness: list what it WOULD fetch (no network)
dotnet run --project src/Directory.Engine.Freshness.Cli -- --venues data/carp/venues-sample.json \
  --fieldmap config/fieldmaps/carp.json --dry-run --max-venues 5
```

## Ask about this venue — how it stays honest
```
question -> QuestionGuard (leak / jailbreak / encoded / injection -> Blocked)
         -> VenueDocument (facts -> sentences; NFKC; hidden HTML dropped; instruction-like,
                           zero-width and look-alike-letter lines WITHHELD; links/emails/phones stripped)
         -> Retriever (concept matching; nothing relevant -> "Not listed", no model call)
         -> IChatClient (Deterministic by default | local OpenAI-compatible | Azure OpenAI, off)
         -> AnswerGuard (fail closed: JSON contract, known citations only, every number in a cited
                         sentence, no links, no instruction text, no prompt/canary leak, grounded wording)
         -> answer + verbatim quotes + official source URLs
```
* **Model interface:** `Microsoft.Extensions.AI.IChatClient`. The default `DeterministicChatClient` is an extractive
  "model" with the same JSON contract a real model gets, so CI is free and repeatable. `ChatClientFactory` also wires
  `Azure.AI.OpenAI` (`AzureOpenAIClient(...).GetChatClient(deployment).AsIChatClient()`) and any local
  OpenAI-compatible server (e.g. Ollama). **Azure is disabled by default** and throws before any call unless
  `Ask:AzureOpenAI:Enabled=true` plus endpoint, deployment and a key from env `AZURE_OPENAI_API_KEY` or user-secrets.
* **API protections:** per-IP and global rate limits (429 + real `Retry-After`), kill switch (`Ask:Enabled=false` -> 503),
  CORS limited to `https://everythingcarp.co.uk`, 300-character questions, model timeout.
* **Eval gate:** `tests/Directory.Engine.Tests/Eval/*.json` — 102 cases in 7 groups (accuracy, harmless controls,
  refusal, made-up facts, prompt leak, jailbreak, injection planted inside venue text using clearly labelled poisoned
  fixtures). `engine-ci.yml` runs it on every PR; **any** failure blocks. Model-agnostic guard tests use fake
  leaky/inventive/broken/slow models. First-run scores are in `eval-results/`.

## Freshness monitor — how it stays polite and read-only
* Fetches **only** the official URLs on record (no link following), redirects only within the venue's own host.
* robots.txt per RFC 9309 (5xx/unreachable = do not fetch), honest UA
  `EverythingCarpFreshnessBot/1.0 (+https://everythingcarp.co.uk/contact/; ...)`, 1 request per host per 10 s
  (or longer Crawl-delay), 20 s timeout, 2 MB cap, 24 h cache with conditional GET, hard cap of 150 venues per run.
* **Weekly at most:** a run marker refuses a second run within 6.5 days (`--force` for a one-off manual check).
* Page text is injection-filtered and hidden text dropped before comparison; flags carry the page lines that caused them.
* `.github/workflows/engine-freshness.yml` is **manual-dispatch only**; the weekly schedule is commented out until Damon approves.

## Guardrails
No paid calls, no sign-ups, no secrets in git (`.gitignore`, env/user-secrets only). Venue facts come only from the
directory's fact-checked, official-source records (`source_official = yes`). Nothing here deploys anything or changes
Google Analytics. Live use needs Damon's own go-ahead.
