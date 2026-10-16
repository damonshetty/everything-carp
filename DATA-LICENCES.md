# Data, licences and credits (Everything Carp)

What third-party data and code the site uses, where it lives, its licence and the credit it needs. Checked against the
code on 8 Oct 2026 (1.5.71). Keep this file up to date when a source is added or removed.

| What | Where | Licence | Credit to show / status |
|---|---|---|---|
| Venue facts (prices, rules, facilities, contacts, opening, species) | WordPress database (GeoDirectory); each venue's `source_urls` and `last_checked` | Facts read by hand from each venue's **official** source (venue or club website, DAERA / NI Direct, Canal & River Trust and similar). No third-party database is copied; aggregators are leads only | Footer: "Venue details come from each venue's official website or club"; each venue page shows the month it was last checked |
| Map tiles and map data | runtime: Leaflet + `tile.openstreetmap.org` (`assets/js/ukfd.js`) | OSM data © OpenStreetMap contributors, ODbL 1.0; tiles under the OSMF Tile Usage Policy (light use; move to a tile provider before heavy traffic) | "© OpenStreetMap contributors" in the map and the footer ("Map data © OpenStreetMap contributors") |
| Place table for search and the location box: Wales / Scotland / NI council areas, districts and towns, plus (1.5.71) the cities and towns of England, Scotland and Wales | `theme/ukfd-child/inc/data/uk-places-nations.php` (built by `/workspace/launch/nations-launch/gaz/`: Nominatim lookups at 1 request/second and one Overpass extract of OSM `place=city/town`, 8 Oct 2026) | © OpenStreetMap contributors, ODbL 1.0 | Covered by the OSM credit in the footer. Nation and council area for the GB towns came from postcodes.io reverse lookups (OGL, row below) |
| GB postcode district and sector centres | `theme/ukfd-child/inc/data/uk-postcode-centroids.php` (Doogal CSVs built from the ONS Postcode Directory, downloaded 6 Oct 2026) | Open Government Licence v3.0 | "Contains OS data © Crown copyright and database right; contains Royal Mail data © Royal Mail copyright and database right; contains National Statistics data © Crown copyright and database right". **Not yet shown on the site**: add it to the footer or Privacy/About page before launch |
| Northern Ireland (BT) postcode centres | same file (BT rows) | Land & Property Services (LPS) intellectual property, **not OGL**: ONS says commercial use needs an LPS licence | "Contains LPS Intellectual Property © Crown copyright and database right". **Open licence decision for Damon before launch** (keep, licence, or drop the BT rows) |
| Place-name fallback for the location box | runtime: `api.postcodes.io` (`inc/filters.php` `ukfd_geocode`, `inc/near.php`), only for a typed place name we do not have, or to check a GB town's centre. Cached 30 days in the `ukfd_geocode_cache` option. Postcodes never go there (local table) | postcodes.io is MIT-licensed open source; its data is OS Open Names and the ONS Postcode Directory (OGL v3.0) | Covered by the OGL credit above |
| City centres for the distance guides; Location Manager town centres added by hand (e.g. Ballymoney) | `inc/guides.php`, database | postcodes.io (OGL v3.0) | Covered by the OGL credit above |
| Nearby towns (1.6.0): pre-filled `nearby_towns` field (towns a venue is near, used by search and the 'Near:' line) | database field `nearby_towns`; build in `scripts/nearby-towns/` (`build.py`, `nearby-towns-1600.json`) | GeoNames `cities5000.zip` (GB rows, population 5,000+), file dated 15 Oct 2026, **CC BY 4.0** (https://www.geonames.org/, https://creativecommons.org/licenses/by/4.0/). Only town names are stored, worked out from our own map pins | Credit needed: "Town names from GeoNames (CC BY 4.0)". **Not yet shown on the site**: add beside the map/weather credits or on the About/Privacy page before launch |
| Weather box (3-day forecast, pressure) | runtime: `api.open-meteo.com` (`inc/weather.php`), cached on the server | Open-Meteo data CC BY 4.0. **The free API is for non-commercial use**: a commercial site needs an Open-Meteo API subscription | "Forecast and pressure from Open-Meteo" link in the weather box |
| Leaflet 1.9 and Leaflet.markercluster | `theme/ukfd-child/assets/vendor/` | BSD-2-Clause / MIT (licence files alongside) | None needed on the page |
| Fonts (Baloo 2, Nunito) | `theme/ukfd-child/assets/fonts/` | SIL Open Font License 1.1 | None needed on the page |
| Theme code | `theme/ukfd-child/`, `mu-plugins/` | GPLv2 or later (child theme of BlockStrap, for GeoDirectory) | – |

## Plugins and services (not data, not in this repo)
- GeoDirectory, BlockStrap (free, wordpress.org). GeoDirectory **Location Manager** is a paid add-on with a licence key:
  never commit the key or the plugin zip.
- Independent Analytics (self-hosted visitor stats) and the theme's own cookieless stats (`mu-plugins/ukfd-stats.php`).
- Cloudflare Turnstile on the account / report forms (a service; no data is reused).

## Rebuilding the place table
`/workspace/launch/nations-launch/gaz/`: `list.py` (Wales / Scotland / NI list), `geo.py` (Nominatim, 1 request a second,
real User-Agent, cache in `geo.json`), `gb/` (Overpass extract `towns-overpass-20261008.json`, `rev.py` postcodes.io
reverse lookups, `gb.py` rule: every city; towns of 10,000+ people or with no population tag; English towns under their
ceremonial county), then `build.py` writes `inc/data/uk-places-nations.php`. Keep the ODbL credit in its header.

## Homepage hero photo (theme 1.5.88)
`theme/ukfd-child/assets/img/home-hero-*.webp` are resized/cropped copies of
"Carp Lake with angler" by The Angling Trust, https://commons.wikimedia.org/wiki/File:Carp_Lake_with_angler.jpg,
licensed CC BY-SA 4.0 (https://creativecommons.org/licenses/by-sa/4.0/). Real photograph, not AI-generated.
The credit and licence link are shown on the hero (bottom right). The resized copies are shared under the same licence.
Shows an identifiable angler; replace with Dan/Damon's own photo when available.
