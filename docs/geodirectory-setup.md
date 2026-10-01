# GeoDirectory setup checklist: carp & coarse directory

Generated 2026-09-29 01:03 (Europe/London) from 1168 venues. **Allowed values below come from the data.** Re-run `build_import.py` after new counties are added, then add any new values to the select/multiselect fields before importing.

Items marked **TEST** are not settled by the official docs and need a check on the real site. The trial import is for exactly that.

## 0. Before anything else

1. **Maps:** GeoDirectory > Settings > General > Maps API = **OpenStreetMap**. Keep the '© OpenStreetMap contributors' attribution.
   - **ODbL attribution (required):** some map pins (`pin_source` = `osm_approximate`) were derived from OpenStreetMap data, which is licensed under the Open Database License. The site must credit **'© OpenStreetMap contributors'** with a link to https://www.openstreetmap.org/copyright. Leaflet with OSM tiles usually shows this credit already in the bottom-right corner of every map, which covers it on map pages. Check that the theme or CSS doesn't hide it. Also add one line to the site footer or an 'About the data' page, e.g. 'Some venue locations are approximate and derived from © OpenStreetMap contributors (ODbL)', because pins can appear on pages without a map.
2. **Default location / Location Manager:** the V2 import doc says: 'Enable the Location Manager if you have listings outside your default location. (Failure to enable the Location Manager will result in all your listings being added to the default location)' (https://wpgeodirectory.com/docs-v2/geodirectory/settings/import-export/). The venues are in 47 counties, so **the owner must decide**: install the Location Manager add-on (paid) before importing, or accept a single default location and rely on the `county` custom field for county filtering. **TEST** how listings show without it.
3. **CSV upload:** WordPress may block CSV uploads. The V2 doc suggests the 'Disable Real MIME Check' plugin as a temporary fix (https://wpgeodirectory.com/docs-v2/geodirectory/settings/import-export/).
4. **Advanced Search add-on** (paid) is needed for custom-field filters on the search page (https://wpgeodirectory.com/documentation/article/advanced-search/how-to-add-a-filter-to-the-advanced-search-filters/). Core search alone has no species/price filters.
5. Never open and re-save the CSVs in Excel. The GD docs say to use LibreOffice or OpenOffice only.

## 1. Categories (Places > Categories). Create these BEFORE importing

GD: 'Categories are required. Each category requires the Name, slug, and a map icon. Any category referenced in your import must first be created' (https://wpgeodirectory.com/docs-v2/geodirectory/settings/import-export/). The data already uses the categories below, so create them with these exact names (the build does not rename them):

| category name (exact) | suggested slug | listings |
|---|---|---|
| Coarse Fishery | coarse-fishery | 887 |
| Club Water | club-water | 520 |
| Day Ticket Carp | day-ticket-carp | 98 |
| River Fishing | river-fishing | 93 |
| Trout Fishery | trout-fishery | 90 |
| Council Water | council-water | 73 |
| Canal & River Trust | canal-river-trust | 35 |
| Group Booking | group-booking | 11 |

- Give each category a map icon. Suggestion: one colour per category so the OSM map is readable.
- The first category in `post_category` becomes the default. The source guide says GD uses the first category when `default_category` is blank. **TEST**: the V2 tips page says category IDs go in both `post_category` and `default_category`, and the older core doc says names or slugs are accepted. If the trial import fails on categories, export the categories to get their term IDs, write `category-map.csv` (`name,term_id`), and re-run with `--category-map category-map.csv`.
- `Canal & River Trust` contains `&`. **TEST** that it matches on import (WordPress stores `&amp;`).
- **Fishing type and venue type are not categories.** They are multiselect/select custom fields (below), so they can be filtered together. Making fishing_type categories as well would change post_category values, which is the owner's call.

## 2. Custom fields (Places > Settings > Custom Fields). Create BEFORE importing

The **Field Key** is the import/export column name ('also used as the column name when listings are imported and exported', https://wpgeodirectory.com/docs-v2/places/custom/), so it must match the column exactly. Built-in columns (ID, post_*, street, street2, city, region, country, zip, latitude, longitude, default_category) need no field.

**Column names, TEST:** the older core import doc names the address columns `post_address`, `post_city`, `post_region`, `post_country`, `post_latitude`, `post_longitude` (https://wpgeodirectory.com/docs/core-export/). The files here use the V2-style names from the source (`street`, `city`, `region`, `country`, `zip`, `latitude`, `longitude`). The V2 docs say to use the header from your own site's export (https://wpgeodirectory.com/docs-v2/geodirectory/settings/import-export/), so export one test listing and re-run with `--template` to make the names and order match your site.

| field key | GD field type | search / filter | notes |
|---|---|---|---|
| post_date | ? | | not in the field plan; column from template or new in the source |
| post_modified | ? | | not in the field plan; column from template or new in the source |
| featured | ? | | not in the field plan; column from template or new in the source |
| `venue_type` | select | FILTER (select) |  |
| `booking_type` | select | FILTER (select) |  |
| `club_or_owner` | text | keyword search |  |
| `county` | select | FILTER (select) - main-bar candidate | duplicates region so it can be filtered without Location Manager |
| `nearest_town` | text |  |  |
| `lake_count` | Text, Field Data Type = INTEGER (number) | optional range/sort |  |
| `river_name` | text |  | NEW 2026-09-27: river_stretch rows only. Blank on every row now, so optional at launch (create it inactive or skip it) |
| `phone` | phone (predefined field, add it if it's not on the form) |  |  |
| `email` | email (predefined field, add it if it's not on the form) |  |  |
| `location_notes` | textarea |  | PRELAUNCH 2026-09-29: angler directions only (shown on the venue page as 'Finding the venue'); research text moved to research_notes |
| `lake_names` | textarea | keyword search |  |
| `stretch_description` | textarea |  | NEW 2026-09-27: river_stretch rows only. Blank on every row now, so optional at launch |
| `website` | url (predefined field, add it if it's not on the form) |  |  |
| `booking_url` | url |  |  |
| `facebook` | url (predefined field, add it if it's not on the form) |  |  |
| `social_instagram` | url |  |  |
| `open_hours` | textarea |  |  |
| `day_per_angler` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) | PRICE filter candidate | GBP number, no £ |
| `day_1rod` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) | PRICE filter candidate | GBP number, no £ |
| `day_2rod` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) | PRICE filter candidate | GBP number, no £ |
| `day_3rod` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `half_day` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `night_session` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `night_24h` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) | PRICE filter candidate | GBP number, no £ |
| `night_48h` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `season_ticket` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `price_notes` | textarea |  |  |
| `concession_price` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `concessions_notes` | textarea |  |  |
| `membership_adult` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) | PRICE filter candidate | GBP number, no £ |
| `membership_junior` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `membership_concession` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `joining_fee` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `membership_notes` | textarea |  |  |
| `membership_url` | url |  |  |
| `waiting_list` | text |  | free text (not a clean select) |
| `guest_ticket` | Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £) |  | GBP number, no £ |
| `guest_notes` | textarea |  |  |
| `species` | textarea |  | free-text species as stated; the filter uses species_tags |
| `species_tags` | multiselect | FILTER (multiselect, checkboxes) |  |
| `fishing_type` | multiselect | FILTER (multiselect, checkboxes) |  |
| `night_fishing` | text |  | original wording as in the master CSV (yes/no or free text such as 'by permit'). Display/admin only; filter on night_fishing_filter |
| `night_fishing_filter` | select | FILTER (select) - advanced search | NEW 2026-09-27: Yes / No / blank (unknown), derived at build time from night_fishing (+ a stated night price). Options: Yes,No |
| `night_fishing_notes` | textarea |  |  |
| `max_rods` | Text, Field Data Type = INTEGER (number) | optional filter |  |
| `max_rods_notes` | textarea |  |  |
| `max_stay` | text |  |  |
| `dogs` | select | FILTER (select) optional |  |
| `dogs_notes` | textarea |  |  |
| `toilets` | select | FILTER (select) optional |  |
| `parking` | select | FILTER (select) optional |  |
| `cafe` | select | FILTER (select) optional |  |
| `tackle_shop` | select |  |  |
| `showers` | select |  |  |
| `disabled_access` | text |  | free text, not yes/no |
| `payment_methods` | text |  |  |
| `facilities_notes` | textarea |  |  |
| `bait_rules` | textarea |  |  |
| `tackle_rules` | textarea |  |  |
| `key_rules` | textarea |  |  |
| `close_season` | textarea |  | NEW 2026-09-27: close season exactly as stated |
| `trout_ticket_notes` | textarea |  | NEW 2026-09-27: blank on every row now, so optional at launch |
| `special_offers` | textarea (predefined field, add it if it's not on the form) |  | always empty so far |
| `offer_dates` | text |  |  |
| `last_checked` | text |  | ISO date; kept as text (GD date field format untested) |
| `venue_id` | text |  | admin-only edit; stable key linking to carp-lakes.csv |
| `pin_source` | select |  | postcode = postcode centroid; osm_approximate = approximate pin from an OpenStreetMap water feature (osm-pins.csv). Show a small 'approximate location' note on the listing when osm_approximate |
| `coords_source` | text |  | admin-only / hide on front end |
| `data_gaps` | textarea |  | admin-only; hide on front end |
| `source_urls` | textarea |  | admin-only or show as 'Sources' |
| `source_type` | select | admin filter (not public search) | NEW 2026-09-27: type of the primary source URL (official_council/crt/ea/club/fishery, aggregator, unclear). Admin-only edit, hide on the front end |
| `source_official` | select | admin filter (not public search) | NEW 2026-09-27: yes / no (no = aggregator or unclear source). Admin-only, hidden |
| post_images | ? | | not in the field plan; column from template or new in the source |
| `water_type` | select |  | PRELAUNCH 2026-09-29: lake / pond / reservoir / canal / river / mixed; drives running-water display |
| `research_notes` | textarea |  | PRELAUNCH 2026-09-29: admin-only (for_admin_use=1); internal research/provenance notes, never shown |

### Option values for select / multiselect fields (paste into 'Option Values')

GD: 'The option values that you specify should be comma-separated' (https://wpgeodirectory.com/documentation/article/core-features/adding-options-to-geodirectory-custom-fields/). Options cannot contain commas, and none of these do. Values must match the CSV **exactly**, including case and spaces.

**species_tags (multiselect)** - 35 values in use, in vocabulary order. Paste this list as it stands.
```
Carp,Common Carp,Mirror Carp,F1 Carp,Ghost Carp,Grass Carp,Koi Carp,Crucian Carp,Barbel,Bleak,Bream,Catfish,Chub,Dace,Eel,Goldfish,Gudgeon,Ide,Minnow,Perch,Pike,Roach,Rudd,Ruffe,Sturgeon,Tench,Zander,Trout,Rainbow Trout,Brown Trout,Blue Trout,Tiger Trout,Sea Trout,Salmon,Grayling
```
Full 35-value vocabulary (format-guide 2026-09-27). Pasting it now means new river/trout rows need no field change. Not yet used in the data: none.
```
Carp,Common Carp,Mirror Carp,F1 Carp,Ghost Carp,Grass Carp,Koi Carp,Crucian Carp,Barbel,Bleak,Bream,Catfish,Chub,Dace,Eel,Goldfish,Gudgeon,Ide,Minnow,Perch,Pike,Roach,Rudd,Ruffe,Sturgeon,Tench,Zander,Trout,Rainbow Trout,Brown Trout,Blue Trout,Tiger Trout,Sea Trout,Salmon,Grayling
```
**fishing_type (multiselect)** - in use now: Carp, Coarse, Match, Specimen, Trout, Game, River; not yet used: none. Include all seven so future rows import
```
Carp,Coarse,Match,Specimen,Trout,Game,River
```
**venue_type (select)** - you can show friendlier labels with GD's `value : label` style (see the multiselect example in the options doc). **TEST** that import still matches on the value.
```
commercial_fishery,club_water,council_water,canal_crt,river_stretch,trout_fishery
```
**booking_type (select)**
```
group_only,members_only,prebook,walk_up
```
**county (select)** - grows as counties are added
```
Bedfordshire,Berkshire,Bristol,Buckinghamshire,Cambridgeshire,Cheshire,Cornwall,Cumbria,Derbyshire,Devon,Dorset,Durham,East Riding of Yorkshire,East Sussex,Essex,Gloucestershire,Greater London,Greater Manchester,Hampshire,Herefordshire,Hertfordshire,Isle of Wight,Kent,Lancashire,Leicestershire,Lincolnshire,Merseyside,Norfolk,North Yorkshire,Northamptonshire,Northumberland,Nottinghamshire,Oxfordshire,Rutland,Shropshire,Somerset,South Yorkshire,Staffordshire,Suffolk,Surrey,Tyne and Wear,Warwickshire,West Midlands,West Sussex,West Yorkshire,Wiltshire,Worcestershire
```
**pin_source (select)** - where the map pin comes from. Make it admin-only edit. Optionally show it (or a CSS badge) so visitors know an `osm_approximate` pin is approximate
```
postcode,osm_approximate
```
**night_fishing_filter (select)** - now Yes 402, No 250, blank (unknown) 516. Create as a **Select** field, tick 'Include this field in search' / add it on the Search tab (Advanced Search), and show it in the advanced search drawer
```
Yes,No
```
**Night fishing filter (2026-09-27).** `night_fishing_filter` is built at import time from the master `night_fishing` column: plain yes/no map to Yes/No; any free-text value that allows night fishing in some form (by permit, members only, booked, some lakes only, by appointment, lodge guests only) is **Yes**, and a value starting with 'no' is **No**. For those rows the original wording is prepended to `night_fishing_notes`, so no detail is lost. A blank stays blank (unknown) unless a night price (`night_session`/`night_24h`/`night_48h`) is stated; then it is Yes and the notes start with 'night price listed'. Yes rows also get the existing `Night fishing` tag in `post_tags`. Leave the blank option unticked/unused: blank means 'not stated', not 'no'. Label the search field 'Night fishing allowed'. `night_fishing` itself is kept as a **text** field (original wording, optional to display) because some values contain commas and can't be select options.

**dogs (select)** - 1097 blank; values in the data now: no, yes (include `no` anyway for future rows)
```
yes,no
```
**toilets (select)** - 1086 blank; values in the data now: no, yes (include `no` anyway for future rows)
```
yes,no
```
**parking (select)** - 1059 blank; values in the data now: yes (include `no` anyway for future rows)
```
yes,no
```
**cafe (select)** - 1135 blank; values in the data now: yes (include `no` anyway for future rows)
```
yes,no
```
**tackle_shop (select)** - 1132 blank; values in the data now: yes (include `no` anyway for future rows)
```
yes,no
```
**showers (select)** - 1159 blank; values in the data now: yes (include `no` anyway for future rows)
```
yes,no
```

Use **Select, not Checkbox**, for the yes/no facility fields. The data holds the words `yes`/`no`, and a GD checkbox stores 1/0, so the words would not import cleanly. **TEST** one row.

### Multiselect values in the CSV

- species_tags and fishing_type cells look like `Carp,Bream,Perch,Roach,Tench`: comma-separated, no spaces.
- **Uncertain / TEST:** no official GD page found states the CSV separator for multiselect cells in so many words. The evidence for a comma: option values are comma-separated (https://wpgeodirectory.com/documentation/article/core-features/adding-options-to-geodirectory-custom-fields/), multiple categories in `post_category` are comma-separated (https://wpgeodirectory.com/docs/core-export/), and options may not contain commas. Confirm it by filling a multiselect on a test listing, exporting it, and checking the cell. The trial file has rows with up to 16 tags.
- Search on a multiselect generally matches listings that have ANY of the ticked values. **TEST** whether the owner wants ANY or ALL for species.

### Basic listings (council / Canal & River Trust waters with species not stated)

- 71 venues ({'council_water': 41, 'canal_crt': 20, 'club_water': 5, 'commercial_fishery': 4, 'river_stretch': 1}) have blank `species` and `species_tags` (fishing_type is set to Coarse, Coarse,Match, Coarse,River by the pipeline's basic-listing rule), and `data_gaps` contains 'species not stated'. They are real, official waters. The species just aren't published.
- **Import:** don't tick 'Is required' on `species` or `species_tags` (or `fishing_type`, to be safe). Blank cells then import as empty fields. **TEST**: the trial file includes basic listings.
- **Search:** they won't match any species filter, which is correct. They do match fishing type 'Coarse'. They still appear for keyword, county, category, near-me and map searches.
- **Display:** GD hides empty fields, so show a note instead. Add a GD Post Badge to the details page and the archive item template: `[gd_post_badge key="species_tags" condition="is_empty" badge="Species not yet confirmed" bg_color="#6c757d" txt_color="#ffffff"]` (Post Badge supports 'is empty': https://wpgeodirectory.com/docs-v2/design/gd-badge/ , https://wpgeodirectory.com/documentation/article/core-widgets/gd-post-badge/). GD adds the class `geodir-badge-species_tags-is_empty`, which you can use for styling. Suggested detail-page line: 'Species not yet confirmed. Check with the council / Canal & River Trust before fishing.' **TEST** the badge on a trial basic listing.

### New columns since the last run (2026-09-27)

- `river_name` (text), `stretch_description` (textarea), `trout_ticket_notes` (textarea): blank on every row. You can create them now (inactive/hidden) or leave them out at launch. With `--template`, a column the site doesn't have is listed in qa.md and will be ignored/fail, so create them or rebuild without them later.
- `close_season` (textarea): **96 rows are filled**, so it isn't blank. Create it and show it on the details page.
- venue_type gains `river_stretch` and `trout_fishery` (not used yet). fishing_type gains Trout, Game and River. The species vocabulary gains Bleak, Minnow, Zander and the trout/salmon/grayling kinds.

### Source fields and launching official-only (copyright caution)

- `source_type` (select, admin-only edit, not shown publicly). Options: `official_council,official_crt,official_ea,official_club,official_fishery,aggregator,unclear`. Now: {'official_fishery': 486, 'official_council': 66, 'official_crt': 25, 'official_club': 591}.
- `source_official` (select, admin-only, hidden). Options: `yes,no`. `no` means an aggregator or unclear source.
- For admin filtering: GD's wp-admin listing screen isn't documented as filtering by custom fields. **TEST.** The reliable filter is the CSV itself: filter source_type/source_official in LibreOffice before importing, or use the flag below. You can also add them as Advanced Search fields restricted to admins only if your theme allows it.
- **Official-only launch:** `python3 /workspace/launch/build_import.py --official-only` also writes `wordpress-import-official.csv` (import-full rows with source_official=yes; 859 rows now) and draws the trial from official rows only. Import `wordpress-import-official.csv` instead of `wordpress-import-full.csv`. Later you can import the remaining rows: they have blank IDs, so only import rows NOT already imported, or duplicates will be created.

### Number / price fields

- All prices are plain GBP numbers (no £). Create them as Text fields with Field Data Type DECIMAL. The GD docs say the data type 'can have an effect on which options are available for custom search' (https://wpgeodirectory.com/docs-v2/places/custom/). You can also use GD's predefined Price field and set the currency to £.
- **Price filter decision for the owner:** there is no single 'price' column. Day prices are split across `day_per_angler`, `day_1rod`, `day_2rod` and `day_3rod`, and members-only clubs have `membership_adult` instead. Options: (a) filter on `day_per_angler` and `membership_adult` separately; (b) add a derived 'day ticket from £' column later (not done, because it would mean creating new values from mixed rod counts). Coverage in this data: day_per_angler 321, day_1rod 95, day_2rod 124, day_3rod 27, night_24h 131, membership_adult 418.
- **TEST** which input types Advanced Search offers for DECIMAL fields on your version (range/slider vs select ranges). The official docs pages checked don't list them.

### URL fields

- website, facebook, booking_url, membership_url, social_instagram. 'Validation for the format is built in, so http:// or https:// is required' (https://wpgeodirectory.com/docs-v2/places/custom/). See qa.md for any value without it.


**Deliberately excluded:** `aggregator_listings` (the aggregator domains/URLs that listed each venue) is an admin record kept only in the master carp-directory.csv. It is dropped from wordpress-import-full/-trial/-official.csv and must NOT be created as a GeoDirectory field or published.

### Syndicate label (2026-09-29)
- Advertised syndicates are listed (see county-playbook.md, syndicate rule). They use the existing fields only: tag `Syndicate` in `post_tags` (and the gd_place_tags term, tag page `/places/tags/syndicate/`), `booking_type=members_only`, and `membership_notes` starting `Syndicate: <club wording> (checked D Mon YYYY).`; `waiting_list` starts `Yes:` only when the club says so.
- The theme (`ukfd_membership_status()` in inc/data.php) turns the tag into the purple Syndicate chip on venue pages, result cards and nearby cards, the "Syndicate water" notice, and "Syndicate only – no day tickets". Syndicate venues are excluded from the night filter and the fish-now / day-ticket / night counts. Import rows for new syndicates: `launch/syndicates/import-syndicates-unpinned.csv` (drafts until pinned).

## 3. Suggested search / filter setup (Places > Settings > Search, Advanced Search add-on)

Add the fields to the Search tab and save each one (https://wpgeodirectory.com/documentation/article/advanced-search/how-to-add-a-filter-to-the-advanced-search-filters/). For the Category filter, the Advanced Search doc says only the SELECT input type can appear in the main search bar (https://wpgeodirectory.com/docs-v2/addons/advanced-search/). Assume the same for other fields until you've tested it.

| order | field | input | where |
|---|---|---|---|
| 1 | keyword + near (core) | text + near-me/radius | main bar |
| 2 | `county` | select | main bar |
| 3 | `species_tags` | checkboxes (multiselect) | advanced drawer |
| 4 | `fishing_type` | checkboxes (multiselect) | advanced drawer, or main bar as a select |
| 5 | Category | select | main bar (priority ~15, per the Advanced Search doc) |
| 6 | `booking_type` | select / radio | advanced drawer |
| 7 | `night_fishing_filter` | select (Yes/No) | advanced drawer (searchable) |
| 8 | `day_per_angler` / `membership_adult` | range (**TEST**) | advanced drawer |
| 9 | `venue_type` | select | advanced drawer (overlaps categories) |
| 10 | `dogs`, `toilets`, `parking`, `cafe` | select | advanced drawer, optional |

Also: enable sorting on the price fields ('Post Sort Options' on each field). Show `species`, the prices, `night_fishing_filter` and `night_fishing_notes` in the map bubble / listing via 'Show in extra output location'. Hide `data_gaps`, `source_urls`, `coords_source` and `venue_id` from the front end (admin-only).

## 4. Import procedure

1. Create the categories (section 1) and fields (section 2). Add one test listing with every field filled, including 2+ species and 2+ fishing types.
2. Export it (Import/Export > Listings > Export). Compare the header with `wordpress-import-full.csv`, then re-run `python3 /workspace/launch/build_import.py --template /path/to/export.csv` so the column order matches your site exactly. qa.md lists any column the site doesn't have.
3. Import `wordpress-import-trial.csv` with 'Ignore listing if post ID already exists'. Check on the site: species/fishing type filters, the canal (`&` category), a members-only club, rows with a blank street, the map pins, and £ prices. Turn on WP_DEBUG_LOG to see row errors (GD tips page).
4. Delete the trial listings (the IDs are blank, so re-importing creates duplicates). Then import `wordpress-import-full.csv`.
5. GeoDirectory > Status > Tools > **Term counts** > Run.
6. `import-no-coords.csv`: don't bulk import. Add the pins by hand from official directions, or add an official postcode to the master data and re-run.

## 5. carp-lakes.csv

2499 lake rows. GD core cannot import child rows. Show lake details from `lake_names` and the notes for launch. A lake table or a separate CPT is a later job.

## Sources (official GeoDirectory docs only)

- https://wpgeodirectory.com/docs/core-export/
- https://wpgeodirectory.com/docs-v2/geodirectory/settings/import-export/
- https://wpgeodirectory.com/documentation/article/how-tos/csv-imports-useful-tips/
- https://wpgeodirectory.com/documentation/article/core-features/adding-options-to-geodirectory-custom-fields/
- https://wpgeodirectory.com/docs-v2/places/custom/
- https://wpgeodirectory.com/docs/custom-field-examples/
- https://wpgeodirectory.com/docs-v2/places/categories/place-categories-update/
- https://wpgeodirectory.com/docs-v2/addons/advanced-search/
- https://wpgeodirectory.com/documentation/article/advanced-search/how-to-add-a-filter-to-the-advanced-search-filters/
- https://wpgeodirectory.com/documentation/article/advanced-search/advanced-search-setup-guide/
