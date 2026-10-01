#!/usr/bin/env python3
"""
build_import.py - turn /workspace/carp-directory.csv into GeoDirectory import files.

Re-runnable: every run takes a fresh, verified snapshot of the source files
(another process may be appending to them), then regenerates:

  launch/wordpress-import-full.csv          importable rows (have latitude + longitude)
  launch/import-no-coords.csv     rows held back: no lat/long (GD docs list them as mandatory)
  launch/wordpress-import-trial.csv         ~20 importable venues for a test import
  launch/geodirectory-setup.md    field/category/search checklist (allowed values from the data)
  launch/qa.md                    counts, exclusions, values that may break import
  launch/snapshot/<stamp>/        the exact source files used for this run

The source files are only ever READ. No data value is changed, except where you
explicitly opt in with a flag (see --street-fallback, --trial-tag).

Usage (from anywhere):
  python3 /workspace/launch/build_import.py
Options:
  --template EXPORT.csv   A CSV exported from YOUR GeoDirectory site (Places -> Import/Export ->
                          Export listings, after creating the fields and one test listing).
                          Output columns are then put in exactly that header order, with blank
                          columns for any template column we have no data for. Recommended by
                          the GD docs ("Do not change the order or the names of the columns").
  --category-map MAP.csv  Two columns: name,term_id. If given, post_category is written as term
                          IDs and default_category is filled with the first ID (the V2 tips page
                          says category IDs go in post_category and default_category).
                          Without it, post_category keeps category NAMES (the core import doc
                          says names or slugs are accepted) and default_category is left blank.
  --street-fallback       Fill a blank `street` with the venue name (post_title). The GD core doc
                          says the street "can be ... the name of the Business ... it just cannot
                          be blank". OFF by default because it changes a data value.
  --osm-pins PATH         Overlay of approximate OSM pins (default launch/osm-pins.csv, built by osm_pins.py).
                          Rows with blank lat/long in the source get lat/long from it and pin_source=osm_approximate;
                          rows that already have coordinates get pin_source=postcode. The source is not modified.
  --osm-min-confidence    high | medium (default medium): lowest overlay confidence to use.
  --official-only         Also write wordpress-import-official.csv: the import-full rows with source_official=yes
                          (copyright caution: launch official-source rows first). The trial is then drawn
                          from official rows only.
  --trial-size N          Default 20.
  --trial-tag TAG         Append TAG to post_tags in the TRIAL file only (GD tip: tag import
                          batches so you can find and bulk-delete them). Default: none.
  --only-new BASELINE     (added 2026-09-28, rivers & trout back-fill) Write ONLY venues whose venue_id is
                          not in BASELINE (a directory CSV with a venue_id column, e.g. carp-directory.v46.bak.csv,
                          or a plain text file with one venue_id per line). Output goes to --out / --out-no-coords
                          (defaults: wordpress-import-rivers-trout.csv, import-rivers-trout-no-coords.csv) plus
                          qa-<out stem>.md and last-run-<out stem>.json. In this mode the launch files
                          (wordpress-import-full/-official/-trial.csv, import-no-coords.csv, qa.md,
                          geodirectory-setup.md, last-run.json) are NEVER written or deleted.
  --out NAME / --out-no-coords NAME   file names (in launch/) for --only-new.
"""
import argparse, csv, datetime, hashlib, json, os, re, shutil, sys, time
from collections import Counter, OrderedDict

WS = "/workspace"
LAUNCH = os.path.join(WS, "launch")
SRC_DIR = WS
SOURCES = ["carp-directory.csv", "carp-lakes.csv"]

DOCS = OrderedDict([
    ("core", "https://wpgeodirectory.com/docs/core-export/"),
    ("v2ie", "https://wpgeodirectory.com/docs-v2/geodirectory/settings/import-export/"),
    ("tips", "https://wpgeodirectory.com/documentation/article/how-tos/csv-imports-useful-tips/"),
    ("options", "https://wpgeodirectory.com/documentation/article/core-features/adding-options-to-geodirectory-custom-fields/"),
    ("fields", "https://wpgeodirectory.com/docs-v2/places/custom/"),
    ("cfex", "https://wpgeodirectory.com/docs/custom-field-examples/"),
    ("cats", "https://wpgeodirectory.com/docs-v2/places/categories/place-categories-update/"),
    ("advsearch", "https://wpgeodirectory.com/docs-v2/addons/advanced-search/"),
    ("advfilter", "https://wpgeodirectory.com/documentation/article/advanced-search/how-to-add-a-filter-to-the-advanced-search-filters/"),
    ("advsetup", "https://wpgeodirectory.com/documentation/article/advanced-search/advanced-search-setup-guide/"),
])

# Vocabulary as in format-guide.md (extended 2026-09-27 for rivers/trout)
SPECIES_VOCAB = ["Carp", "Common Carp", "Mirror Carp", "F1 Carp", "Ghost Carp", "Grass Carp", "Koi Carp",
                 "Crucian Carp", "Barbel", "Bleak", "Bream", "Catfish", "Chub", "Dace", "Eel", "Goldfish", "Gudgeon",
                 "Ide", "Minnow", "Perch", "Pike", "Roach", "Rudd", "Ruffe", "Sturgeon", "Tench", "Zander", "Trout",
                 "Rainbow Trout", "Brown Trout", "Blue Trout", "Tiger Trout", "Sea Trout", "Salmon", "Grayling"]
FISHING_TYPES = ["Carp", "Coarse", "Match", "Specimen", "Trout", "Game", "River"]
VENUE_TYPES = ["commercial_fishery", "club_water", "council_water", "canal_crt", "river_stretch", "trout_fishery"]
BASIC_GAP = "species not stated"

REQUIRED_SOURCE_COLS = ["post_title", "post_content", "post_status", "post_author", "post_type",
                        "post_category", "street", "city", "region", "country", "zip",
                        "latitude", "longitude", "species_tags", "fishing_type", "venue_id"]

# ---------------------------------------------------------------------------
# Field plan: column -> (GD field, field type, search/filter role, note)
# field "core" = built-in column, "predef" = GD predefined field (add from the
# predefined list if not already on the Places form), "custom" = create it.
# ---------------------------------------------------------------------------
NUM = "Text, Field Data Type = DECIMAL (or GD's predefined 'Price' field, currency £)"
INT = "Text, Field Data Type = INTEGER (number)"
YN = "select"
F = OrderedDict()
def f(col, kind, ftype, search="", note=""):
    F[col] = dict(kind=kind, type=ftype, search=search, note=note)

for c in ["ID", "post_title", "post_content", "post_status", "post_author", "post_type",
          "post_category", "default_category", "post_tags", "street", "street2", "city",
          "region", "country", "zip", "latitude", "longitude"]:
    f(c, "core", "built-in")
f("pin_source", "custom", "select", "", "postcode = postcode centroid; osm_approximate = approximate pin from an OpenStreetMap water feature (osm-pins.csv). Show a small 'approximate location' note on the listing when osm_approximate")
f("phone", "predef", "phone"); f("email", "predef", "email"); f("website", "predef", "url")
f("facebook", "predef", "url"); f("special_offers", "predef", "textarea", note="always empty so far")
f("venue_id", "custom", "text", note="admin-only edit; stable key linking to carp-lakes.csv")
f("venue_type", "custom", "select", "FILTER (select)", "")
f("water_type", "custom", "select", "", "PRELAUNCH 2026-09-29: lake / pond / reservoir / canal / river / mixed; drives running-water display")
f("booking_type", "custom", "select", "FILTER (select)", "")
f("club_or_owner", "custom", "text", "keyword search", "")
f("county", "custom", "select", "FILTER (select) - main-bar candidate", "duplicates region so it can be filtered without Location Manager")
f("nearest_town", "custom", "text")
f("river_name", "custom", "text", "", "NEW 2026-09-27: river_stretch rows only. Blank on every row now, so optional at launch (create it inactive or skip it)")
f("stretch_description", "custom", "textarea", "", "NEW 2026-09-27: river_stretch rows only. Blank on every row now, so optional at launch")
f("location_notes", "custom", "textarea", "", "PRELAUNCH 2026-09-29: angler directions only (shown on the venue page as 'Finding the venue'); research text moved to research_notes")
f("research_notes", "custom", "textarea", "", "PRELAUNCH 2026-09-29: admin-only (for_admin_use=1); internal research/provenance notes, never shown")
f("coords_source", "custom", "text", note="admin-only / hide on front end")
f("lake_count", "custom", INT, "optional range/sort")
f("lake_names", "custom", "textarea", "keyword search")
f("species", "custom", "textarea", "", "free-text species as stated; the filter uses species_tags")
f("species_tags", "custom", "multiselect", "FILTER (multiselect, checkboxes)", "")
f("fishing_type", "custom", "multiselect", "FILTER (multiselect, checkboxes)", "")
for c in ["day_per_angler", "day_1rod", "day_2rod", "day_3rod", "half_day", "night_session",
          "night_24h", "night_48h", "season_ticket", "concession_price", "membership_adult",
          "membership_junior", "membership_concession", "joining_fee", "guest_ticket"]:
    f(c, "custom", NUM, "PRICE filter candidate" if c in ("day_per_angler", "day_1rod", "day_2rod", "membership_adult", "night_24h") else "", "GBP number, no £")
