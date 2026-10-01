# Wales, Scotland & Northern Ireland: how many venues could the directory add?

Scoping only (29 Sep 2026, 02:25–02:50 BST). Nothing was added to the site. Working files are in `/workspace/launch/nations/`.

**How to read the numbers.** Figures marked **counted** come from a count I made from a source listed below. Figures marked **extrapolated** are scaled up from those counts, and the assumptions are stated next to them. Low/mid/high are scenarios, not confidence intervals. Plan on **mid**.

**Terms used in the tables**
- **Raw** = distinct candidate venues (a named water, or a club/river beat, as in England).
- **Eligible** = raw venues with a public route in (day ticket, open membership or council/state permit). Syndicates, members-only, closed, tidal and sea waters are removed.
- **Addable** = eligible venues whose official source (the venue's or club's own site, council, DAERA or a booking scheme run by the fishery) can be read, so they can go through the normal pipeline.
- **Manual** = eligible minus addable: no website, Facebook only, dead domain, blocked, CAPTCHA or TLS problems. This matches England's manual-work groups.

## Headline

| Nation | Raw candidates (low / mid / high) | Eligible | **Addable with official site** | Needing manual work | Of the addable: coarse/carp stillwater (mid) |
|---|---|---|---|---|---|
| Wales | 650 / 800 / 1,000 | 494 / 672 / 920 | **237 / 421 / 702** | 257 / 251 / 218 | 128 |
| Scotland | 563 / 969 / 1,664 | 428 / 814 / 1,531 | **82 / 365 / 1,110** | 346 / 449 / 421 | 56 |
| Northern Ireland | 108 / 136 / 180 | 103 / 129 / 173 | **86 / 113 / 149** | 17 / 16 / 24 | 29 DAERA coarse/mixed waters + a share of the non-DAERA ones |
| **All three** | 1,321 / 1,905 / 2,844 | 1,025 / 1,615 / 2,624 | **405 / 899 / 1,961** | 620 / 716 / 663 | ~215 |

**England sanity check.** England realised about 46% of eligible checklist names as live listings (see the benchmark below). Applying 46% to the mid eligible figures gives Wales ≈ 309, Scotland ≈ 374 and NI (non-DAERA part) ≈ 18, plus the ~90 DAERA waters. That supports the mid column. The high column assumes every site with a problem (TLS error, 403) can be read and every "no site found" gets a 50% rescue, so it is optimistic.

**Key point: most of the potential is game fishing.** About 70–80% of the mid addable figure is river beats, trout fisheries and lochs: Wales ~293 of 421, Scotland ~309 of 365, NI 61 of the 90 DAERA waters are game-only. On a coarse-led basis, the expansion is roughly **~130 venues in Wales, ~55 in Scotland and ~30–45 in NI** (mid). The rest belongs with the pending England river/trout back-fill. If that back-fill goes ahead, it would be efficient to run the nations' game waters with the same template.

## 1. England benchmark (counted, from existing files)

| Measure | Value | Source |
|---|---|---|
| Live English venues | 868 | brief |
| Rows in `manual-work-master.csv` | 1,677 | counted. 824 "No official website", 280+18+13 "Needs map pin" (already live), 191 site down, 174 blocks automated reading, 68 Facebook only, 63 CAPTCHA, 15 behind login |
| Rows in `venues-to-add-manually.csv` | 1,368 | counted. `no_website_other` 817, down 191, robots 171, facebook 67, captcha 63 |
| Candidate pool (live + unresolved manual, excluding the pin rows, which are already live) | ≈ 2,200 | derived. Live share ≈ 39%, no-website share ≈ 37% |
| Aggregator checklist, 20 counties (`coverage-summary.md`) | 1,932 names → 1,469 eligible (76%) → 671 in directory (**45.7% of eligible**) | counted by the earlier run |
| Agent throughput, 7 pass-2 counties (`status.txt`) | ~287 venues in ~142 agent-minutes, about 2 venues/minute including official fetches | derived from timestamps |

The 76% eligibility and ~46% realisation rates above are the calibration used below.

## 2. OpenStreetMap counts (counted: one Overpass query per nation plus England for calibration)

Query per nation: `nwr[leisure=fishing]`, `nwr[fishing]` and `nwr[sport=fishing]` inside `ISO3166-2=GB-xxx`, `out tags center`. Five queries in total, 20 seconds apart. Raw JSON is in `nations/osm/`.

