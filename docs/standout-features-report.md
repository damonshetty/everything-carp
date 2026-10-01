# Everything Carp – five features to make the site stand out

*Prepared for Damon, 29 September 2026. Prices checked on official sites on that date (USD prices are before VAT and currency conversion; GeoDirectory add-ons are yearly licences). Estimates assume one developer familiar with WordPress.*

## At a glance

| # | Feature | Cost | Effort | Suggested order |
|---|---|---|---|---|
| a | "Report a change" button + moderation | **£0** (built into GeoDirectory) | 0.5–1 day | **1st** |
| b | Sharper search, "search this area", cleaner URLs | $0–$98/yr (Location Manager + Advanced Search) | 2–4 days | **3rd** |
| c | Monthly automatic checks of venue websites | £0 self-hosted, or $8.99/mo hosted | 2–3 days + ~1 h/month reviewing | **4th** |
| d | Wales, Scotland, NI + river/trout back-fill | £0 in software; mostly research time | 4–8 weeks of data work | **5th (ongoing)** |
| e | Photos (with permission), reviews, favourites | £0 core; $49–$98/yr for review photos / owner claims | 1–3 days | **2nd** (reviews + favourites), photos later |

Why these matter: anglers mostly want to know **is it open, what does it cost, what can I catch, and how do I get there** – and they want to trust the answer. The site already shows the official source and a "last checked" date on every venue. These five features build on that: keep data fresh, make it easy to find, and let anglers and owners help.

**About competitors.** From their public pages: **Fisheries.co.uk** describes itself as a guide to UK fisheries covering coarse, carp and game; the **Angling Trust's Get Fishing** site helps newcomers find places to fish; **FishPal** focuses on salmon, trout and grayling permits and river information (strong in Scotland). We have not audited every feature they offer, so the points below are about what we can do well, not claims about their gaps. Our clear edge is **named official sources and last-checked dates on every listing** – few directories show this.

---

## (a) "Report a change" button on every venue

**What it is.** A button on each venue page: *"Price changed? Closed? Tell us."* The angler picks a reason (Price changed, Venue closed, Wrong details, Other), adds a note and, ideally, a link. Damon gets an email; the report waits in a list for approval.

**Why it helps.** Stops wasted journeys, keeps prices current, and shows visitors that the site is maintained. Every report is a free data check.

**How we'd build it.**
- GeoDirectory already includes a **Report Post** feature (block/widget + admin list + admin email). We'd add fishing-specific reasons ("Price changed", "Venue closed", "Rules changed") using its built-in filter, and label the button "Report a change".
- Moderation: open the report → check the venue's official website → update the listing and its "last checked" date → mark the report done. GeoDirectory also supports a **"closed" status** with a notice on the page, so closed venues can stay visible (useful for search) but clearly marked.
- A short child-theme/mu-plugin snippet only – no new plugin.

**Effort / cost.** 0.5–1 day. £0.
**Risks.** Spam or competitor mischief – mitigate with a hidden honeypot field, rate limiting, and never changing data without checking the official source. Check whether guest reports require login (decide which you want).

---

## (b) Sharper search: "search this area", better keyword matching, cleaner URLs

**What it is.**
- **Search this area:** pan the map, press a button, results update for what's on screen.
- **Better matching:** "carp lake near Leeds", "trout", "night fishing" find the right venues; autocomplete as you type.
- **Cleaner URLs and location pages:** e.g. `/fishing/england/kent/` with its own intro text, instead of query strings.

**Why it helps.** Anglers search by area and by species. Location pages ("Carp fishing in Kent") are what people type into Google, so they help new visitors find the site.

**How we'd build it.**
- **GeoDirectory Location Manager** – $49/yr single site ($69 for 2–5 sites, $99 unlimited). Adds country/region/city pages with their own text, a location switcher, "near me" permalinks and location sitemaps. https://wpgeodirectory.com/downloads/location-manager/
- **GeoDirectory Advanced Search** – $49/yr single site. Autocomplete on "Search for" and "Near", radius search and filters by any custom field (species, day ticket, night fishing, disabled access). https://wpgeodirectory.com/downloads/advanced-search-add-on/
- **Search this area:** a small custom script on the existing Leaflet/OSM map that re-runs the search for the visible map bounds (not something we found in GeoDirectory core – confirm against the add-ons before building).
- Alternative: **GeoDirectory membership** (all add-ons) was listed at $139/yr for one site / $229 unlimited, with an autumn discount code at the time of checking. Worth it if you buy three or more add-ons. https://wpgeodirectory.com/membership/

**Effort / cost.** 2–4 days. $98/yr for the two add-ons (≈£75–80 + VAT), or the membership.
**Risks.** Location Manager changes URLs – needs **301 redirects** and coordination with the SEO work in progress; best done **before** launch or with care after. Test with the full 1,200 venues for speed.

---

## (c) Monthly automated checks of venue websites

