# `[venue_list]` – venue lists for your own SEO pages (theme 1.5.81)

Use this to build landing pages that target one search phrase, e.g. "carp venues with hot tubs" or
"carp fishing lodges in Norfolk". You write the words; the shortcode adds a live list of matching venues
that updates itself whenever a venue is edited.

## How to make a page

1. wp-admin → **Pages → Add New**.
2. Title = the phrase you are targeting, e.g. **Carp venues with hot tubs**. Check the page address
   (Permalink, in the right-hand panel) reads e.g. `/carp-venues-with-hot-tubs/`.
3. Write a short, honest intro (2–4 sentences, your own words; don't copy other sites).
4. Click **+** → search **Shortcode** → add the block, and type e.g.
   `[venue_list species="carp" hot_tub="yes"]`
5. Optional: more text, a heading, another `[venue_list …]`.
6. **Preview**, then **Publish**.

The list shows venue cards (same as the search pages), a count, a "See all" button that opens the same search
on the map, and hidden structured data (schema.org ItemList) for Google.

## Options (all optional – combine as many as you like)

| Option | Example | Meaning |
|---|---|---|
| `species` | `species="carp"` | carp, tench, bream, roach, perch, pike, rudd, chub, barbel, crucian, catfish, zander, grayling (plus any species added under Settings → Filters) |
| `county` | `county="Norfolk"` | Exact county name as on the venue pages |
| `town` | `town="Ely"` | Exact town name as on the venue pages |
| `country` | `country="wales"` | england, wales, scotland, northern-ireland |
| `hot_tub` | `hot_tub="yes"` | Venue's own site says a place to stay on site has a hot tub |
| `lodges` | `lodges="yes"` | Lodges, cabins or cottages on site (same rule as the Lodges & cabins guide) |
| `accommodation` | `accommodation="yes"` | Any place to stay on site (lodges, camping, caravans, B&B…) |
| `night` | `night="yes"` | Night fishing allowed |
| `day_ticket` | `day_ticket="yes"` | Day tickets sold (walk-up or pre-book) |
| `limit` | `limit="20"` | How many cards to show (default 12, max 100). "See all" shows the rest |
| `sort` | `sort="day"` | `az` (default: commercial fisheries first, then A–Z), `day` (cheapest day ticket), `night` (cheapest night) |
| `title` | `title="Hot tub venues"` | Optional heading above the list |
| `see_all` | `see_all="no"` | Hide the "See all" button |

Rules: the same filters as the search pages. Fully closed venues and closed members-only waters are left out
(as on the /guides/ pages), so the count can be a little lower than the matching search. Results are cached
for 12 hours and refreshed automatically whenever a venue is saved.

If an option is wrong (e.g. `species="salmon"`), logged-in editors see a red note explaining it; visitors see nothing.

## Examples

**Carp venues with hot tubs**
```
[venue_list species="carp" hot_tub="yes" title="Carp fishing venues with a hot tub"]
```

**Carp fishing lodges in Norfolk**
```
[venue_list species="carp" lodges="yes" county="Norfolk"]
```

**Cheap day-ticket carp fishing in Wales**
```
[venue_list species="carp" day_ticket="yes" country="wales" sort="day" limit="20"]
```

**Night fishing with accommodation in Kent**
```
[venue_list night="yes" accommodation="yes" county="Kent"]
```

## Good-page checklist (SEO)

- One phrase per page; put it in the title, the address and the first sentence.
- At least a few venues in the list. Don't publish thin pages with 0–2 venues. Pick a wider area instead.
- Only claim what the list shows. For "stag do" or "groups" pages, check with Damon first: we only list facts the
  venue states on its own website.
- Link the page from somewhere (a guide, a county page or a post) so Google finds it.
- Don't switch the theme or use a page builder; normal Pages and the Shortcode block are all you need.
