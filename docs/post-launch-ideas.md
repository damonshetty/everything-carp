
- Possible later (Damon, 29 Sep): scan all venue websites for Swimbooker, GoCatch or Clubmate booking links (official links only) to add more Book online buttons. On hold.

## Claim this listing: owner details form (noted 29 Sep 2026, Damon's request)
When "Claim this listing" is built (just before emailing fisheries after launch), the claim/owner update form should let owners add per-lake detail we can't get from websites:
- Per lake: size (acres), number of pegs/swims, max depth, species and biggest fish (with a "verified by owner" note).
- Lake type: gravel pit, commercial pond, estate/farm lake, reservoir, clay pit/quarry, natural lake.
- Feature checkboxes per lake: gravel bars, islands, reeds, lily pads, margins (fish close in), silt, weed beds, snags, plateaus, deep water close in.
- Swim map upload (image/PDF), plus optional notes on individual pegs/swims.
- Everything goes into a review queue first (same as Report a change); nothing publishes without checking.
- Site ideas that use it: acres-per-peg "space per angler" (only where both figures are official), filters for big/quiet/match lakes, sort by lake size, a "Verified by the venue" badge.

## Fortnightly venue freshness check (approved by Damon 30 Sep 2026)
- Twice a month, re-fetch each venue's known official page (robots.txt respected), detect changes cheaply by script, and only re-read changed pages to update prices/rules/booking links.
- First run done together after launch to measure credit cost. Show "Prices checked <date>" as a trust signal. Replaces the earlier monthly idea.

## Sea fishing section (idea, added 30 Sep 2026)
- Possible phase 2: charter boats first (official sites + booking), then piers, beaches and rock marks; needs tide times, bait shops, boat trips. Research real UK participation figures before deciding.

## Follow-up: winter lodges (added 11 Oct 2026, theme 1.5.75)
Damon asked for "cabins and lodges during winter". We don't store whether a venue lets its lodges or cottages in winter yet. `close_season` is blank for 74 of the 75 venues with lodges or cottages, and `open_hours` only covers fishing hours (6 of the 61 guide venues mention winter hours or "365/364 days"). So `/guides/carp-fishing-lodges-cabins-cottages/` (61 venues) makes no winter claim and tells anglers to ask the venue.
To build a real winter guide, check each venue's own website for winter lodge availability (the list is in `/workspace/winter-lodges-factcheck.csv`). Store it in a new field such as `stay_winter` = yes/no plus a source URL, then add a guide for carp + lodges/cottages + `stay_winter = yes`, with at least 5 venues.

## Catch reports + Tips & tricks (1.5.76, 11 Oct 2026)
- Homepage "From the bank" section is a coming-soon panel only (no angler posts exist yet). Reviews/star ratings still undecided; catch reports are trip notes, not scores.
- To decide before it goes live as real UGC: how anglers submit (account form vs contact), moderation before publishing, whether photos/weights are allowed and how they are checked.
- Once the Contact page is published, the band button switches from "Create a free account" to "Get in touch" automatically.