f("close_season", "custom", "textarea", "", "NEW 2026-09-27: close season exactly as stated")
f("trout_ticket_notes", "custom", "textarea", "", "NEW 2026-09-27: blank on every row now, so optional at launch")
for c in ["price_notes", "concessions_notes", "membership_notes", "guest_notes", "open_hours",
          "night_fishing_notes", "max_rods_notes", "dogs_notes", "facilities_notes",
          "bait_rules", "tackle_rules", "key_rules"]:
    f(c, "custom", "textarea")
f("membership_url", "custom", "url"); f("booking_url", "custom", "url")
f("waiting_list", "custom", "text", "", "free text (not a clean select)")
f("night_fishing", "custom", "text", "", "original wording as in the master CSV (yes/no or free text such as 'by permit'). Display/admin only; filter on night_fishing_filter")
f("night_fishing_filter", "custom", "select", "FILTER (select) - advanced search", "NEW 2026-09-27: Yes / No / blank (unknown), derived at build time from night_fishing (+ a stated night price). Options: Yes,No")
f("max_rods", "custom", INT, "optional filter")
f("max_stay", "custom", "text"); f("payment_methods", "custom", "text")
f("disabled_access", "custom", "text", "", "free text, not yes/no")
for c in ["dogs", "toilets", "parking", "cafe", "tackle_shop", "showers"]:
    f(c, "custom", YN, "FILTER (select) optional" if c in ("dogs", "toilets", "parking", "cafe") else "", "")
f("offer_dates", "custom", "text"); f("social_instagram", "custom", "url")
f("data_gaps", "custom", "textarea", "", "admin-only; hide on front end")
f("source_urls", "custom", "textarea", "", "admin-only or show as 'Sources'")
f("source_type", "custom", "select", "admin filter (not public search)", "NEW 2026-09-27: type of the primary source URL (official_council/crt/ea/club/fishery, aggregator, unclear). Admin-only edit, hide on the front end")
f("source_official", "custom", "select", "admin filter (not public search)", "NEW 2026-09-27: yes / no (no = aggregator or unclear source). Admin-only, hidden")
f("last_checked", "custom", "text", "", "ISO date; kept as text (GD date field format untested)")

SELECT_COLS = [c for c, v in F.items() if v["type"] in ("select", "multiselect")]
URL_COLS = [c for c, v in F.items() if v["type"] == "url"]
NUM_COLS = [c for c, v in F.items() if "DECIMAL" in v["type"] or "INTEGER" in v["type"]]
VARCHAR_COLS = [c for c, v in F.items() if v["type"] in ("text", "select", "url", "email", "phone")]
VARCHAR_LIMIT = 254  # assumption - not stated in GD docs; see qa.md


# ---------------------------------------------------------------------------
def sha(path):
    h = hashlib.sha256()
    with open(path, "rb") as fh:
        h.update(fh.read())
    return h.hexdigest()


def take_snapshot():
    """Copy the source files twice, 3 s apart, until both copies match, end with a
    newline and parse with a constant column count. Never writes to the sources."""
    stamp = datetime.datetime.now().strftime("%Y%m%d-%H%M%S")
    dest = os.path.join(LAUNCH, "snapshot", stamp)
    os.makedirs(dest, exist_ok=True)
    for attempt in range(1, 11):
        ok = True
        for name in SOURCES:
            src = os.path.join(SRC_DIR, name)
            a = os.path.join(dest, name)
            b = a + ".check"
            shutil.copyfile(src, a)
            time.sleep(3)
            shutil.copyfile(src, b)
            same = sha(a) == sha(b)
            os.remove(b)
            with open(a, "rb") as fh:
                data = fh.read()
            if not same or not data.endswith(b"\n"):
                ok = False
                break
            with open(a, encoding="utf-8", newline="") as fh:
                rows = list(csv.reader(fh))
            if len({len(r) for r in rows}) != 1:
                ok = False
                break
        if ok:
            return dest, stamp
        print(f"snapshot attempt {attempt}: source still changing, retrying in 10 s", file=sys.stderr)
        time.sleep(10)
    sys.exit("ERROR: could not get a stable snapshot of the source files after 10 attempts")


def read_csv(path):
    with open(path, encoding="utf-8", newline="") as fh:
        rd = csv.DictReader(fh)
        return rd.fieldnames, list(rd)


def write_csv(path, header, rows):
    with open(path, "w", encoding="utf-8", newline="") as fh:
        w = csv.DictWriter(fh, fieldnames=header, quoting=csv.QUOTE_ALL, extrasaction="ignore")
        w.writeheader()
        for r in rows:
            w.writerow({k: r.get(k, "") for k in header})


def has_coords(r):
    try:
        lat, lon = float(r["latitude"]), float(r["longitude"])
    except (ValueError, KeyError):
        return False
    return 49.0 <= lat <= 61.5 and -8.7 <= lon <= 2.0  # UK bounding box sanity check


def split_list(v):
    return [x for x in v.split(",") if x != ""] if v else []


# ---------------------------------------------------------------------------
def pick_trial(rows, n):
    """Deterministic greedy pick: cover counties, venue/booking types, fishing types,
    categories, awkward values; favour many-species rows. Importable rows only."""
    pool = sorted(rows, key=lambda r: r["venue_id"])

    def feats(r):
        s = set()
        s.add("county:" + r["county"])
        s.add("venue_type:" + r["venue_type"])
        s.add("booking_type:" + r["booking_type"])
        for c in split_list(r["post_category"]):
            s.add("cat:" + c)
        for t in split_list(r["fishing_type"]):
            s.add("ft:" + t)
        s.add("night:" + (r.get("night_fishing_filter", r["night_fishing"]) or "blank"))
        s.add("pin:" + r.get("pin_source", ""))
        s.add("src:" + r.get("source_type", ""))
        if not r["species_tags"]:
            s.add("basic_listing:" + r["venue_type"])
        if r.get("close_season"):
            s.add("close_season")
        if not r["street"].strip():
            s.add("blank_street")
        if len(split_list(r["species_tags"])) >= 10:
            s.add("many_species")
        if any(r[c] for c in ("day_1rod", "day_2rod")):
            s.add("rod_prices")
        if r["membership_adult"]:
            s.add("membership_price")
        if any(ord(ch) > 127 for v in r.values() for ch in v):
            s.add("non_ascii")
        if any(len(r[c]) > VARCHAR_LIMIT for c in r if c in F):
            s.add("long_text")
        if r.get("social_instagram") and not re.match(r"https?://", r["social_instagram"]):
            s.add("bad_url")
        return s

    MAX_BLANK_STREET = 3
    def allowed(r, chosen):
        return r["street"].strip() or sum(1 for c in chosen if not c["street"].strip()) < MAX_BLANK_STREET

    chosen, covered = [], set()
    # 1) the venue with most species tags
    most = max(pool, key=lambda r: (len(split_list(r["species_tags"])), r["venue_id"]))
    chosen.append(most); covered |= feats(most)
    # always test basic listings (blank species): one per venue_type where importable, street-filled first
    for vt in sorted({r["venue_type"] for r in pool if not r["species_tags"]}):
        b = sorted([r for r in pool if not r["species_tags"] and r["venue_type"] == vt],
                   key=lambda r: (not r["street"].strip(), r["venue_id"]))
        b = [r for r in b if allowed(r, chosen)]
        if b and len(chosen) < n:
            chosen.append(b[0]); covered |= feats(b[0])
    # 2) greedy set cover
    while len(chosen) < n:
        best, gain = None, 0
        for r in pool:
            if r in chosen or not allowed(r, chosen):
                continue
            g = len(feats(r) - covered)
            if g > gain:
                best, gain = r, g
        if not best:
            break
        chosen.append(best); covered |= feats(best)
    # 3) fill up, balancing counties, preferring more species
    cc = Counter(r["county"] for r in chosen)
    while len(chosen) < n:
        rest = [r for r in pool if r not in chosen and allowed(r, chosen)]
        if not rest:
            break
        r = min(rest, key=lambda r: (cc[r["county"]], -len(split_list(r["species_tags"])), r["venue_id"]))
        chosen.append(r); cc[r["county"]] += 1
    return chosen, covered


# ---------------------------------------------------------------------------
NIGHT_PRICE_COLS = ["night_session", "night_24h", "night_48h"]
NIGHT_TAG = "Night fishing"   # existing post_tags value (pipeline/add.py tags plain 'yes' rows with it)