| | Wales | Scotland | NI | England |
|---|---|---|---|---|
| All matched features | 126 | 93 | 106 | 2,450 |
| `leisure=fishing` | 68 (31 named) | 67 (49 named) | 90 (13 named) | 1,212 (492 named) |
| Stillwater-tagged (lake/pond/reservoir, or leisure=fishing named like a stillwater) | 51 | 37 | 19 | 1,022 |
| River/stream-tagged (waterway=river/stream, or named like a river) | 28 | 2 | 1 | 418 |
| Canal | 1 | 0 | 0 | 293 |
| `fishing=private/no/members_only` | 40 | 14 | 7 | 777 |

**OSM is not usable for extrapolation here.** England has ~1.8 real candidates per OSM `leisure=fishing` feature. The same ratio would give Wales ≈ 120, Scotland ≈ 120 and NI ≈ 160. That is far below what the official lists show (656 Welsh freshwater listings on Fishing in Wales; 89 DAERA waters in NI alone; 13 beats listed on the Nith alone). Fishing is badly under-mapped outside England, especially in Scotland (2 river features for the whole country). I've kept the counts for the record but did not use them for extrapolation.

## 3. Official national lists (used for counts only)

| List | Count | Notes |
|---|---|---|
| **Fishing in Wales** (fishingwales.net, run by the Angling Trust; robots allows all). WordPress REST `fishing-locations` | **932 listings**: 276 sea-only, **656 freshwater** (200 coarse-only, 75 coarse+game, 380 game-only, 1 coarse+sea) | counted. Keyword split of freshwater titles: coarse-only = 126 still / 31 river / 11 canal / 32 club-level; game-only = 214 river / 119 still / 46 club-level. Some listings are English border waters (e.g. Capenhurst, Garway, Symonds Yat), and some are one club covering many waters. |
| Fishing in Wales: website field on a random sample of 60 freshwater listings | 30 own site (50%), 6 Fishing Passport (10%), 7 Facebook (12%), 17 none (28%) | counted from the listing field; liveness not checked |
| **DAERA Public Angling Estate** county pages (daera-ni.gov.uk) | **72 PAE pages + 18 "managed" entries = 90** (DAERA states 65 PAE + 24 managed = 89 waters) | counted. By county: Antrim 26, Down 21, Fermanagh 15, Tyrone 14, Armagh 10, Derry/Londonderry 4 (the Fermanagh managed page returns 404). By species/permit text: 61 game-only, 28 coarse+game, 1 coarse-only. 67 still, 23 river/canal. |
| DAERA open data (opendatani CSV) | not used | returned 403 to the box |
| **Loughs Agency** (Foyle & Carlingford) | 10 named waters/clubs found (Carlingford: Camlough, Bessbrook Pond, Newry Canal, Donaghaguy, Drumlough, McCourts Lake; Foyle clubs: Faughan, Omagh, Sion Mills, Derg Valley) | counted from the Loughs Agency regulations PDF and search. No full list found. |
| **Fermanagh Lakelands** (council tourism) "Where to fish" | 12 entries, all DAERA waters except Upper Lough MacNean (free fishery) | counted. Overlaps with DAERA. |
| **Scottish Canals** | Forth & Clyde and Union: SFCA season ticket (£8 adult). Caledonian: man-made sections need no permit for non-migratory fish. Crinan and Monkland not checked. | official pages. Stretches not counted. |
| **Fisheries Management Scotland** | 39 DSFBs + River Tweed Commission (fms.scot) | counted. The FMS "fisheries" directory (fisheries.asfb.org.uk) returned HTTP 500 / DNS failure, so it was not used. |
| **Nith DSFB** beats page (river-nith.com) | 13 beats listed: 10 public, 3 private/syndicate. 6 with website, 3 FishPal, 5 with neither | counted. Used as the per-district river benchmark. |
| **Canal & River Trust in Wales** | Llangollen, Montgomery, Mon & Brec and Swansea canals (partly) | not counted by length. Included inside the Wales coarse share. |

## 4. Sample areas (counted)