**What it is.** Once a month a script visits each venue's official source page, compares it with last month, and produces a short list: *"12 pages changed, 3 not responding, 1 now says 'closed'."* A person then checks those venues and updates them. **Nothing changes on the site automatically.**

**Why it helps.** Keeps 1,200+ listings fresh with a few hours a month, and lets us keep "last checked" dates honest. This is the hardest thing for any directory to do by hand.

**How we'd build it.**
- **Free option:** a WP-CLI command run by cron on the server: fetch each source URL politely (one request every few seconds, respecting robots.txt), strip the page to text, store a fingerprint, flag big changes, dead links (404/timeouts) and words like "closed", "sold", "price", "£". Results go into an admin report and an email to Damon.
- **Hosted option:** **changedetection.io** – $8.99/mo, up to 5,000 URLs, email alerts; or self-host the same open-source tool free on a VPS. https://changedetection.io/
- Pages that are Facebook-only or behind logins are skipped and flagged for manual checking.

**Effort / cost.** 2–3 days to build; ~1 hour a month to review. £0 (self-hosted) or ~$108/yr (hosted).
**Risks.** False alarms from cookie banners or dates on pages (filter these out); some sites block bots; shared hosting may limit long cron jobs (run in batches). Keep requests polite and identify the bot honestly.

---

## (d) Wales, Scotland and Northern Ireland, plus river/trout back-fill

**What it is.** Add venues in the other three nations, and go back through the English counties already done to add river and trout waters. Today the site has 846 venues: 659 tagged Coarse Fishery, 300 Club Water, 82 Trout Fishery and only 35 River Fishing – so rivers and trout are the clearest gap.

**Why it helps.** "UK" in the name should mean the whole UK. Rivers and trout fisheries are a large part of angling that many coarse-focused directories cover thinly. More venues = more search visibility.

**How we'd build it.**
- Same process as now: official venue and club websites only, source + last-checked date on each listing.
- Show the right licence note per nation: England – Environment Agency rod licence; Wales – check Natural Resources Wales; Scotland – generally no rod licence but a permit/permission is needed (salmon has its own rules); Northern Ireland – DAERA licence, or Loughs Agency in the Foyle and Carlingford areas. (Wording to be checked against official sites before publishing.)
- Location Manager (b) makes nation/region pages tidy. No other software needed.

**Effort / cost.** Roughly 4–8 weeks of research and data entry for a first pass (depends on how many clubs publish usable websites). £0 in software.
**Risks.** Club waters in Scotland/Wales often have limited web info – list only what's published. Keep quality consistent rather than chasing numbers.

---

## (e) Venue photos, angler reviews and save-to-favourites

**What it is.**
- **Photos:** added by venue owners (or anglers) who own them or have permission – never copied from other websites or social media.
- **Reviews:** star rating plus text from anglers (already running; can add ratings for e.g. facilities, stocking, value).
- **Favourites:** a heart button to save venues to a personal list.

**Why it helps.** Photos answer "what's it like?" at a glance; reviews add honest first-hand detail; favourites bring people back. Owner photos also give owners a reason to engage and keep details current.

**How we'd build it.**
- **Favourites:** built into GeoDirectory core (favourite button block). Needs visitor accounts, so user registration must be switched on (currently off). £0.
- **Photos by owners:** GeoDirectory core already supports listing images. The **Claim Listings** add-on ($49/yr) lets verified owners take over and edit their listing, including photos, with a "Verified" badge. https://wpgeodirectory.com/downloads/claim-listings/
- **Richer reviews with angler photos:** **MultiRatings and Reviews** add-on ($49/yr) – multiple rating categories, image uploads with reviews, owner replies. https://wpgeodirectory.com/downloads/multiratings-and-reviews/
- A permission tick-box on every upload: *"I took this photo or have permission to use it."* All uploads moderated.

**Effort / cost.** Favourites 0.5 day (£0). Claim + photo flow 1–2 days ($49/yr). Multi-rating reviews 1 day ($49/yr).
**Risks.** Copyright complaints (handled by the permission tick-box, moderation and the takedown process in the Terms); people in photos (ask owners to avoid identifiable people or confirm consent); fake reviews (moderate, one review per account, owners can reply). Update the Privacy Policy if accounts and uploads are added.

---

## Suggested order

1. **(a) Report a change** – free, quick, builds trust from day one.
2. **(e) Favourites + review improvements** – free core features; photos once owner claims are set up.
3. **(b) Location Manager + Advanced Search** – ideally just before launch to avoid changing URLs later; coordinate with the SEO work.
4. **(c) Monthly automated checks** – once hosting is chosen (a VPS or host with reliable cron makes this easier).
5. **(d) Wales, Scotland, NI + river/trout back-fill** – ongoing data work, county by county.

## Decisions for Damon

- Buy Location Manager + Advanced Search ($98/yr) or the full membership ($139/yr single site at time of checking)?
- Switch on visitor registration (needed for favourites, and currently the Add a venue form requires login while registration is off)?
- Free self-hosted website checks, or changedetection.io at $8.99/mo?
- Which nation to expand into first?
