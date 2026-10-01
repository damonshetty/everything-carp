# Design build checklist (from Fishing Site Reviewer rounds 1-2, 28 Sep 2026)
Mockups: /workspace/header-mockups/ (v2 = G/H/I-*-v2.png; v3 in progress). Build on the live WordPress site to match the approved mockups.

## Map
- [x] Listings: map shows ALL results of the current search (not just one page), with marker clustering (Leaflet.markercluster); spiderfy close pins. — (listings build 28 Sep)
- [x] Desktop listings: map column sticky (position: sticky; top:16px; height: calc(100vh - 32px)). — (listings build 28 Sep)
- [x] Pins numbered to match numbered result cards; hover card highlights pin, click pin scrolls to card; legend as a small "Key" button. — (listings build 28 Sep)
- [x] Mobile listings: List/Map toggle button; map mode fills screen below search/filter bar (calc(100dvh - header)); button must not cover content. — (listings build 28 Sep)
- [x] Venue map: main venue pin larger and distinct from numbered nearby pins; offset overlaps. — (venue build 28 Sep): large green fish pin, numbered nearby pins moved aside with a leader line when they overlap
- [ ] Map moves update list ("search this area") - check what free GeoDirectory can do vs paid add-ons.
- [x] OSM tiles over https (mu-plugin fishdir-osm-https.php done); attribution "Map data © OpenStreetMap contributors".

## Listings / cards
- [x] Small venue-type icon on cards, no repeated illustration. — (listings build 28 Sep)
- [x] Hide empty fields on cards; no-price cards say "Prices: see venue website". — (listings build 28 Sep)
- [x] Club/members-only: "Members only - see club for permits" (+ fee if stored). — (listings build 28 Sep)
- [x] Canals/rivers: no "Lakes" count; show stretch length if stored. — (listings build 28 Sep)
- [x] Whole card clickable + "View venue" link. — (listings build 28 Sep)
- [x] Mobile "Filters (n)" button; "Near me" first / "Use my location". — (listings build 28 Sep)
- [x] Numbered crawlable pagination only (?page=2); optional JS enhancement updating URL. — (listings build 28 Sep): /page/2/ links
- [x] 2-3 sentence factual intro built from data (count, cheapest day ticket, night fishing count). — (listings build 28 Sep)

## Venue page
- [x] Key facts beside title (desktop) / right after title (mobile); 120px banner strip. — (venue build 28 Sep)
- [x] Summary strip e.g. "Day from £8 · Night £25 (24h) · 6 lakes · Gates 7am-7pm · Walk-up" from stored data only. — (venue build 28 Sep): booking method shown as a chip instead of repeated in the strip
- [x] Tags: type, booking method, night fishing only (no duplicates); species comma-separated in Key facts. — (venue build 28 Sep): species from species_tags
- [x] Price table (rods x price, concessions, overnight) + collapsed "Full price details". — (venue build 28 Sep): rows from the numeric price fields (day/rods, half day, concession, guest, night, season, membership, joining fee); price notes under "Full price details"
- [x] Empty fields collapsed: "Not yet listed: ... Know these? Report a change." — (venue build 28 Sep): "Not yet listed" line built; "Know these? Report a change" link added 29 Sep 2026 (/report-a-change/?venue=ID)
- [x] "Last checked · Source · Report a change" under H1 and in Key facts. — (venue build 28 Sep): shown under H1 and in Key facts; "Report a change" link added 29 Sep 2026 (inc/reports.php)
- [x] Pin caption: "Pin shows the postcode area, not the exact entrance." where pin is postcode/OSM approximate. — (venue build 28 Sep): postcode pins; OSM-approximate pins say "Pin position is approximate."
- [x] Mobile sticky Call / Directions / Website bar + page bottom padding equal to bar height. — (venue build 28 Sep)
- [x] Clickable official website link (currently plain text). — (venue build 28 Sep)
- [x] Capitalised rule bullets. — (venue build 28 Sep)
- [x] Price/notes formatter: add £ to bare amounts, readable sentences, no new facts (rules in header-mockups/pages/). — (venue build 28 Sep): PHP port inc/notes.php, identical output to format_notes.py on all 2,169 notes; 784 unsafe ones shown as stored

## Homepage
- [ ] Painted day hero with bobble-hat mascot (one carp only), soft gradient behind text only.
- [ ] Big search + "Near me" first + chips Carp / Day ticket / Trout / Night fishing.
- [ ] Browse by type cards with real counts (confirm count definitions for Carp and Day tickets).
- [ ] Map section with top counties; night fishing section with night banner.
- [ ] "Recently updated" with dates, mixed types.
- [ ] County and town link lists above footer.
- [ ] Footer: "Venue details come from each venue's official website or club. Each venue shows the date it was last checked."

## Everywhere
- [ ] Header: mascot logo + "Everything Carp", same nav pill style on all pages.
- [ ] Muted text #5f6658 or darker (AA).
- [ ] Images WebP, logo 96px (<15 KB), lazy-load below fold; hi-res (2x) banner renders needed.
- [ ] Wording plain, no filler adjectives.

## SEO
- [x] Venue titles e.g. "Bank End Fisheries, Finningley | Day ticket £8, night fishing | Everything Carp". — (venue build 28 Sep)
- [x] JSON-LD LocalBusiness/SportsActivityLocation (address, geo, telephone, url, openingHours, priceRange) + BreadcrumbList; homepage WebSite + SearchAction. — (venue build 28 Sep): SportsActivityLocation with address, geo, telephone, url, sameAs, priceRange + BreadcrumbList; openingHours left out (hours are free text, not structured)
- [ ] Breadcrumb levels are real pages (Venues > County > Venue); static "Carp near [town]" pages linked from county pages (needs Location Manager decision).

## Round 3 additions
- [ ] Spread overlapping pins (spiderfy) on homepage map too.
- [ ] Real canal/river detection: Grand Union Canal (Newington) is stored as Club Water; running-water venues need a proper flag, not name matching.
- [ ] Notes formatter (header-mockups/pages/format_notes.py): 1,338 of 2,122 notes formatted safely; 784 left as stored because money vs other numbers is unclear (list in format_notes_report.txt). Needs a structured clean-up pass or manual review before use site-wide.

## Round 3 verdict: READY TO BUILD. Check during build:
- [ ] Hero/banners WebP/AVIF with srcset (1280 + 2560 desktop, ~800 mobile); mascot under ~60 KB.
- [x] Unique page titles + meta descriptions (e.g. "Carp fishing near Coventry: 42 venues within 25 miles"). — (listings build 28 Sep)
- [x] JSON-LD on venue pages (address, geo, telephone, url, openingHours) + BreadcrumbList on home, listings, venue. — (venue build 28 Sep): openingHours not included (free text)
- [x] Crawlable ?page=2 pagination links. — (listings build 28 Sep)
- [ ] Real OSM tiles with clustering + spiderfy; no placeholder labels or "Design mockup" line.
- [ ] Accessibility pass: keyboard access to Key button and map, focus styles on filters and pins.
- [x] No lakes count for canals/rivers (verify on Grand Union Canal). — (venue build 28 Sep): verified on Grand Union Canal, Milton Keynes and River Kennet
- [ ] Send reviewer the staging URL/screens for a live-build review (desktop + 390px).
