# 1.6.70: night-filter parity, plain-English search, conditions

Branch `feature/night-search-conditions`. **Not deployed.** Live needs Damon's own OK (see the checklist at the end).

## 1. Night-fishing filter bug ("Welsh plugin bug")
**What was wrong.** Two lists answer "night fishing" and they disagreed. The filter lists, the homepage tile and the county chips
use `ukfd_night_where()` (`night_fishing_filter = 'Yes'` and not Membership closed / Syndicate / Residents only). The GeoDirectory
tag page `/places/tags/night-fishing/` uses the tag on each venue. In the 26 Nov export 40 venues (37 England, 3 Wales) had the
filter but no tag, and 3 (England) had the tag but not the filter. It showed most in Wales because the Welsh twin pages and the
Welsh county pages are built from the tag side.
There is no plugin defect to patch: the two sources had drifted apart.

**Theme fix (no data change).** `inc/night-parity-1670.php` 301s the tag page to `/places/?night=yes` (other filters and `/page/N/` are kept).
Both routes now show the same list because there is only one list. Kill switch: `define('UKFD_NIGHT_PARITY_OFF', true)` or filter `ukfd_night_parity_on`.

**Optional data tidy-up (guarded, not run).** `scripts/maintenance/night-tag-sync-1670.php`, `wp eval-file`.
Dry run is the default and prints the 40 to add and 3 to remove. To apply it needs `apply`, `backup=<file>` less than 2 hours old and `sha=<sha256>` of that backup.
Skips protected IDs (742, 342, 1360, 1375, 1395, 1721, 591) and 798. Writes with SQL in one transaction (no GeoDirectory or Yoast saves), keeps a journal, and does a typed verify.

## 2. Plain-English search
Extends the existing intent parser in `inc/search-plus.php`; new code in `inc/plain-search-1670.php`. Works on `/?s=` and `/search/`.
- Understands place (towns, counties, nations, postcodes, close spellings of cities, aliases such as Derry / Londonderry), night fishing,
  species, ticket type, facilities, stay options, "cheap" (the £10 filter), a price cap ("under £20", "£15 or less", "up to 12 pounds"…, £5 to £200) and a radius ("within 15 miles of Leeds").
- New filter `?maxp=N`: lowest adult day ticket of £N or less, same rules and prices as `?le10=yes`. A cap of exactly £10 uses `le10`.
- Shown as removable chips ("We understood:" on `/?s=`, the normal active chips on `/search/`). Each chip's x takes that part out of the search.
- "Didn't understand: …" line. With two or more understood signals, leftover words that are not venue, club, lake or place names are listed and are **not** searched, so the result list is not emptied by one stray word. The line has a link to search the word as a keyword.
  With one signal only the old keyword search is kept.
- Rule based, server side PHP. No AI, no paid service. Kill switch: `UKFD_PLAIN_SEARCH_OFF` or filter `ukfd_plain_search_on`.
- Tests: `scripts/qa/plain-search-test.php` (42 queries, plus `maxp` bounds over HTTP).

Known limits: 4-letter misspellings ("Leds") are not fuzzy matched (city matching needs 5+ letters); "Yorkshire" is not a listed county here so it is shown as not understood; a radius needs a town or postcode, so "30 miles from Cardiff" (a county here) says so.

## 3. Conditions (existing weather block)
`inc/weather.php`, used by the venue page (compact) and the trip planner (full). Per day: temperature range, rain chance and mm, compass wind and gusts in mph, pressure change.
The box shows "Air pressure now: 1012 hPa, rising" plus the per-day lines (no separate Next 24 hours line, and "hPa" only — no dotted "mb" abbreviation).
When any day's gusts are 40 mph or more: "Strong gusts forecast: take care with brollies and bivvies."
Footer: "3-day forecast from Open-Meteo. Check conditions before you travel."
Still one Open-Meteo call per ~11 km cell; transient `ukfd_wx2_*` for 3 hours, stale copy 2 days, failure back-off 15 min, global pause 5 min.
The cache key changed (v2) so old km/h entries are never mixed in. Kill switch for the new lines: `UKFD_WX_EXTENDED_OFF`.
Tests: `scripts/qa/conditions-test.php` (uses a recorded real response, `scripts/qa/fixtures/open-meteo-leeds-20261128.json`; never calls the API).

**Open-Meteo terms (checked 28 Nov 2026).** The free API needs no key or sign-up and is allowed for non-commercial use with attribution
(CC BY 4.0, "Weather data by Open-Meteo.com"; the box keeps the "Open-Meteo" credit link). Limits: under 10,000 calls a day, 5,000 an hour, 600 a minute for free use.
We call at most once per cell per 3 hours.

**Item 11 (Damon's call, not a code change).** Open-Meteo's free tier is for non-commercial use. Everything Carp already has venue booking links and account sign-ups, and may later have ads or paid listings. Whether that already counts as commercial use (and so needs a paid Open-Meteo plan or a different provider) is Damon's decision. The theme is unchanged on this point until he decides.

## Tests (local test copy, php 8)
```
php -l <changed files>
cd scripts/qa
HTTP_HOST=127.0.0.1:8095 php plain-search-test.php   /path/to/local-wp
HTTP_HOST=127.0.0.1:8095 php conditions-test.php     /path/to/local-wp
HTTP_HOST=127.0.0.1:8095 php night-parity-test.php
HTTP_HOST=127.0.0.1:8095 php lx-search-test.php      /path/to/local-wp
```

## Live checklist (only after Damon says go)
1. Fresh backup, no more than 2 hours old, copied to Damon's PC and hash verified.
2. Upload the changed theme files (list in the PR), purge caches, typed verify: `/places/tags/night-fishing/` 301, the Leeds example search, a venue page weather box.
3. Data tidy-up script is separate and optional: dry run first, apply only with its gates.
4. Kill switches above are constants in `wp-config.php` if anything needs turning off fast.