Six areas, two per nation. I built candidate lists from official pages and web search. Two aggregators were used **as name checklists only**, as in England: fishingguidewales.co.uk for Carmarthenshire/Wrexham and gilledit.com for Fife. Every URL was checked once from the box (robots.txt respected, no Facebook fetched). Full list: `nations/samples/sample-candidates.csv` (159 rows). NI rows exclude the DAERA waters, which are counted in §3 (Antrim has 26 DAERA waters, Fermanagh 15).

| Area | Type | Candidates found | Excluded (members-only/closed) | Public route | Official site OK | Site problem (dead/TLS/403/404/robots) | Facebook only | No site found |
|---|---|---|---|---|---|---|---|---|
| Carmarthenshire | coarse | 18 | 0 | 18 | 7 | 4 | 1 | 6 |
| Carmarthenshire | trout/loch | 4 | 0 | 4 | 2 | 2 | 0 | 0 |
| Carmarthenshire | river | 31 | 0 | 31 | 17 | 2 | 3 | 9 |
| Wrexham | coarse | 20 | 2 | 18 | 5 | 3 | 4 | 6 |
| Wrexham | trout/loch | 2 | 0 | 2 | 1 | 0 | 0 | 1 |
| Wrexham | river | 17 | 5 | 12 | 8 | 0 | 0 | 4 |
| Fife | coarse | 8 | 0 | 8 | 1 | 1 | 0 | 6 |
| Fife | trout/loch | 8 | 0 | 8 | 3 | 1 | 0 | 4 |
| Dumfries & Galloway | coarse | 8 | 0 | 8 | 3 | 0 | 0 | 5 |
| Dumfries & Galloway | trout/loch | 18 | 0 | 18 | 3 | 6 | 1 | 8 |
| Dumfries & Galloway | river | 18 | 3 | 15 | 2 | 5 | 0 | 8 |
| Antrim | coarse | 2 | 0 | 2 | 2 | 0 | 0 | 0 |
| Antrim | trout/loch | 2 | 0 | 2 | 1 | 0 | 0 | 1 |
| Antrim | river | 2 | 0 | 2 | 2 | 0 | 0 | 0 |
| Fermanagh | trout/loch | 1 | 0 | 1 | 0 | 0 | 0 | 1 |
**What the samples show**
- Wales: 85 public-route candidates in 2 of 22 authorities. **47% have an official site that loads.** Rivers do best (58%) because one club website covers many beats. Coarse stillwaters are weakest (33%), with more Facebook-only venues and dead domains, much like England.
- Scotland: 57 public candidates. Only **21% loaded cleanly**. Six Scottish club/estate sites (DGAA, NSDAA, Friars Carse and others) failed TLS from the box, although WebFetch could read DGAA and NSDAA. Many trout fisheries and river beats sell only through FishPal or a tackle shop.
- NI: 7 non-DAERA candidates, 5 with an official site (tiny sample).
- **Blank rescue check.** For 8 randomly chosen "no site found" rows I ran a targeted search. 4 turned out to have an official site (Greenhill, Glenquicken, Green Frog, Llandysul AA's teififishing.com) and 4 did not (Parkview, Lomond Hills, Alderneuk (Facebook only), Kilgad). The mid scenario therefore treats 50% of "no site found" as addable.
- The D&G sample is **incomplete by design**. The River Annan's beats (sold through fishannan.co.uk) and the Esk, Urr, Dee/Ken, Fleet and Luce beats were not enumerated. That feeds into the river extrapolation below.

## 5. Extrapolation per nation (extrapolated; assumptions stated)

Rates applied to eligible venues, by type, from the samples: low = official site loads; mid = loads + 50% of "no site"; high = mid + all problem sites. Eligibility share: low 76% (England checklist), mid 84%, high 92% (Wales sample 85/92).

### Wales

Raw total: **low 650** (the sample scaled by land area: 92 candidates over 13.8% of Wales ≈ 665; also ≈ Fishing in Wales' 656 freshwater listings), **mid 800**, **high 1,000** (sample scaled by authority count: 92 ÷ 2 × 22 ≈ 1,012). Type split: coarse 38%, trout stillwater 12%, river 50%. This blends the sample (42/7/51) with Fishing in Wales (coarse-led ~41%, game-only still 18%).

| Type | Raw | Eligible | Addable (official site) | Manual | Addable rate L/M/H |
|---|---|---|---|---|---|
| Coarse/carp stillwater, council, canal | 247 / 304 / 380 | 188 / 255 / 350 | 63 / 128 / 243 | 125 / 127 / 107 | 33% / 50% / 69% |
| Trout stillwater | 78 / 96 / 120 | 59 / 81 / 110 | 30 / 47 / 101 | 29 / 34 / 9 | 50% / 58% / 92% (n=6) |
| River beats / club river waters | 325 / 400 / 500 | 247 / 336 / 460 | 144 / 246 / 358 | 103 / 90 / 102 | 58% / 73% / 78% |
| **Total** | **650 / 800 / 1,000** | **494 / 672 / 920** | **237 / 421 / 702** | **257 / 251 / 218** | |

### Scotland

- **Coarse** (stillwater, coarse lochs, canals). The samples have 8 coarse venues in each of Fife and D&G, both large lowland authorities. Assumption: the other 22 lowland/central/southern authorities average 2 / 4 / 6 each, the 8 northern/island authorities add 0 / 4 / 8 in total, and canal venues add 3 / 5 / 8. That gives **63 / 113 / 164**.
- **Trout stillwaters and lochs.** The samples have 26 in 2 authorities. Low = scaled by area (26 ÷ 10% of land) ≈ 260. Mid = scaled by authority count (26 ÷ 2 × 32) ≈ 416. High = 700, allowing for Highland/Argyll/Perthshire hill-loch density that the samples don't capture. Club tickets covering many hill lochs count as one venue.
- **River beats.** 40 salmon districts (39 DSFBs + Tweed) × public beats per district. The Nith has 11 public (10 on the DSFB page + Mid Nithsdale AA). Low 6 per district (smaller districts) = 240; mid 11 = 440; high 20 = 800. The Tay, Tweed, Spey and Dee each have far more beats, so high could still be an undercount if every estate beat is listed separately.

| Type | Raw | Eligible | Addable | Manual | Addable rate L/M/H |
|---|---|---|---|---|---|
| Coarse/carp stillwater, coarse lochs, canals | 63 / 113 / 164 | 48 / 95 / 151 | 12 / 56 / 99 | 36 / 39 / 52 | 25% / 59% / 66% (n=16) |
| Trout stillwaters & lochs | 260 / 416 / 700 | 198 / 349 / 644 | 46 / 161 / 471 | 152 / 188 / 173 | 23% / 46% / 73% |
| River beats | 240 / 440 / 800 | 182 / 370 / 736 | 24 / 148 / 540 | 158 / 222 / 196 | 13% / 40% / 73% (n=15) |
| **Total** | **563 / 969 / 1,664** | **428 / 814 / 1,531** | **82 / 365 / 1,110** | **346 / 449 / 421** | |

Scotland's range is the widest, because its base samples are small and there's no usable national list. Its low addable figure is very low because so many sites failed from the box. Many river beats are sold only through FishPal (an aggregator/booking platform), which the rules don't allow as a source. The "booking-app only" decision from England applies here at scale.

### Northern Ireland

- **DAERA waters: 89–90 (counted), all eligible.** Each has an official DAERA page with rules, species, season and the permit route, so they are addable from an official source. Low assumes 10% need a manual fix. They will mostly need **map pins**, as the pages give locations rather than postcodes (same pattern as England's "Needs map pin" group). Split: 29 coarse or mixed, 61 game-only.
- **Non-DAERA waters.** Low **19** = counted names (9 found in samples and in passing, including Mill Lodge and Polehill in Co. Down, plus 10 Loughs Agency names). Mid **46** = Antrim's extras-to-DAERA ratio (6 of 26 = 0.23) × 90 ≈ 21, + 10 Loughs Agency, + 15 assumed commercial/club fisheries in Down, Armagh and Tyrone (not sampled). High **90** = mid doubled (assumption). Addable rate: 45% / 60% / 71% (the sample is 5 of 7, which is tiny, so it's pulled towards Wales' figures).

| Type | Raw | Eligible | Addable | Manual |
|---|---|---|---|---|
| DAERA PAE + managed: coarse or mixed | 29 | 29 | 26 / 29 / 29 | 3 / 0 / 0 (+ pins) |
| DAERA PAE + managed: game only | 60 / 61 / 61 | 60 / 61 / 61 | 54 / 61 / 61 | 6 / 0 / 0 (+ pins) |
| Non-DAERA: clubs, private fisheries, Loughs Agency area | 19 / 46 / 90 | 14 / 39 / 83 | 6 / 23 / 59 | 8 / 16 / 24 |
| **Total** | **108 / 136 / 180** | **103 / 129 / 173** | **86 / 113 / 149** | **17 / 16 / 24** |

NI is the cheapest nation by far: one official source covers two-thirds of it, and those 90 DAERA pages are already cached in `nations/daera/w/`.

## 6. Licence differences (checked on official sites)

| Nation | Rod licence | Permission | Directory implications |
|---|---|---|---|
| **Wales** | Same EA/NRW rod licence as England, required from age 13 (13–16 free but must register). Bought on GOV.UK. It also covers the Border Esk region of Scotland. (NRW "Buy a fishing rod licence"; GOV.UK "When you need a licence") | Owner's/club's permission (day ticket or membership); NRW angling byelaws apply | The existing licence text works; link to NRW byelaws instead of EA. Many venues have Welsh names, so expect bilingual names. |
| **Scotland** | **No rod licence** (gov.scot "Recreational fishing"; GOV.UK Scotland/NI page). Exception: the Border Esk needs the EA/NRW licence. | Permit or written permission from the owner of the fishing rights. Under the **14 protection orders**, fishing without permission is a criminal offence. **No salmon fishing on Sundays.** Brown trout close season 7 Oct–14 Mar. No close season for coarse fish. | Needs a nation-aware licence field ("No licence needed; permit required"), a Sunday salmon note on river beats, and a Border Esk exception. |
| **Northern Ireland** | **DAERA rod licence** (age 12+ in the DAERA area) or **Loughs Agency licence** (all ages in Foyle/Carlingford); a £1 endorsement covers both (nidirect). A GB licence is **not valid** (Antrim & Newtownabbey council page). | Licence **plus** permit or day ticket. The DAERA permit covers PAE waters; club tickets for managed waters. | Separate licence text, split by area; a separate DAERA coarse/game permit field. |

## 7. Effort estimate (extrapolated from English throughput; assumptions labelled)

| Step | Wales | Scotland | NI |
|---|---|---|---|
| One-off setup: nation/region taxonomy, licence logic, pinning lochs/beats without postcodes | 2–4 h shared across all three nations | | |
| Agent research (checklist + official fetch + import). England ran 10–35 agent-minutes per county at ~2 venues/min. | 22 authorities × 15–35 min ≈ **6–13 h** | 32 authorities × 20–45 min ≈ **11–24 h** (beat-level rivers are the heavy part) | DAERA parse + pins ≈ **2–3 h**; extras ≈ 2–4 h; total **4–7 h** |
| Manual work for Damon. Assumption: 5–10 min per item (England-style no-website / Facebook / blocked checks). | 251 items (mid) ≈ **21–42 h** | 449 items (mid) ≈ **37–75 h** | 16 items + ~90 pin checks at ~2 min ≈ **4–6 h** |
| **Coarse-only first pass** (if the river/trout back-fill stays deferred) | ~255 eligible → ~128 addable; agent ≈ 3–5 h | ~95 eligible → ~56 addable; agent ≈ 2–4 h | ~29 DAERA coarse/mixed waters + ~10–20 extras; agent ≈ 2 h |

Suggested order: **NI first** (best yield per hour, official-list driven), then **Wales coarse** (Fishing in Wales gives a ready checklist), then Wales and Scotland game waters together with the England river/trout back-fill.

## 8. Caveats

1. **The samples are small and hand-built** (159 rows, about 1 hour of searching). Some per-type rates rest on n = 6–16. The Scotland and NI extras figures are the least certain.
2. **Site status was checked from the box only.** TLS failures and 403s (10 + 6 hosts) may load in a browser. WebFetch could read DGAA and NSDAA, for example. Five domains don't resolve at all (e.g. trappfishery.co.uk, claystouringandleisurepark.com), i.e. dead, like England's "site down". Liveness was a single request; page contents weren't checked for postcode, price or rules, so "addable" is an upper bound on what imports cleanly.
3. **Aggregators were used as name checklists only** (fishingguidewales.co.uk, gilledit.com), as in England. Scotland Starts Here (South of Scotland tourism body) and a Newton Stewart tackle-shop page were also used as name sources. None of them are acceptable as data sources for listings.
4. **FishPal / booking platforms.** Many Scottish river beats (and some Welsh ones) sell tickets only through FishPal or similar. They count as eligible here but need the same "booking-app only" decision as in England. If they're excluded, Scotland's river addable figure drops sharply towards the low column. The **Fishing Passport** (Wye & Usk Foundation, a charity-run scheme for the fisheries it lists) was treated as an official route. Please confirm you're happy with that.
5. **Unit of a venue.** A club with one ticket for 10 hill lochs, or an estate with 4 beats, can be 1 venue or 10. England mostly used named waters/stretches. Raw figures here follow the source's own granularity, so Scotland river figures could swing ±50% depending on this choice.
6. **Border overlap.** Fishing in Wales includes some English border waters, and the Wrexham sample includes Dee beats listed by English clubs (Warrington AA, PAAS). There's a small risk of double-counting against the English directory.
7. **Currency.** Checklist data can be stale. For example, the Carmarthenshire council ponds listed on fishingguidewales may no longer be let, and Sandy Water Park is confirmed "no fishing" by the council's Coastal Park page. Eligibility shares (76–92%) are meant to absorb this, but council-pond counts may be optimistic.
8. **Not checked:** NRW's own fishing pages beyond the licence page, the Scottish Canals Crinan/Monkland rules, per-length CRT fishery lists in Wales, and the full Loughs Agency water list.

## Sources

- Overpass API (overpass-api.de), one query per nation + England, 29 Sep 2026 ~02:30 BST (data timestamp 2026-09-29T01:25Z = 02:25 BST).
- fishingwales.net: `/wp-json/wp/v2/fishing-locations` (932), `/how-fishing-works/`, sample listing pages.
- daera-ni.gov.uk: `/topics/daera-public-angling-estate-and-managed-waters-angling`, `/topics/fisheries-county-{antrim,armagh,derrylondonderry,down,fermanagh,tyrone}`, `/articles/managed-fisheries-county-*`, 90 water pages; `/articles/inland-fisheries-what-we-do` (65 + 24).
- nidirect.gov.uk: angling rod licences explained; endorsements. elicence.loughs-agency.org: Advice and Regulations PDF.
- antrimandnewtownabbey.gov.uk: visitor/activities/angling (Mossley Mill). fermanaghlakelands.com: where-to-fish-fermanagh.
- naturalresources.wales: buy-a-fishing-rod-licence. gov.uk/fishing-licences.
- gov.scot: policies/salmon-and-recreational-fisheries/recreational-fishing. fms.scot: about-district-salmon-fishery-boards.
- scottishcanals.co.uk: fishing on the Forth & Clyde and Union canals; fishing on the Caledonian Canal. sfca.co.uk membership.
- river-nith.com: fishing-beats-and-contacts. riverannan.org/fishing. dgaa.org.uk/visitors. nsdaa.co.uk/day-tickets.
- Venue and club sites as listed in `nations/samples/sample-candidates.csv`: pembreycountrypark.wales, springwaterlakes.com, sylenlakesfishery.co.uk, garnffrwdpark.com, llandeiloangling.co.uk, llandoveryaa.co.uk, teififishing.com, commonwoodleisure.com, wrexham.gov.uk (Moss Valley), lochoremeadows.org, standrewsanglingclub.co.uk, edenspringscountrypark.com, castlelochfishery.co.uk, broomfisheries.co.uk, greenhillfishery.com, glenquickentroutfishery.co.uk, thegreenfrogmoffat.co.uk, straidfishery.com, sixmilewater.co.uk, randalstownanglingclub.com and others.
- Name checklists only: fishingguidewales.co.uk (Carmarthenshire, Wrexham), gilledit.com (Fife), scotlandstartshere.com (coarse and stillwater trout pages), gallowayangling.co.uk.

## Files

- `nations/osm/GB-{WLS,SCT,NIR,ENG}.json`: Overpass results
- `nations/fiw/loc*.json`, `sample60-web.json`: Fishing in Wales listings and website sample
- `nations/daera/`: DAERA county, managed and water pages; `classified.json`
- `nations/samples/sample-candidates.csv`, `sample-stats.json`, `area-table.md`: sample areas
- `nations/estimate.py`, `estimate.json`: the extrapolation arithmetic (edit the assumptions and re-run)
