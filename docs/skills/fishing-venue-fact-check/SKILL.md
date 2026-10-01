---
name: Fishing venue fact check
description: >-
  Use this when researching, adding, updating or auditing a fishing venue
  listing (fishery, club water, council or canal water) in a fishing directory,
  so every visible fact comes from the venue's own official source.
---
# Fishing venue fact check

## Sources
1. **Official sources only.** Use the fishery's, club's, council's or navigation authority's own website: its pages, PDFs, water sheets and price-table images. Never use aggregators, review sites, forums or social media as the source of a fact.
2. **Other directories are leads only.** Aggregator, directory and review sites may be used to find venues and to point at facts worth checking (a price, a rule, night fishing, species), never as the source of a visible fact.
   - Log each lead in a leads file (e.g. `aggregator-leads.csv`) with the venue, the lead site and URL, what it claimed, the date seen, and the status: confirmed (with the official URL), contradicted, or unconfirmed.
   - A fact goes on the listing only once the official source confirms it, and the official source is what gets cited. Unconfirmed leads stay off the site.
   - A venue found only on aggregators goes on the "no website" or manual list until an official source, the owner, or a person checking by hand confirms it.
   - The same robots.txt and CAPTCHA rules apply to lead sites. Never copy their wording, photos or reviews.
3. **Respect robots.txt.** Never bypass a CAPTCHA; a human does the tick. If the automatic reader is blocked or returns thin text, open the page in a real browser before concluding that information is missing.
4. **Follow the links.** Check water sheets, rules PDFs and price images linked from the page; important facts often live there.
5. **Save the text of every source page you use**, so the listing can be checked offline later.

## Deciding what to show
6. **Water-specific means water-specific.** A club-wide or complex-wide line ("night fishing on several waters", "most lakes", "some waters") must not become a fact for one water unless the source names that water. It may appear only as a clearly labelled note about *other* waters.
7. **Never guess or carry over.** If today's source doesn't state it, leave the field unset: don't copy it from an older record, a sister water or a general code (e.g. a council-wide dog policy).
8. **Hearsay stays hearsay.** "Reported", "rumoured" and "believed" facts are left out, unless the owner explicitly decides otherwise.
9. **Unknowns are hidden, not labelled.** Visitors never see "not stated".
10. **Access must not be overstated.**
    - Members-only fees (guest, session and booking fees, annual concessions) must never appear under "Day tickets".
    - A water with no public way in, e.g. recommendation or interview only, or no location, stays off the directory; record the reason.
11. **Check for contradictions.**
    - A members-only water shouldn't show a day price.
    - Night fishing set to no shouldn't have a night price or condition.
    - A closed venue shouldn't offer booking.
    - The night filter and the night tag must match.

12. **Old prices are not hidden just for their age** (standing rule, Damon 2026-09-30). An old price may still be right.
    - Keep the official prices on the listing and include their date label in the price notes (e.g. "2022/23 tariff, the latest listed").
    - Price lists about 4 or more years old (dated 2022 or earlier) get a row in manual-work-master.csv under the group "Check old prices together" (venue, date label, URL), so Damon can check them by hand.
    - Price lists dated 2023 to 2025 get a normal post-launch recheck row. 2025/26 and 2026/27 season lists count as current.
    - Prices shown only in an official image or PDF are read from that image and entered as normal; don't leave them out as "not machine-readable".
    - Prices are removed only when the official site no longer shows them.

## Making the change
13. **Back up first**, then log every changed field with the old value, new value, source URL and date.
14. **Keep wording plain.** Summaries are factual, with no marketing words.
15. **Set the checked date** to the day the source was read.
16. **Screenshot the page** at mobile width after the change.
17. **Report back** in plain English: the fields changed, any filter count changes, and anything that needs an owner decision.
