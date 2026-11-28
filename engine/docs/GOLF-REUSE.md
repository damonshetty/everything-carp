# Reusing the engine for Golf Directory

The engine is venue-type agnostic. A golf course is just a `Venue` with different facts.

1. **Field map.** Copy `config/fieldmaps/carp.json` to `golf.json` and list your export columns, e.g.
   ```json
   { "idField": "course_id", "nameField": "name", "typeField": "course_type", "websiteField": "website",
     "sourceUrlsField": "source_urls", "lastCheckedField": "last_checked", "officialFlagField": "source_official",
     "fields": [
       { "key": "green_fee_weekday", "label": "Weekday green fee", "category": "price", "unit": "GBP" },
       { "key": "buggy_hire", "label": "Buggy hire", "category": "facility" },
       { "key": "dress_code", "label": "Dress code", "category": "rule" },
       { "key": "opening_hours", "label": "Opening times", "category": "openingTimes" } ] }
   ```
   Only rows with the official flag set to `yes` load. Or emit the engine's own JSON (`{"venues":[{"id":..,"facts":[..]}]}`).
2. **Vocabulary.** Add golf words to the matcher once at startup:
   `ConceptLexicon.Default.Extend("greenfee", "green", "fee", "round").Extend("buggy", "buggy", "cart", "trolley");`
   and add topic words such as `buggy` to `ConceptLexicon.Default.MustCover` so "Is there buggy hire?" never gets an unrelated answer.
3. **Ask API.** Run `Directory.Engine.Api` with `Venues:Path`, `Venues:FieldMap` and `Ask:SiteName` set for golf
   (env vars `DIRENGINE_Venues__Path=...`). Same endpoint: `POST /api/venues/{id}/ask`.
4. **Eval set.** Copy `tests/.../Eval/ask-eval-cases.json`, swap in golf venues and questions, keep every group
   (especially injection planted in course text and prompt-leak probes). Keep it release-blocking.
5. **Freshness.** Run the CLI with your venues file, field map and your own honest UA/token:
   `--product-token GolfDirectoryFreshnessBot --user-agent "GolfDirectoryFreshnessBot/1.0 (+https://<golf-site>/contact/)"`.
   Price, opening-time, rule and closure checks work unchanged; golf rule keywords can be added in `FactComparer`.
6. **Model.** Same `IChatClient`: keep Deterministic for CI; your existing Azure OpenAI deployment can sit behind
   `ChatProvider.AzureOpenAI` (key from env/Key Vault, never git). The guard and eval apply to any model.