def night_filter(r):
    """-> (filter value 'Yes'/'No'/'', how, new night_fishing_notes).
    Plain yes/no map straight across. Any other stated value that allows night
    fishing in some form (permit, members, booked, some lakes, appointment,
    lodge guests) is Yes; a value starting with 'no' is No. The original
    wording is prepended to night_fishing_notes. A blank is never Yes unless a
    night price is stated, which is marked 'night price listed'."""
    nf = r.get("night_fishing", "").strip()
    raw = r.get("night_fishing_notes", "")
    notes = raw.strip()
    low = nf.lower()
    def prepend(txt):
        return txt if not notes else f"{txt}; {notes}"
    if low == "yes":
        return "Yes", "yes", raw
    if low == "no":
        return "No", "no", raw
    if nf:
        val = "No" if re.match(r"^no\b", low) else "Yes"
        return val, "variant", prepend(nf)
    for c in NIGHT_PRICE_COLS:
        try:
            if float(r.get(c, "") or 0) > 0:
                return "Yes", "price", prepend("night price listed")
        except ValueError:
            pass
    return "", "blank", raw


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--template")
    ap.add_argument("--category-map")
    ap.add_argument("--street-fallback", action="store_true")
    ap.add_argument("--osm-pins", default=os.path.join(LAUNCH, "osm-pins.csv"))
    ap.add_argument("--osm-min-confidence", choices=["high", "medium"], default="medium")
    ap.add_argument("--official-only", action="store_true")
    ap.add_argument("--trial-size", type=int, default=20)
    ap.add_argument("--trial-tag", default="")
    ap.add_argument("--only-new", default="")
    ap.add_argument("--out", default="wordpress-import-rivers-trout.csv")
    ap.add_argument("--out-no-coords", default="import-rivers-trout-no-coords.csv")
    a = ap.parse_args()
    PROTECTED = {"wordpress-import-full.csv", "wordpress-import-official.csv", "wordpress-import-trial.csv",
                 "import-no-coords.csv", "qa.md", "geodirectory-setup.md", "last-run.json"}
    baseline = None
    if a.only_new:
        for nm in (a.out, a.out_no_coords):
            if os.path.basename(nm) in PROTECTED or os.path.basename(nm) != nm:
                sys.exit(f"ERROR: --only-new output '{nm}' must be a plain new file name in launch/, not a launch file")
        if a.official_only:
            sys.exit("ERROR: --official-only cannot be combined with --only-new")
        bp = a.only_new if os.path.isabs(a.only_new) else os.path.join(WS, a.only_new)
        with open(bp, encoding="utf-8", newline="") as fh:
            first = fh.readline()
        if "venue_id" in first:
            baseline = {r["venue_id"] for r in read_csv(bp)[1]}
        else:
            baseline = {l.strip() for l in open(bp, encoding="utf-8") if l.strip()}
        if not baseline:
            sys.exit("ERROR: --only-new baseline is empty")

    os.makedirs(LAUNCH, exist_ok=True)
    snap, stamp = take_snapshot()
    header, rows = read_csv(os.path.join(snap, "carp-directory.csv"))
    lheader, lakes = read_csv(os.path.join(snap, "carp-lakes.csv"))
    missing = [c for c in REQUIRED_SOURCE_COLS if c not in header]
    if missing:
        sys.exit(f"ERROR: source is missing columns {missing}")

    # ---------------- output header ----------------
    out_header = list(header)
    if "default_category" not in out_header:
        out_header.insert(out_header.index("post_category") + 1, "default_category")
    if "pin_source" not in out_header:
        out_header.insert(out_header.index("longitude") + 1, "pin_source")
    if "night_fishing_filter" not in out_header:
        out_header.insert(out_header.index("night_fishing") + 1, "night_fishing_filter")
    template_note = "none (column order = source order + default_category + pin_source)"
    template_only, data_only = [], []
    if a.template:
        th, _ = read_csv(a.template)
        th = [h.lstrip("\ufeff") for h in th]
        data_only = [c for c in out_header if c not in th]
        template_only = [c for c in th if c not in out_header]
        out_header = th + data_only
        template_note = f"{a.template} ({len(th)} columns)"
    # 2026-09-27: master-CSV-only admin columns, never published or imported
    EXCLUDED_COLS = ["aggregator_listings"]
    out_header = [c for c in out_header if c not in EXCLUDED_COLS]

    catmap = {}
    if a.category_map:
        with open(a.category_map, encoding="utf-8", newline="") as fh:
            for rr in csv.reader(fh):
                if len(rr) >= 2 and rr[1].strip().isdigit():
                    catmap[rr[0].strip()] = rr[1].strip()

    # ---------------- OSM pin overlay ----------------
    pins, pin_skipped = {}, Counter()
    if a.osm_pins and os.path.exists(a.osm_pins):
        ok_conf = {"high"} if a.osm_min_confidence == "high" else {"high", "medium"}
        _, prow = read_csv(a.osm_pins)
        for pr in prow:
            try:
                la, lo = float(pr["latitude"]), float(pr["longitude"])
            except ValueError:
                pin_skipped["unparseable lat/long"] += 1; continue
            if pr.get("confidence") not in ok_conf:
                pin_skipped[f"confidence {pr.get('confidence')} below --osm-min-confidence"] += 1; continue
            if not (49.0 <= la <= 61.5 and -8.7 <= lo <= 2.0):
                pin_skipped["outside UK box"] += 1; continue
            pins[pr["slug"]] = pr
    pin_used = []

    # ---------------- transform (format only) ----------------
    changes = Counter()
    unmapped_cats = Counter()
    out_rows = []
    night_how = {}
    for r in rows:
        o = dict(r)
        o.setdefault("default_category", "")
        if catmap:
            names = split_list(r["post_category"])
            ids = []
            for nme in names:
                if nme in catmap:
                    ids.append(catmap[nme])
                else:
                    unmapped_cats[nme] += 1
            if len(ids) == len(names):
                o["post_category"] = ",".join(ids)
                o["default_category"] = ids[0] if ids else ""
                changes["post_category names -> term IDs"] += 1
        if has_coords(r):
            o["pin_source"] = "postcode"
        elif r["venue_id"] in pins and not r["latitude"].strip() and not r["longitude"].strip():
            pr = pins[r["venue_id"]]
            o["latitude"], o["longitude"] = pr["latitude"], pr["longitude"]
            o["pin_source"] = "osm_approximate"
            pin_used.append((r, pr))
            changes["blank lat/long filled from osm-pins.csv (pin_source=osm_approximate)"] += 1
        else:
            o["pin_source"] = ""
        if a.street_fallback and not r["street"].strip():
            o["street"] = r["post_title"]
            changes["blank street filled with post_title (--street-fallback)"] += 1
        nval, nhow, nnotes = night_filter(r)
        o["night_fishing_filter"] = nval
        night_how[r["venue_id"]] = nhow
        if nnotes != r["night_fishing_notes"]:
            o["night_fishing_notes"] = nnotes
            changes["night_fishing_notes: original night_fishing wording or 'night price listed' prepended"] += 1
        tags = split_list(r["post_tags"])
        if nval == "Yes" and NIGHT_TAG not in tags:
            tags.append(NIGHT_TAG)
            changes[f"post_tags: '{NIGHT_TAG}' added (night_fishing_filter=Yes from a variant or night price)"] += 1
        elif nval != "Yes" and NIGHT_TAG in tags:
            tags.remove(NIGHT_TAG)
            changes[f"post_tags: '{NIGHT_TAG}' removed (night_fishing_filter not Yes)"] += 1
        o["post_tags"] = ",".join(tags)
        out_rows.append(o)

    if baseline is not None:
        all_n = len(rows)
        rows = [r for r in rows if r["venue_id"] not in baseline]
        out_rows = [o for o in out_rows if o["venue_id"] not in baseline]
        pin_used = [(r, pr) for r, pr in pin_used if r["venue_id"] not in baseline]
        print(f"--only-new: {len(rows)} new venues of {all_n} (baseline {len(baseline)} venue_ids)", file=sys.stderr)
    out_by_id = {o["venue_id"]: o for o in out_rows}
    good = [o for o in out_rows if has_coords(o)]
    nocoord = [o for o in out_rows if not has_coords(o)]

    if baseline is not None:
        write_csv(os.path.join(LAUNCH, a.out), out_header, good)
        write_csv(os.path.join(LAUNCH, a.out_no_coords), out_header, nocoord)
        return only_new_report(a, stamp, rows, out_rows, good, nocoord, pin_used, lakes, out_header, changes)

    write_csv(os.path.join(LAUNCH, "wordpress-import-full.csv"), out_header, good)
    write_csv(os.path.join(LAUNCH, "import-no-coords.csv"), out_header, nocoord)

    official = [o for o in good if o.get("source_official", "yes") == "yes"]
    if a.official_only:
        write_csv(os.path.join(LAUNCH, "wordpress-import-official.csv"), out_header, official)
    elif os.path.exists(os.path.join(LAUNCH, "wordpress-import-official.csv")):
        os.remove(os.path.join(LAUNCH, "wordpress-import-official.csv"))   # never leave a stale official file behind
    trial, covered = pick_trial(official if a.official_only else good, a.trial_size)
    trial_rows = []
    for t in trial:
        t2 = dict(t)
        if a.trial_tag:
            t2["post_tags"] = ",".join(split_list(t2["post_tags"]) + [a.trial_tag])
        trial_rows.append(t2)
    write_csv(os.path.join(LAUNCH, "wordpress-import-trial.csv"), out_header, trial_rows)

    # ---------------- QA ----------------
    issues = []  # (severity, venue_id, column, problem, value excerpt)
    def issue(sev, r, col, prob, val=""):
        v = val if len(val) <= 80 else val[:77] + "..."
        issues.append((sev, r.get("venue_id", ""), col, prob, v))

    postcode_re = re.compile(r"^[A-Z]{1,2}[0-9][A-Z0-9]? ?[0-9][A-Z]{2}$", re.I)
    email_re = re.compile(r"^[^@\s,;]+@[^@\s,;]+\.[A-Za-z]{2,}$")
    phone_re = re.compile(r"^[0-9 +()]+$")
    num_re = re.compile(r"^\d+(\.\d{1,2})?$")
    odd_re = re.compile(r"[\x00-\x08\x0b\x0c\x0e-\x1f\x7f\u00a0\u200b-\u200f\u2028\u2029\ufeff]")
    title_count = Counter(r["post_title"] for r in rows)
    vid_count = Counter(r["venue_id"] for r in rows)
    select_extra = {}

    for r in rows:
        if r.get("ID"):
            issue("BLOCKER", r, "ID", "ID is filled - would UPDATE/overwrite an existing post instead of creating one", r["ID"])
        for c in ["post_title", "post_content", "post_category", "post_type", "city", "region", "country"]:
            if not r[c].strip():
                issue("BLOCKER", r, c, "mandatory field blank (core import doc)")
        if not has_coords(r):
            if r["latitude"] or r["longitude"]:
                issue("EXCLUDED", r, "latitude/longitude", "coordinates present but not valid UK decimals", f'{r["latitude"]},{r["longitude"]}')
        if not r["street"].strip() and has_coords(out_by_id[r["venue_id"]]) and not a.street_fallback:
            issue("RISK", r, "street", "blank street - GD core doc says address 'cannot be blank' (business name allowed)")
        if r["post_status"] not in ("publish", "draft"):
            issue("RISK", r, "post_status", "not publish/draft", r["post_status"])
        if r["post_type"] != "gd_place":
            issue("RISK", r, "post_type", "not gd_place", r["post_type"])
        if r["country"] != "United Kingdom":
            issue("RISK", r, "country", "country name not 'United Kingdom'", r["country"])
        if r["zip"] and not postcode_re.match(r["zip"].strip()):
            issue("RISK", r, "zip", "does not look like a UK postcode", r["zip"])
        if "terminated" in r.get("coords_source", ""):
            issue("CHECK", r, "coords_source", "coordinates come from a TERMINATED postcode record - check the pin", r["coords_source"])
        if title_count[r["post_title"]] > 1:
            issue("CHECK", r, "post_title", "duplicate title", r["post_title"])
        if vid_count[r["venue_id"]] > 1:
            issue("BLOCKER", r, "venue_id", "duplicate venue_id", r["venue_id"])
        for c in r:
            v = r[c]
            if c is None:
                issue("BLOCKER", r, "(extra)", "row has more cells than the header")
                continue
            if v != v.strip():
                issue("CHECK", r, c, "leading/trailing whitespace", repr(v[:40]))
            if "\n" in v or "\r" in v:
                issue("CHECK", r, c, "line break inside the value (fine for textarea; LibreOffice keeps it)", v)
            if odd_re.search(v):
                issue("RISK", r, c, "control / invisible character (NBSP, zero-width, BOM...)", repr(v[:60]))
            if any(ord(ch) > 0xFFFF for ch in v):
                issue("RISK", r, c, "4-byte character (emoji) - needs utf8mb4 database", v)
            if v[:1] in ("=", "@") and c not in ("email",):
                issue("CHECK", r, c, "starts with = or @ - spreadsheet may treat as formula", v)
            if c in VARCHAR_COLS and len(v) > VARCHAR_LIMIT:
                issue("RISK", r, c, f"{len(v)} chars - over {VARCHAR_LIMIT} for a text/select/url field (make it textarea)", v)
            if c in ("post_title",) and len(v) > 100:
                issue("CHECK", r, c, f"long title ({len(v)} chars)", v)
        for c in URL_COLS:
            v = r.get(c, "")
            if v and not re.match(r"^https?://[^\s,;]+$", v):
                issue("RISK", r, c, "not a single http(s):// URL - GD url fields require http:// or https://", v)
        if r["email"] and not email_re.match(r["email"]):
            issue("RISK", r, "email", "not a single valid email address", r["email"])
        if r["phone"] and not phone_re.match(r["phone"]):
            issue("CHECK", r, "phone", "phone contains characters other than digits/space/+()", r["phone"])
        for c in NUM_COLS:
            v = r.get(c, "")
            if v and not num_re.match(v):
                issue("RISK", r, c, "not a plain number (breaks a DECIMAL/INTEGER field)", v)
            if v and "INTEGER" in F[c]["type"] and "." in v:
                issue("RISK", r, c, "decimal in an integer field", v)
        for t in split_list(r["species_tags"]):
            if t not in SPECIES_VOCAB:
                issue("BLOCKER", r, "species_tags", "value not in the fixed vocabulary", t)
        for t in split_list(r["fishing_type"]):
            if t not in FISHING_TYPES:
                issue("BLOCKER", r, "fishing_type", "value not in {Carp,Coarse,Match,Specimen}", t)
        if ", " in r["species_tags"] or ", " in r["fishing_type"]:
            issue("RISK", r, "species_tags/fishing_type", "space after comma - option match may fail")
        if not r["species_tags"] and BASIC_GAP not in r["data_gaps"]:
            issue("RISK", r, "species_tags", "blank but not marked 'species not stated' in data_gaps (not a recognised basic listing)")
        if r["species_tags"] and BASIC_GAP in r["data_gaps"]:
            issue("CHECK", r, "data_gaps", "says 'species not stated' but species_tags is filled")
        if night_how.get(r["venue_id"]) == "no" and any(r.get(c) for c in NIGHT_PRICE_COLS):
            issue("CHECK", r, "night_fishing", "night_fishing is 'no' but a night price is stated", ",".join(r[c] for c in NIGHT_PRICE_COLS))
        for c in ("venue_type", "booking_type", "county", "dogs", "toilets", "parking", "cafe",
                  "tackle_shop", "showers", "pin_source"):
            if "," in r.get(c, ""):
                issue("RISK", r, c, "value contains a comma - cannot be a GD select option (options are comma-separated)", r[c])
        for cat in split_list(r["post_category"]):
            if "&" in cat:
                pass  # reported once in summary

    # lakes file checks
    venue_ids = {r["venue_id"] for r in rows}
    orphan_lakes = [l for l in lakes if l["venue_id"] not in venue_ids]
    lakes_blank_species = [l for l in lakes if not l.get("species_tags", "").strip()]

    # ---------------- value inventories for setup.md ----------------
    def values(col, multi=False):
        cnt = Counter()
        for r in rows:
            if multi:
                for t in split_list(r[col]):
                    cnt[t] += 1
            elif r[col] != "":
                cnt[r[col]] += 1
        return cnt
    inv = {
        "venue_type": values("venue_type"), "booking_type": values("booking_type"),
        "county": values("county"), "night_fishing": values("night_fishing"),
        "species_tags": values("species_tags", True), "fishing_type": values("fishing_type", True),
        "post_category": values("post_category", True),
    }
    for c in ["dogs", "toilets", "parking", "cafe", "tackle_shop", "showers"]:
        inv[c] = values(c)
    blanks = {c: sum(1 for r in rows if r[c] == "") for c in inv if c in header}

    def ordered_species(cnt):
        return [s for s in SPECIES_VOCAB if s in cnt] + sorted(s for s in cnt if s not in SPECIES_VOCAB)

    # ---------------- write qa.md ----------------
    now = datetime.datetime.now().strftime("%Y-%m-%d %H:%M")
    sev_order = {"BLOCKER": 0, "EXCLUDED": 1, "RISK": 2, "CHECK": 3}
    issues.sort(key=lambda x: (sev_order[x[0]], x[2], x[1]))
    by_sev = Counter(i[0] for i in issues)
    by_prob = Counter((i[0], i[2], i[3]) for i in issues)
    nocoord_by_county = Counter(r["county"] for r in nocoord)
    good_by_county = Counter(r["county"] for r in good)
    blank_street_good = sum(1 for r in good if not r["street"].strip())

    L = []
    L.append("# QA report: GeoDirectory import build\n")
    L.append(f"Generated {now} (Europe/London) by `build_import.py`, from snapshot `launch/snapshot/{stamp}/`.")
    L.append("This file is regenerated on every run. Source files were read only.\n")
    L.append("## Counts\n")
    L.append("| | rows |\n|---|---|")
    L.append(f"| Venues in carp-directory.csv (snapshot) | {len(rows)} |")
    L.append(f"| **wordpress-import-full.csv** (have lat/long) | **{len(good)}** |")
    L.append(f"| import-no-coords.csv (held back, no lat/long) | {len(nocoord)} |")
    L.append(f"| wordpress-import-trial.csv | {len(trial_rows)} |")
    L.append(f"| &nbsp;&nbsp;of import-full: pin_source=postcode | {sum(1 for r in good if r['pin_source'] == 'postcode')} |")
    L.append(f"| &nbsp;&nbsp;of import-full: pin_source=osm_approximate | {sum(1 for r in good if r['pin_source'] == 'osm_approximate')} "
             f"(high {sum(1 for _, p in pin_used if p['confidence'] == 'high')}, medium {sum(1 for _, p in pin_used if p['confidence'] == 'medium')}) |")
    L.append(f"| Rows in wordpress-import-full.csv with a blank street | {blank_street_good} |")
    basic = [r for r in rows if not r["species_tags"] and BASIC_GAP in r["data_gaps"]]
    L.append(f"| Basic listings (blank species, data_gaps '{BASIC_GAP}') | {len(basic)} ({sum(1 for r in basic if has_coords(out_by_id[r['venue_id']]))} importable) |")
    L.append(f"| Lakes in carp-lakes.csv (not imported; reference only) | {len(lakes)} |")
    if "source_type" in header:
        L.append(f"| wordpress-import-official.csv (source_official=yes, importable) | {len(official)}{'' if a.official_only else ' (file not written: run with --official-only)'} |")
    L.append(f"| Lakes whose venue_id is not in the venue file | {len(orphan_lakes)} |")
    L.append(f"| Lakes with blank species_tags | {len(lakes_blank_species)} |")
    L.append(f"| Columns in the import files | {len(out_header)} |")
    L.append("")
    L.append("| County | import-full | no-coords | total |\n|---|---|---|---|")
    for c in sorted(set(good_by_county) | set(nocoord_by_county)):
        L.append(f"| {c} | {good_by_county[c]} | {nocoord_by_county[c]} | {good_by_county[c] + nocoord_by_county[c]} |")
    L.append("")
    if "source_type" in header:
        L.append("| source_type | all venues | importable | no-coords |\n|---|---|---|---|")
        for t in ["official_council", "official_crt", "official_ea", "official_club", "official_fishery", "aggregator", "unclear"]:
            L.append(f"| {t} | {sum(1 for r in rows if r['source_type'] == t)} | {sum(1 for r in good if r['source_type'] == t)} | {sum(1 for r in nocoord if r['source_type'] == t)} |")
        nonoff = [r for r in rows if r.get("source_official") != "yes"]
        L.append(f"\nNon-official rows (source_official=no): {len(nonoff)}" + ("" if not nonoff else ": " + "; ".join(f"{r['venue_id']} ({r['source_type']})" for r in nonoff)))
        L.append("")
    L.append("| night_fishing_filter | all venues | wordpress-import-full | no-coords |\n|---|---|---|---|")
    for v in ["Yes", "No", ""]:
        L.append(f"| {v or '(blank = unknown)'} | {sum(1 for o in out_rows if o['night_fishing_filter'] == v)} | {sum(1 for o in good if o['night_fishing_filter'] == v)} | {sum(1 for o in nocoord if o['night_fishing_filter'] == v)} |")
    hw = Counter(night_how.values())
    L.append(f"\nHow Yes was reached: plain yes {hw['yes']}, free-text variant {hw['variant']}, night price only {hw['price']} (notes start 'night price listed'): "
             + ", ".join(sorted(k for k, v in night_how.items() if v == "price")) + ".\n")
    L.append("## Transformations applied\n")
    L.append("- Output is UTF-8 (no BOM), comma-separated, every field in double quotes (GD core doc: separator MUST be comma, delimiter MUST be double quote, file MUST be UTF-8).")
    L.append("- Added an empty `default_category` column after `post_category` (filled only when `--category-map` is used).")
    L.append(f"- Column template: {template_note}.")
    if template_only:
        L.append(f"- Template columns with no data (written blank): {', '.join(template_only)}")
    if data_only:
        L.append(f"- **Data columns NOT in the template (appended at the end - create these fields or they will be ignored/fail):** {', '.join(data_only)}")
    if changes:
        for k, v in changes.items():
            L.append(f"- {k}: {v} rows")
    else:
        L.append("- No data values were changed.")
    if unmapped_cats:
        L.append(f"- **Categories missing from the category map (those rows kept names):** {dict(unmapped_cats)}")
    L.append("")
    L.append("## OSM approximate pins (overlay)\n")
    L.append(f"- Overlay file: `{a.osm_pins}` ({'found' if os.path.exists(a.osm_pins or '') else 'NOT FOUND'}), minimum confidence `{a.osm_min_confidence}`. {len(pin_used)} venues with blank lat/long got an OSM pin and moved into wordpress-import-full.csv.")
    if pin_skipped:
        L.append(f"- Overlay rows not used: {dict(pin_skipped)}")
    L.append("- Only `latitude`, `longitude` and the new `pin_source` column differ from the source for these rows. `zip`, `coords_source` and `location_notes` are unchanged, so some `location_notes` still say 'no postcode, so no coordinates'. `pin_source` is the field to trust. Update the notes in the master file when the county process is finished.")
    L.append("- The pins are the centroid of the matched lake polygon (for canals, a point on the named canal near the stated town). They are approximate and not swim-accurate.")
    L.append("- OSM data is ODbL: the site must show '© OpenStreetMap contributors'. See geodirectory-setup.md.\n")
    if pin_used:
        L.append("| venue_id | OSM feature | confidence | lat,long |\n|---|---|---|---|")
        for r, pr in sorted(pin_used, key=lambda x: x[0]["venue_id"]):
            L.append(f"| {r['venue_id']} | [{pr['osm_name']}](https://www.openstreetmap.org/{pr['osm_type']}/{pr['osm_id']}) | {pr['confidence']} | {pr['latitude']},{pr['longitude']} |")
        L.append("")
    L.append("## Rows excluded from wordpress-import-full.csv and why\n")
    unm = {}
    um_path = os.path.join(LAUNCH, "osm-unmatched.csv")
    if os.path.exists(um_path):
        for u in read_csv(um_path)[1]:
            unm[u["slug"]] = u["reason"]
    L.append(f"{len(nocoord)} rows still have no latitude/longitude after the OSM overlay, so they are in `import-no-coords.csv` instead. "
             "The GD core import doc lists `post_latitude`/`post_longitude` as mandatory location fields "
             f"({DOCS['core']}). With the OpenStreetMap provider there is no Google geocoding to fill them. Coordinates were not invented. "
             "Every one of these rows also has a blank `zip`, because the coordinates are postcode centroids and no official postcode was found.\n")
    L.append("To publish them later: set the pin by hand in wp-admin from the club's official directions, or add an official postcode to the master file and re-run.\n")
    L.append("| venue_id | title | county | venue_type | OSM matcher result |\n|---|---|---|---|---|")
    for r in sorted(nocoord, key=lambda r: (r["county"], r["venue_id"])):
        why = unm.get(r["venue_id"], "not processed yet: run osm_pins.py")
        why = why.replace("|", "/")
        L.append(f"| {r['venue_id']} | {r['post_title']} | {r['county']} | {r['venue_type']} | {why} |")
    L.append("")
    L.append("## Values that could break or degrade the import\n")
    L.append("Severity: **BLOCKER** will fail or corrupt data. **RISK** may fail or be stripped depending on field setup. **CHECK** is worth a look but will import.\n")
    L.append(f"Totals: {dict(by_sev) if by_sev else 'none'}\n")
    L.append("### Summary by problem\n")
    L.append("| severity | column | problem | rows |\n|---|---|---|---|")
    for (sev, col, prob), n in sorted(by_prob.items(), key=lambda x: (sev_order[x[0][0]], -x[1])):
        L.append(f"| {sev} | {col} | {prob} | {n} |")
    L.append("")
    L.append("### Global checks\n")
    amp = [c for c in inv["post_category"] if "&" in c]
    L.append(f"- Prices / numeric columns ({', '.join(NUM_COLS)}): "
             + ("all plain numbers." if not any(i[3].startswith('not a plain number') for i in issues) else "see table above."))
    L.append("- Category names contain no commas (GD: 'Categories with commas will make your import fail').")
    if amp:
        L.append(f"- **Category with `&`: {amp}.** WordPress stores it as `&amp;`, so a match by NAME at import may fail. "
                 "Test this in the trial (it includes a canal row). If it fails, use the category map (term IDs) or the slug.")
    L.append("- species_tags and fishing_type use only the fixed vocabularies, comma-separated with no spaces.")
    L.append(f"- Basic listings: {len(basic)} rows have blank species and species_tags. Their fishing_type is {dict(Counter(r['fishing_type'] for r in basic))} (tags.py forces 'Coarse' for basic listings). Blank cells import as empty fields, as long as species/species_tags are NOT set to 'Is required' in GeoDirectory (see setup). By venue_type: {dict(Counter(r['venue_type'] for r in basic))}.")
    nf = Counter(r["night_fishing"] for r in rows if r["night_fishing"].strip().lower() not in ("", "yes", "no"))
    L.append(f"- night_fishing is imported as text (original wording). The filter is the derived `night_fishing_filter` (Yes/No/blank). {sum(nf.values())} rows have free-text values ({len(nf)} distinct), mapped as: "
             + "; ".join(f"'{v}' -> {night_filter({'night_fishing': v})[0]}" for v in sorted(nf)) + ". The original wording is prepended to night_fishing_notes in the import files.")
    L.append("- No `ID` values, so every row creates a NEW listing. **Importing the trial and then the full file will duplicate the trial venues.** Delete the trial listings first, or remove them from the full file.")
    L.append(f"- Text length check uses {VARCHAR_LIMIT} chars for text/select/url fields. That is an assumption: GD docs do not state the limit. Long values in textarea fields are fine.")
    L.append("- Line endings: CRLF (Python csv default). No blank lines (GD tip: 'CSV file should not have blank lines').")
    L.append("")
    L.append("### Row-level detail\n")
    L.append("| severity | venue_id | column | problem | value |\n|---|---|---|---|---|")
    for sev, vid, col, prob, v in issues:
        if prob.startswith("blank street"):
            continue  # listed below
        v = v.replace("|", "\\|").replace("\n", " ")
        L.append(f"| {sev} | {vid} | {col} | {prob} | {v} |")
    bs = [r for r in good if not r["street"].strip()]
    if bs and not a.street_fallback:
        L.append("")
        L.append(f"### Blank street in wordpress-import-full.csv ({len(bs)} rows)\n")
        L.append("The GD core doc says the street 'can be the actual street address, or the name of the Business ... it just cannot be blank'. "
                 "The trial contains some of these rows so you can see whether V2 accepts them. If it rejects them, re-run with `--street-fallback`, which puts the venue name in `street`.\n")
        L.append(", ".join(r["venue_id"] for r in bs))
    L.append("")
    L.append("## Trial file composition\n")
    L.append("| venue_id | county | venue_type | booking_type | categories | fishing_type | #species | street blank |\n|---|---|---|---|---|---|---|---|")
    for r in trial:
        L.append(f"| {r['venue_id']} | {r['county']} | {r['venue_type']} | {r['booking_type']} | {r['post_category']} | {r['fishing_type']} | {len(split_list(r['species_tags']))} | {'yes' if not r['street'].strip() else ''} |")
    L.append("")
    L.append("No rows without coordinates are in the trial. The docs list lat/long as mandatory, so those rows are not importable as they stand.")
    if a.trial_tag:
        L.append(f"Trial rows have the extra tag `{a.trial_tag}` in post_tags, so you can find and bulk-delete them.")
    with open(os.path.join(LAUNCH, "qa.md"), "w", encoding="utf-8") as fh:
        fh.write("\n".join(L) + "\n")

    # ---------------- write geodirectory-setup.md ----------------
    S = []
    S.append("# GeoDirectory setup checklist: carp & coarse directory\n")
    S.append(f"Generated {now} (Europe/London) from {len(rows)} venues. **Allowed values below come from the data.** Re-run `build_import.py` after new counties are added, then add any new values to the select/multiselect fields before importing.\n")
    S.append("Items marked **TEST** are not settled by the official docs and need a check on the real site. The trial import is for exactly that.\n")
    S.append("## 0. Before anything else\n")
    S.append("1. **Maps:** GeoDirectory > Settings > General > Maps API = **OpenStreetMap**. Keep the '© OpenStreetMap contributors' attribution.")
    S.append("   - **ODbL attribution (required):** some map pins (`pin_source` = `osm_approximate`) were derived from OpenStreetMap data, which is licensed under the Open Database License. The site must credit **'© OpenStreetMap contributors'** with a link to https://www.openstreetmap.org/copyright. Leaflet with OSM tiles usually shows this credit already in the bottom-right corner of every map, which covers it on map pages. Check that the theme or CSS doesn't hide it. Also add one line to the site footer or an 'About the data' page, e.g. 'Some venue locations are approximate and derived from © OpenStreetMap contributors (ODbL)', because pins can appear on pages without a map.")
    S.append(f"2. **Default location / Location Manager:** the V2 import doc says: 'Enable the Location Manager if you have listings outside your default location. (Failure to enable the Location Manager will result in all your listings being added to the default location)' ({DOCS['v2ie']}). The venues are in {len(inv['county'])} counties, so **the owner must decide**: install the Location Manager add-on (paid) before importing, or accept a single default location and rely on the `county` custom field for county filtering. **TEST** how listings show without it.")
    S.append(f"3. **CSV upload:** WordPress may block CSV uploads. The V2 doc suggests the 'Disable Real MIME Check' plugin as a temporary fix ({DOCS['v2ie']}).")
    S.append(f"4. **Advanced Search add-on** (paid) is needed for custom-field filters on the search page ({DOCS['advfilter']}). Core search alone has no species/price filters.")
    S.append("5. Never open and re-save the CSVs in Excel. The GD docs say to use LibreOffice or OpenOffice only.\n")
    S.append("## 1. Categories (Places > Categories). Create these BEFORE importing\n")
    S.append(f"GD: 'Categories are required. Each category requires the Name, slug, and a map icon. Any category referenced in your import must first be created' ({DOCS['v2ie']}). The data already uses the categories below, so create them with these exact names (the build does not rename them):\n")
    S.append("| category name (exact) | suggested slug | listings |\n|---|---|---|")
    for c, n in sorted(inv["post_category"].items(), key=lambda x: -x[1]):
        slug = re.sub(r"[^a-z0-9]+", "-", c.lower().replace("&", "")).strip("-")
        S.append(f"| {c} | {slug} | {n} |")
    S.append("")
    S.append("- Give each category a map icon. Suggestion: one colour per category so the OSM map is readable.")
    S.append("- The first category in `post_category` becomes the default. The source guide says GD uses the first category when `default_category` is blank. **TEST**: the V2 tips page says category IDs go in both `post_category` and `default_category`, and the older core doc says names or slugs are accepted. If the trial import fails on categories, export the categories to get their term IDs, write `category-map.csv` (`name,term_id`), and re-run with `--category-map category-map.csv`.")
    S.append("- `Canal & River Trust` contains `&`. **TEST** that it matches on import (WordPress stores `&amp;`).")
    S.append("- **Fishing type and venue type are not categories.** They are multiselect/select custom fields (below), so they can be filtered together. Making fishing_type categories as well would change post_category values, which is the owner's call.\n")
    S.append("## 2. Custom fields (Places > Settings > Custom Fields). Create BEFORE importing\n")
    S.append(f"The **Field Key** is the import/export column name ('also used as the column name when listings are imported and exported', {DOCS['fields']}), so it must match the column exactly. Built-in columns (ID, post_*, street, street2, city, region, country, zip, latitude, longitude, default_category) need no field.\n")
    S.append(f"**Column names, TEST:** the older core import doc names the address columns `post_address`, `post_city`, `post_region`, `post_country`, `post_latitude`, `post_longitude` ({DOCS['core']}). The files here use the V2-style names from the source (`street`, `city`, `region`, `country`, `zip`, `latitude`, `longitude`). The V2 docs say to use the header from your own site's export ({DOCS['v2ie']}), so export one test listing and re-run with `--template` to make the names and order match your site.\n")
    S.append("| field key | GD field type | search / filter | notes |\n|---|---|---|---|")
    for c in out_header:
        if c not in F:
            S.append(f"| {c} | ? | | not in the field plan; column from template or new in the source |")
            continue
        v = F[c]
        if v["kind"] == "core":
            continue
        kind = " (predefined field, add it if it's not on the form)" if v["kind"] == "predef" else ""
        S.append(f"| `{c}` | {v['type']}{kind} | {v['search']} | {v['note']} |")
    S.append("")
    S.append("### Option values for select / multiselect fields (paste into 'Option Values')\n")
    S.append(f"GD: 'The option values that you specify should be comma-separated' ({DOCS['options']}). Options cannot contain commas, and none of these do. Values must match the CSV **exactly**, including case and spaces.\n")
    def optline(key, vals, extra=""):
        S.append(f"**{key}**{extra}\n```\n{','.join(vals)}\n```")
    optline("species_tags (multiselect)", ordered_species(inv["species_tags"]),
            f" - {len(inv['species_tags'])} values in use, in vocabulary order. Paste this list as it stands.")
    S.append(f"Full {len(SPECIES_VOCAB)}-value vocabulary (format-guide 2026-09-27). Pasting it now means new river/trout rows need no field change. Not yet used in the data: {', '.join(s for s in SPECIES_VOCAB if s not in inv['species_tags']) or 'none'}.\n```\n{','.join(SPECIES_VOCAB)}\n```")
    optline("fishing_type (multiselect)", FISHING_TYPES,
            f" - in use now: {', '.join(t for t in FISHING_TYPES if t in inv['fishing_type'])}; not yet used: {', '.join(t for t in FISHING_TYPES if t not in inv['fishing_type']) or 'none'}. Include all seven so future rows import")
    optline("venue_type (select)", VENUE_TYPES + sorted(v for v in inv["venue_type"] if v not in VENUE_TYPES),
            " - you can show friendlier labels with GD's `value : label` style (see the multiselect example in the options doc). **TEST** that import still matches on the value.")
    optline("booking_type (select)", sorted(inv["booking_type"]))
    optline("county (select)", sorted(inv["county"]), " - grows as counties are added")
    optline("pin_source (select)", ["postcode", "osm_approximate"],
            " - where the map pin comes from. Make it admin-only edit. Optionally show it (or a CSS badge) so visitors know an `osm_approximate` pin is approximate")
    nfc = Counter(o["night_fishing_filter"] for o in out_rows)
    optline("night_fishing_filter (select)", ["Yes", "No"],
            f" - now Yes {nfc['Yes']}, No {nfc['No']}, blank (unknown) {nfc['']}. Create as a **Select** field, tick 'Include this field in search' / add it on the Search tab (Advanced Search), and show it in the advanced search drawer")
    S.append("**Night fishing filter (2026-09-27).** `night_fishing_filter` is built at import time from the master `night_fishing` column: plain yes/no map to Yes/No; any free-text value that allows night fishing in some form (by permit, members only, booked, some lakes only, by appointment, lodge guests only) is **Yes**, and a value starting with 'no' is **No**. For those rows the original wording is prepended to `night_fishing_notes`, so no detail is lost. A blank stays blank (unknown) unless a night price (`night_session`/`night_24h`/`night_48h`) is stated; then it is Yes and the notes start with 'night price listed'. Yes rows also get the existing `Night fishing` tag in `post_tags`. "
             "Leave the blank option unticked/unused: blank means 'not stated', not 'no'. Label the search field 'Night fishing allowed'. `night_fishing` itself is kept as a **text** field (original wording, optional to display) because some values contain commas and can't be select options.\n")
    for c in ["dogs", "toilets", "parking", "cafe", "tackle_shop", "showers"]:
        optline(f"{c} (select)", ["yes", "no"] + sorted(v for v in inv[c] if v not in ("yes", "no")),
                f" - {blanks.get(c, 0)} blank; values in the data now: {', '.join(sorted(inv[c])) or 'none'} (include `no` anyway for future rows)")
    S.append("")
    S.append("Use **Select, not Checkbox**, for the yes/no facility fields. The data holds the words `yes`/`no`, and a GD checkbox stores 1/0, so the words would not import cleanly. **TEST** one row.\n")
    S.append("### Multiselect values in the CSV\n")
    S.append("- species_tags and fishing_type cells look like `Carp,Bream,Perch,Roach,Tench`: comma-separated, no spaces.")
    S.append(f"- **Uncertain / TEST:** no official GD page found states the CSV separator for multiselect cells in so many words. The evidence for a comma: option values are comma-separated ({DOCS['options']}), multiple categories in `post_category` are comma-separated ({DOCS['core']}), and options may not contain commas. Confirm it by filling a multiselect on a test listing, exporting it, and checking the cell. The trial file has rows with up to {max(len(split_list(r['species_tags'])) for r in trial)} tags.")
    S.append("- Search on a multiselect generally matches listings that have ANY of the ticked values. **TEST** whether the owner wants ANY or ALL for species.\n")
    S.append("### Basic listings (council / Canal & River Trust waters with species not stated)\n")
    S.append(f"- {len(basic)} venues ({dict(Counter(r['venue_type'] for r in basic))}) have blank `species` and `species_tags` (fishing_type is set to {', '.join(sorted({r['fishing_type'] for r in basic}))} by the pipeline's basic-listing rule), and `data_gaps` contains '{BASIC_GAP}'. They are real, official waters. The species just aren't published.")
    S.append("- **Import:** don't tick 'Is required' on `species` or `species_tags` (or `fishing_type`, to be safe). Blank cells then import as empty fields. **TEST**: the trial file includes basic listings.")
    S.append("- **Search:** they won't match any species filter, which is correct. They do match fishing type 'Coarse'. They still appear for keyword, county, category, near-me and map searches.")
    S.append("- **Display:** GD hides empty fields, so show a note instead. Add a GD Post Badge to the details page and the archive item template: "
             "`[gd_post_badge key=\"species_tags\" condition=\"is_empty\" badge=\"Species not yet confirmed\" bg_color=\"#6c757d\" txt_color=\"#ffffff\"]` "
             "(Post Badge supports 'is empty': https://wpgeodirectory.com/docs-v2/design/gd-badge/ , https://wpgeodirectory.com/documentation/article/core-widgets/gd-post-badge/). "
             "GD adds the class `geodir-badge-species_tags-is_empty`, which you can use for styling. Suggested detail-page line: 'Species not yet confirmed. Check with the council / Canal & River Trust before fishing.' **TEST** the badge on a trial basic listing.\n")
    S.append("### New columns since the last run (2026-09-27)\n")
    S.append("- `river_name` (text), `stretch_description` (textarea), `trout_ticket_notes` (textarea): blank on every row. You can create them now (inactive/hidden) or leave them out at launch. With `--template`, a column the site doesn't have is listed in qa.md and will be ignored/fail, so create them or rebuild without them later.")
    S.append(f"- `close_season` (textarea): **{sum(1 for r in rows if r.get('close_season'))} rows are filled**, so it isn't blank. Create it and show it on the details page.")
    S.append("- venue_type gains `river_stretch` and `trout_fishery` (not used yet). fishing_type gains Trout, Game and River. The species vocabulary gains Bleak, Minnow, Zander and the trout/salmon/grayling kinds.\n")
    if "source_type" in header:
        S.append("### Source fields and launching official-only (copyright caution)\n")
        S.append(f"- `source_type` (select, admin-only edit, not shown publicly). Options: `official_council,official_crt,official_ea,official_club,official_fishery,aggregator,unclear`. Now: {dict(Counter(r['source_type'] for r in rows))}.")
        S.append("- `source_official` (select, admin-only, hidden). Options: `yes,no`. `no` means an aggregator or unclear source.")
        S.append("- For admin filtering: GD's wp-admin listing screen isn't documented as filtering by custom fields. **TEST.** The reliable filter is the CSV itself: filter source_type/source_official in LibreOffice before importing, or use the flag below. You can also add them as Advanced Search fields restricted to admins only if your theme allows it.")
        S.append(f"- **Official-only launch:** `python3 /workspace/launch/build_import.py --official-only` also writes `wordpress-import-official.csv` (import-full rows with source_official=yes; {len(official)} rows now) and draws the trial from official rows only. Import `wordpress-import-official.csv` instead of `wordpress-import-full.csv`. Later you can import the remaining rows: they have blank IDs, so only import rows NOT already imported, or duplicates will be created.\n")
    S.append("### Number / price fields\n")
    S.append(f"- All prices are plain GBP numbers (no £). Create them as Text fields with Field Data Type DECIMAL. The GD docs say the data type 'can have an effect on which options are available for custom search' ({DOCS['fields']}). You can also use GD's predefined Price field and set the currency to £.")
    S.append("- **Price filter decision for the owner:** there is no single 'price' column. Day prices are split across `day_per_angler`, `day_1rod`, `day_2rod` and `day_3rod`, and members-only clubs have `membership_adult` instead. Options: (a) filter on `day_per_angler` and `membership_adult` separately; (b) add a derived 'day ticket from £' column later (not done, because it would mean creating new values from mixed rod counts). Coverage in this data: "
             + ", ".join(f"{c} {sum(1 for r in rows if r[c])}" for c in ['day_per_angler', 'day_1rod', 'day_2rod', 'day_3rod', 'night_24h', 'membership_adult']) + ".")
    S.append("- **TEST** which input types Advanced Search offers for DECIMAL fields on your version (range/slider vs select ranges). The official docs pages checked don't list them.\n")
    S.append("### URL fields\n")
    S.append(f"- website, facebook, booking_url, membership_url, social_instagram. 'Validation for the format is built in, so http:// or https:// is required' ({DOCS['fields']}). See qa.md for any value without it.\n")
    S.append("\n**Deliberately excluded:** `aggregator_listings` (the aggregator domains/URLs that listed each venue) is an admin record kept only in the master carp-directory.csv. It is dropped from wordpress-import-full/-trial/-official.csv and must NOT be created as a GeoDirectory field or published.\n")
    S.append("## 3. Suggested search / filter setup (Places > Settings > Search, Advanced Search add-on)\n")
    S.append(f"Add the fields to the Search tab and save each one ({DOCS['advfilter']}). For the Category filter, the Advanced Search doc says only the SELECT input type can appear in the main search bar ({DOCS['advsearch']}). Assume the same for other fields until you've tested it.\n")
    S.append("| order | field | input | where |\n|---|---|---|---|")
    S.append("| 1 | keyword + near (core) | text + near-me/radius | main bar |")
    S.append("| 2 | `county` | select | main bar |")
    S.append("| 3 | `species_tags` | checkboxes (multiselect) | advanced drawer |")
    S.append("| 4 | `fishing_type` | checkboxes (multiselect) | advanced drawer, or main bar as a select |")
    S.append("| 5 | Category | select | main bar (priority ~15, per the Advanced Search doc) |")
    S.append("| 6 | `booking_type` | select / radio | advanced drawer |")
    S.append("| 7 | `night_fishing_filter` | select (Yes/No) | advanced drawer (searchable) |")
    S.append("| 8 | `day_per_angler` / `membership_adult` | range (**TEST**) | advanced drawer |")
    S.append("| 9 | `venue_type` | select | advanced drawer (overlaps categories) |")
    S.append("| 10 | `dogs`, `toilets`, `parking`, `cafe` | select | advanced drawer, optional |")
    S.append("")
    S.append("Also: enable sorting on the price fields ('Post Sort Options' on each field). Show `species`, the prices, `night_fishing_filter` and `night_fishing_notes` in the map bubble / listing via 'Show in extra output location'. Hide `data_gaps`, `source_urls`, `coords_source` and `venue_id` from the front end (admin-only).\n")
    S.append("## 4. Import procedure\n")
    S.append("1. Create the categories (section 1) and fields (section 2). Add one test listing with every field filled, including 2+ species and 2+ fishing types.")
    S.append("2. Export it (Import/Export > Listings > Export). Compare the header with `wordpress-import-full.csv`, then re-run `python3 /workspace/launch/build_import.py --template /path/to/export.csv` so the column order matches your site exactly. qa.md lists any column the site doesn't have.")
    S.append("3. Import `wordpress-import-trial.csv` with 'Ignore listing if post ID already exists'. Check on the site: species/fishing type filters, the canal (`&` category), a members-only club, rows with a blank street, the map pins, and £ prices. Turn on WP_DEBUG_LOG to see row errors (GD tips page).")
    S.append("4. Delete the trial listings (the IDs are blank, so re-importing creates duplicates). Then import `wordpress-import-full.csv`.")
    S.append("5. GeoDirectory > Status > Tools > **Term counts** > Run.")
    S.append("6. `import-no-coords.csv`: don't bulk import. Add the pins by hand from official directions, or add an official postcode to the master data and re-run.\n")
    S.append("## 5. carp-lakes.csv\n")
    S.append(f"{len(lakes)} lake rows. GD core cannot import child rows. Show lake details from `lake_names` and the notes for launch. A lake table or a separate CPT is a later job.\n")
    S.append("## Sources (official GeoDirectory docs only)\n")
    for k, u in DOCS.items():
        S.append(f"- {u}")
    with open(os.path.join(LAUNCH, "geodirectory-setup.md"), "w", encoding="utf-8") as fh:
        fh.write("\n".join(S) + "\n")

    summary = dict(snapshot=snap, venues=len(rows), import_full=len(good), no_coords=len(nocoord),
                   trial=len(trial_rows), blank_street_in_full=blank_street_good, lakes=len(lakes),
                   issues=dict(by_sev), columns=len(out_header), changes=dict(changes))
    with open(os.path.join(LAUNCH, "last-run.json"), "w") as fh:
        json.dump(summary, fh, indent=2)
    print(json.dumps(summary, indent=2))


def only_new_report(a, stamp, rows, out_rows, good, nocoord, pin_used, lakes, out_header, changes):
    """Short QA for --only-new builds. Writes qa-<stem>.md and last-run-<stem>.json only."""
    stem = os.path.splitext(a.out)[0]
    ids = {r["venue_id"] for r in rows}
    mylakes = [l for l in lakes if l["venue_id"] in ids]
    now = datetime.datetime.now().strftime("%Y-%m-%d %H:%M")
    cnt = lambda it: dict(sorted(Counter(it).items()))
    probs = []
    num_re = re.compile(r"^\d+(\.\d{1,2})?$")
    for r in rows:
        if r.get("ID"): probs.append(("BLOCKER", r["venue_id"], "ID filled"))
        for c in ["post_title", "post_content", "post_category", "post_type", "city", "region", "country"]:
            if not r[c].strip(): probs.append(("BLOCKER", r["venue_id"], f"{c} blank"))
        for t in split_list(r["species_tags"]):
            if t not in SPECIES_VOCAB: probs.append(("BLOCKER", r["venue_id"], f"species_tags value {t}"))
        for t in split_list(r["fishing_type"]):
            if t not in FISHING_TYPES: probs.append(("BLOCKER", r["venue_id"], f"fishing_type value {t}"))
        for c in NUM_COLS:
            if r.get(c) and not num_re.match(r[c]): probs.append(("RISK", r["venue_id"], f"{c} not a plain number: {r[c]}"))
        for c in VARCHAR_COLS:
            if len(r.get(c, "")) > VARCHAR_LIMIT: probs.append(("RISK", r["venue_id"], f"{c} {len(r[c])} chars > {VARCHAR_LIMIT}"))
        if not r["species_tags"] and BASIC_GAP not in r["data_gaps"]:
            probs.append(("RISK", r["venue_id"], "species_tags blank without 'species not stated'"))
    L = [f"# QA: {a.out} (new-only build)\n", f"Generated {now} (Europe/London) by `build_import.py --only-new {a.only_new}`, snapshot `launch/snapshot/{stamp}/`. Launch import files were not touched.\n",
         f"- New venues: {len(rows)}; importable (lat/long): {len(good)} -> `{a.out}`; no coords: {len(nocoord)} -> `{a.out_no_coords}`",
         f"- pin_source in import file: {cnt(o['pin_source'] for o in good)}; OSM pins used: {len(pin_used)}",
         f"- venue_type: {cnt(r['venue_type'] for r in rows)}", f"- post_category: {cnt(c for r in rows for c in split_list(r['post_category']))}",
         f"- fishing_type: {cnt(c for r in rows for c in split_list(r['fishing_type']))}",
         f"- species_tags in use: {', '.join(s for s in SPECIES_VOCAB if any(s in split_list(r['species_tags']) for r in rows))}",
         f"- filled: river_name {sum(1 for r in rows if r.get('river_name'))}, stretch_description {sum(1 for r in rows if r.get('stretch_description'))}, close_season {sum(1 for r in rows if r.get('close_season'))}, trout_ticket_notes {sum(1 for r in rows if r.get('trout_ticket_notes'))}",
         f"- night_fishing_filter: {cnt(o['night_fishing_filter'] or '(blank)' for o in out_rows)}",
         f"- lake/beat rows for these venues (carp-lakes.csv, reference only): {len(mylakes)}",
         f"- columns: {len(out_header)} (same header as the launch import)", f"- transform counters (whole master, before the new-only filter): {dict(changes) or 'none'}", "",
         "## Problems\n"] + ([f"- {s} {v}: {p}" for s, v, p in probs] or ["- none"]) + ["", "## No-coords rows\n"] + \
        [f"- {o['venue_id']} ({o['county']})" for o in sorted(nocoord, key=lambda o: (o["county"], o["venue_id"]))]
    with open(os.path.join(LAUNCH, f"qa-{stem}.md"), "w", encoding="utf-8") as fh:
        fh.write("\n".join(L) + "\n")
    summary = dict(mode="only-new", baseline=a.only_new, new_venues=len(rows), import_file=a.out, importable=len(good),
                   no_coords_file=a.out_no_coords, no_coords=len(nocoord), pin_source=cnt(o["pin_source"] for o in good),
                   problems=len(probs), columns=len(out_header))
    with open(os.path.join(LAUNCH, f"last-run-{stem}.json"), "w") as fh:
        json.dump(summary, fh, indent=2)
    print(json.dumps(summary, indent=2))


if __name__ == "__main__":
    main()
