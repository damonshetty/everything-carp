#!/usr/bin/env python3
"""
osm_pins.py - approximate map pins from OpenStreetMap for venues with no coordinates.

Writes (all under /workspace/launch/):
  osm-pins.csv        slug,latitude,longitude,osm_type,osm_id,osm_name,match_method,confidence,checked_date
  osm-unmatched.csv   slug,post_title,county,nearest_town,reason,checked_date
  osm-state.json      per-venue results (so re-runs skip venues already done)
  osm-cache/          every Nominatim / Overpass / postcodes.io response, cached on disk

Source files are READ-ONLY: a verified snapshot is taken first (same routine as build_import.py).

Matching rules (never guess):
  * Water features from Overpass, one query per county bounding box (cached):
    natural=water, water=lake|pond|reservoir, landuse=reservoir, leisure=fishing, waterway=canal.
  * Candidate names = the venue's lake names (carp-lakes.csv) + the venue name (club suffix removed,
    split on '&'). Names that are only generic words ("Main Lake", "C Pool") are ignored.
  * HIGH  : OSM name equals a candidate name (after normalising case/apostrophes/&), the feature is within
            8 km of the geocoded nearest_town, and it is the only such feature (or all copies are within 1 km).
  * MEDIUM: names differ only by generic water words (e.g. "Fan Lodge" / "Fan Lodge Lake"), within 12 km
            (3 km if only one distinctive word is left, e.g. "Mill Pool" / "Mill Pond"), and unique. Also used for the address rule:
            exactly one leisure=fishing feature alongside the stated street.
  * Canals: named canal (from the lake/venue name) -> nearest point on that canal to the stated town,
            within 3 km (HIGH <=1.5 km, else MEDIUM). Unnamed canal row + stated street: the only canal
            within 300 m of the street (MEDIUM).
  * Pin = centroid of the matched OSM polygon (vertex mean for nodes/lines).
  * Every pin is checked to be in the stated county via postcodes.io reverse lookup (district -> ceremonial
    county); failure = unmatched.

Usage: python3 /workspace/launch/osm_pins.py [--retry-unmatched] [--refresh-overpass]
Set OSM_CONTACT=you@example.com to include a contact address in the User-Agent (recommended by Nominatim).
"""
import argparse, csv, datetime, hashlib, json, math, os, re, sys, time, urllib.parse, urllib.request

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from build_import import take_snapshot, read_csv, LAUNCH  # noqa: E402

CACHE = os.path.join(LAUNCH, "osm-cache")
STATE = os.path.join(LAUNCH, "osm-state.json")
PINS = os.path.join(LAUNCH, "osm-pins.csv")
UNMATCHED = os.path.join(LAUNCH, "osm-unmatched.csv")
CONTACT = os.environ.get("OSM_CONTACT", "")
UA = "UKCarpDirectoryLaunch/1.0 (osm_pins.py; small one-off pin lookup for a fishing directory" + (f"; {CONTACT}" if CONTACT else "") + ")"
NOMINATIM = "https://nominatim.openstreetmap.org"
# The box fails the TLS handshake with overpass-api.de; plain HTTP works (public read-only data).
OVERPASS = ["http://overpass-api.de/api/interpreter", "https://overpass-api.de/api/interpreter"]
POSTCODES = "https://api.postcodes.io"
TODAY = datetime.date.today().isoformat()

# ---------------------------------------------------------------- county mapping (postcodes.io names)
TWO_TIER = {"Surrey", "Hampshire", "Oxfordshire", "Lancashire", "Kent", "Essex", "Hertfordshire", "East Sussex",
            "West Sussex", "Derbyshire", "Nottinghamshire", "Leicestershire", "Staffordshire", "Warwickshire",
            "Worcestershire", "Gloucestershire", "Devon", "Norfolk", "Suffolk", "Cambridgeshire", "Lincolnshire",
            "North Yorkshire", "Cumbria"}
DISTRICT_TO_COUNTY = {}
def _m(county, *districts):
    for d in districts:
        DISTRICT_TO_COUNTY[d] = county
_m("Greater Manchester", "Bolton", "Bury", "Manchester", "Oldham", "Rochdale", "Salford", "Stockport", "Tameside", "Trafford", "Wigan")
_m("Merseyside", "Knowsley", "Liverpool", "St. Helens", "St Helens", "Sefton", "Wirral")
_m("Cheshire", "Cheshire East", "Cheshire West and Chester", "Halton", "Warrington")
_m("Lancashire", "Blackburn with Darwen", "Blackpool", "Burnley", "Chorley", "Fylde", "Hyndburn", "Lancaster", "Pendle",
   "Preston", "Ribble Valley", "Rossendale", "South Ribble", "West Lancashire", "Wyre")
_m("Berkshire", "Bracknell Forest", "Reading", "Slough", "West Berkshire", "Windsor and Maidenhead", "Wokingham")
_m("Buckinghamshire", "Buckinghamshire", "Milton Keynes")
_m("Oxfordshire", "Cherwell", "Oxford", "South Oxfordshire", "Vale of White Horse", "West Oxfordshire")
_m("Surrey", "Elmbridge", "Epsom and Ewell", "Guildford", "Mole Valley", "Reigate and Banstead", "Runnymede", "Spelthorne",
   "Surrey Heath", "Tandridge", "Waverley", "Woking")
_m("Hampshire", "Basingstoke and Deane", "East Hampshire", "Eastleigh", "Fareham", "Gosport", "Hart", "Havant",
   "New Forest", "Rushmoor", "Test Valley", "Winchester", "Southampton", "Portsmouth")
_m("Wiltshire", "Wiltshire", "Swindon")
_m("West Midlands", "Birmingham", "Coventry", "Dudley", "Sandwell", "Solihull", "Walsall", "Wolverhampton")
_m("West Yorkshire", "Bradford", "Calderdale", "Kirklees", "Leeds", "Wakefield")
_m("South Yorkshire", "Barnsley", "Doncaster", "Rotherham", "Sheffield")
_m("Derbyshire", "Derby"); _m("Staffordshire", "Stoke-on-Trent"); _m("Nottinghamshire", "Nottingham"); _m("Leicestershire", "Leicester")
_m("Northamptonshire", "North Northamptonshire", "West Northamptonshire")
_m("Bedfordshire", "Bedford", "Central Bedfordshire", "Luton")
_m("Kent", "Medway"); _m("Essex", "Southend-on-Sea", "Thurrock"); _m("East Sussex", "Brighton and Hove")
_m("Dorset", "Dorset", "Bournemouth, Christchurch and Poole"); _m("Somerset", "Somerset", "Bath and North East Somerset", "North Somerset")
_m("Gloucestershire", "South Gloucestershire"); _m("Bristol", "Bristol, City of"); _m("Devon", "Plymouth", "Torbay")
_m("Shropshire", "Shropshire", "Telford and Wrekin"); _m("Herefordshire", "Herefordshire, County of")
_m("Cumbria", "Cumberland", "Westmorland and Furness"); _m("North Yorkshire", "North Yorkshire", "York", "Middlesbrough", "Redcar and Cleveland")
_m("Greater London", "Barking and Dagenham", "Barnet", "Bexley", "Brent", "Bromley", "Camden", "City of London",
   "Croydon", "Ealing", "Enfield", "Greenwich", "Hackney", "Hammersmith and Fulham", "Haringey", "Harrow", "Havering",
   "Hillingdon", "Hounslow", "Islington", "Kensington and Chelsea", "Kingston upon Thames", "Lambeth", "Lewisham",
   "Merton", "Newham", "Redbridge", "Richmond upon Thames", "Southwark", "Sutton", "Tower Hamlets", "Waltham Forest",
   "Wandsworth", "Westminster")
_m("Durham", "County Durham", "Darlington", "Hartlepool"); _m("Northumberland", "Northumberland")
_m("Tyne and Wear", "Newcastle upon Tyne", "Gateshead", "North Tyneside", "South Tyneside", "Sunderland")
_m("Cambridgeshire", "Peterborough"); _m("Rutland", "Rutland"); _m("Isle of Wight", "Isle of Wight")


def ceremonial(pc):
    if not pc:
        return None
    if pc.get("admin_county") in TWO_TIER:
        return pc["admin_county"]
    return DISTRICT_TO_COUNTY.get(pc.get("admin_district"))


# ---------------------------------------------------------------- polite, cached HTTP
_last = {}
def _throttle(host, gap):
    t = _last.get(host, 0)
    wait = gap - (time.time() - t)
    if wait > 0:
        time.sleep(wait)
    _last[host] = time.time()


def cached(kind, key, fetch):
    os.makedirs(os.path.join(CACHE, kind), exist_ok=True)
    p = os.path.join(CACHE, kind, hashlib.sha1(key.encode()).hexdigest() + ".json")
    if os.path.exists(p):
        with open(p) as fh:
            return json.load(fh)
    data = fetch()
    with open(p, "w") as fh:
        json.dump({"key": key, "data": data}, fh)
    return {"key": key, "data": data}


def http(url, data=None, headers=None, timeout=200):
    h = {"User-Agent": UA, "Accept": "application/json"}
    h.update(headers or {})
    req = urllib.request.Request(url, data=data, headers=h)
    with urllib.request.urlopen(req, timeout=timeout) as r:
        return json.loads(r.read().decode("utf-8"))


def nominatim(path, params):
    params = dict(params, format="jsonv2")
    q = f"{NOMINATIM}/{path}?" + urllib.parse.urlencode(params)
    def f():
        _throttle("nominatim", 1.1)   # policy: max 1 request/second
        return http(q, timeout=30)
    return cached("nominatim", q, f)["data"]


def overpass(query, refresh=False):
    key = query
    p = os.path.join(CACHE, "overpass", hashlib.sha1(key.encode()).hexdigest() + ".json")
    if refresh and os.path.exists(p):
        os.remove(p)
    def f():
        last = None
        for attempt in range(4):
            for url in OVERPASS:
                _throttle("overpass", 10)  # one query at a time, 10 s apart
                try:
                    return http(url, data=urllib.parse.urlencode({"data": query}).encode(), timeout=240)
                except Exception as e:  # noqa
                    last = e
                    print(f"    overpass attempt {attempt + 1} via {url.split(':')[0]}: {e!r}"[:200], file=sys.stderr)
            time.sleep(30 * (attempt + 1))
        raise RuntimeError(f"Overpass failed: {last}")
    return cached("overpass", key, f)["data"]


def postcodes_reverse(points):
    """points: list of (lat, lon). Returns list of postcode dicts (or None). Cached per point; bulk API."""
    out, todo = {}, []
    os.makedirs(os.path.join(CACHE, "postcodes"), exist_ok=True)
    def path(pt):
        return os.path.join(CACHE, "postcodes", f"{pt[0]:.5f}_{pt[1]:.5f}.json")
    for pt in points:
        if os.path.exists(path(pt)):
            with open(path(pt)) as fh:
                out[pt] = json.load(fh)
        else:
            todo.append(pt)
    for i in range(0, len(todo), 100):
        chunk = todo[i:i + 100]
        body = json.dumps({"geolocations": [{"latitude": a, "longitude": b, "radius": 2000, "limit": 1} for a, b in chunk]}).encode()
        _throttle("postcodes", 1.0)
        res = http(f"{POSTCODES}/postcodes", data=body, headers={"Content-Type": "application/json"}, timeout=60)
        for pt, item in zip(chunk, res.get("result", [])):
            r = (item.get("result") or [None])[0]
            out[pt] = r
            with open(path(pt), "w") as fh:
                json.dump(r, fh)
    return [out[p] for p in points]


# ---------------------------------------------------------------- geometry helpers
def hav(a, b):
    R = 6371.0
    la1, lo1, la2, lo2 = map(math.radians, (a[0], a[1], b[0], b[1]))
    d = math.sin((la2 - la1) / 2) ** 2 + math.cos(la1) * math.cos(la2) * math.sin((lo2 - lo1) / 2) ** 2
    return 2 * R * math.asin(math.sqrt(d))


def ring_centroid(pts):
    """Area-weighted centroid of a closed ring [(lat,lon)...]; returns (area, lat, lon)."""
    A = cx = cy = 0.0
    for (y1, x1), (y2, x2) in zip(pts, pts[1:] + pts[:1]):
        c = x1 * y2 - x2 * y1
        A += c; cx += (x1 + x2) * c; cy += (y1 + y2) * c
    if abs(A) < 1e-14:
        n = len(pts)
        return 0.0, sum(p[0] for p in pts) / n, sum(p[1] for p in pts) / n
    return abs(A / 2), cy / (3 * A), cx / (3 * A)


def element_centroid(el):
    if el["type"] == "node":
        return el["lat"], el["lon"]
    rings = []
    if el["type"] == "way" and el.get("geometry"):
        rings.append([(g["lat"], g["lon"]) for g in el["geometry"]])
    elif el["type"] == "relation":
        for m in el.get("members", []):
            if m.get("role") in ("outer", "") and m.get("geometry"):
                rings.append([(g["lat"], g["lon"]) for g in m["geometry"]])
    closed = [r for r in rings if len(r) > 3 and r[0] == r[-1]]
    if closed:
        tot = sum(ring_centroid(r)[0] for r in closed)
        if tot > 0:
            lat = sum(ring_centroid(r)[0] * ring_centroid(r)[1] for r in closed) / tot
            lon = sum(ring_centroid(r)[0] * ring_centroid(r)[2] for r in closed) / tot
            return lat, lon
    pts = [p for r in rings for p in r]
    if pts:
        return sum(p[0] for p in pts) / len(pts), sum(p[1] for p in pts) / len(pts)
    c = el.get("center")
    return (c["lat"], c["lon"]) if c else (None, None)


def elpt(e):
    c = e.get("center") or e
    return c["lat"], c["lon"]


# ---------------------------------------------------------------- names
GENERIC = {"lake", "lakes", "pond", "ponds", "pool", "pools", "reservoir", "reservoirs", "pit", "pits", "mere",
           "meres", "lodge", "lodges", "water", "waters", "fishery", "fisheries", "fishing", "carp", "the", "main",
           "back", "small", "big", "little", "top", "middle", "bottom", "upper", "lower", "second", "first", "a", "b", "c", "d", "two", "three", "four", "of", "dam", "flash",
           "complex", "angling", "club", "and"}
WATERWORDS = {"lake", "lakes", "pond", "ponds", "pool", "pools", "reservoir", "reservoirs", "pit", "pits", "mere",
              "lodge", "lodges", "water", "waters", "dam", "flash", "moat"}


def norm(s):
    s = s.lower().replace("’", "").replace("'", "").replace("`", "").replace("&", " and ")
    s = re.sub(r"\bst\.", "st", s)
    s = re.sub(r"[^a-z0-9 ]+", " ", s)
    return " ".join(s.split())


def core(n):
    return frozenset(t for t in n.split() if t not in GENERIC and not t.isdigit())


def clean_lake_name(name):
    out = []
    base = re.sub(r"\s*\([^)]*\)", "", name).strip()
    base = re.sub(r"\s+\d+(\s+and\s+\d+)?$", "", base).strip()
    if base:
        out.append(base)
    for par in re.findall(r"\(([^)]*)\)", name):
        if any(w in norm(par).split() for w in WATERWORDS) and not re.search(r"\d|two|three|four|stretch", par.lower()):
            out.append(par.strip())
    return out


def title_names(title):
    t = re.sub(r"\s*\([^)]*\)\s*$", "", title).strip()
    if " – " in t:
        t = t.split(" – ", 1)[1]
    t = t.split(",")[0].strip()
    parts = re.split(r"\s+&\s+|\s+and\s+", t)
    return [t] + ([p for p in parts if p] if len(parts) > 1 else [])


def canal_name(texts):
    for t in texts:
        m = re.search(r"([A-Z][A-Za-z]+(?:\s*(?:&|and|-)\s*[A-Z][A-Za-z]+)?(?:\s+[A-Z][A-Za-z]+)*\s+Canal)", t)
        if m and not m.group(1).lower().startswith("canal"):
            return norm(m.group(1).replace("-", " and "))
    return None


# ---------------------------------------------------------------- main
def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--retry-unmatched", action="store_true")
    ap.add_argument("--refresh-overpass", action="store_true")
    a = ap.parse_args()

    snap, stamp = take_snapshot()
    _, venues = read_csv(os.path.join(snap, "carp-directory.csv"))
    _, lakes = read_csv(os.path.join(snap, "carp-lakes.csv"))
    lakes_by = {}
    for l in lakes:
        lakes_by.setdefault(l["venue_id"], []).append(l["lake_name"])

    state = json.load(open(STATE)) if os.path.exists(STATE) else {}
    blank = [v for v in venues if not v["latitude"].strip() or not v["longitude"].strip()]
    def changed(v):
        e = state.get(v["venue_id"], {})
        return any(e.get(k) != v[k] for k in ("post_title", "county", "nearest_town"))
    todo = [v for v in blank if v["venue_id"] not in state or changed(v)
            or (a.retry_unmatched and state[v["venue_id"]]["status"] != "matched")]
    print(f"{len(blank)} venues without coordinates; {len(todo)} to process ({len(blank) - len(todo)} cached in state)")

    # --- county bounding boxes + Overpass data (one query per county) ---
    county_data = {}
    for county in sorted({v["county"] for v in todo}):
        res = nominatim("search", {"q": f"{ {'Durham': 'County Durham'}.get(county, county)}, England", "countrycodes": "gb", "limit": 5})
        res = [r for r in res if r.get("osm_type") == "relation" and r.get("category") == "boundary"] or res
        res.sort(key=lambda r: (r.get("addresstype") not in ("county", "state_district", "city") and r.get("type") != "ceremonial",
                                (float(r["boundingbox"][1]) - float(r["boundingbox"][0])) * (float(r["boundingbox"][3]) - float(r["boundingbox"][2]))))
        if not res:
            print(f"  ! no bbox for {county}"); continue
        s, n, w, e = map(float, res[0]["boundingbox"])
        s, n, w, e = s - 0.03, n + 0.03, w - 0.05, e + 0.05
        bb = f"{s:.4f},{w:.4f},{n:.4f},{e:.4f}"
        q = (f'[out:json][timeout:180];(nwr["natural"="water"]["name"]({bb});nwr["water"~"^(lake|pond|reservoir)$"]["name"]({bb});'
             f'nwr["landuse"="reservoir"]["name"]({bb});nwr["leisure"="fishing"]({bb}););out center tags;'
             f'way["waterway"="canal"]["name"]({bb});out geom;')
        d = overpass(q, a.refresh_overpass)
        county_data[county] = d.get("elements", [])
        print(f"  {county}: bbox {bb} ({res[0]['display_name']}), {len(county_data[county])} OSM elements")

    # --- town anchors ---
    town_hint = {}
    def town_anchor(town, county):
        """Settlement point inside the stated county: (lat, lon, (s, n, w, e)) or None."""
        tries = [{"q": town, "featureType": "settlement", "limit": 10},
                 {"q": f"{town}, {county}", "featureType": "settlement", "limit": 5},
                 {"q": f"{town}, {county}", "limit": 5}]
        elsewhere = []
        for t in tries:
            res = nominatim("search", dict(t, countrycodes="gb"))
            pts = [(float(r["lat"]), float(r["lon"]), r) for r in res]
            if not pts:
                continue
            pcs = postcodes_reverse([(p[0], p[1]) for p in pts])
            for (la, lo, r), pc in zip(pts, pcs):
                cc = ceremonial(pc)
                if cc == county:
                    return (la, lo, tuple(map(float, r["boundingbox"])))
                if norm(r.get("name", "")) == norm(town) and pc:
                    elsewhere.append(f"{pc.get('admin_district')} ({cc or 'unmapped'})")
        if elsewhere:
            town_hint[(town, county)] = sorted(set(elsewhere))
        return None

    def reverse_county(lat, lon):
        r = nominatim("reverse", {"lat": f"{lat:.6f}", "lon": f"{lon:.6f}", "zoom": 10, "addressdetails": 1})
        addr = (r or {}).get("address", {}) if isinstance(r, dict) else {}
        for k in ("county", "state_district", "city", "town", "municipality", "borough"):
            val = addr.get(k)
            if not val:
                continue
            if val in TWO_TIER or val in set(DISTRICT_TO_COUNTY.values()):
                return val, addr
            if val in DISTRICT_TO_COUNTY:
                return DISTRICT_TO_COUNTY[val], addr
        return None, addr

    results = {}
    for v in todo:
        slug, county, town = v["venue_id"], v["county"], v["nearest_town"]
        els = county_data.get(county, [])
        ta = town_anchor(town, county) if town else None
        anchor = ta[:2] if ta else None
        tbox = ta[2] if ta else None
        no_town = f"nearest_town '{town}' could not be geocoded inside {county}" + (
            f" (a place of that name is in {', '.join(town_hint[(town, county)])} - check the county in the data)"
            if (town, county) in town_hint else "")
        lake_names = lakes_by.get(slug, [])
        is_canal = v["venue_type"] == "canal_crt" or v["post_title"].lower().startswith("canal") or \
            (lake_names and all("canal" in n.lower() for n in lake_names))
        res = None
        reason = None

        if is_canal:
            cname = canal_name(lake_names + [v["post_title"]])
            canals = [e for e in els if e["type"] == "way" and e.get("tags", {}).get("waterway") == "canal" and e.get("geometry")]
            if cname:
                named = [e for e in canals if norm(e["tags"]["name"]) == cname or norm(e["tags"]["name"]).startswith(cname + " ")]
                if not anchor:
                    reason = f"canal '{cname}': " + no_town
                elif not named:
                    reason = f"no OSM waterway=canal named '{cname}' in the {county} bbox"
                else:
                    best = min(((hav(anchor, (g["lat"], g["lon"])), g, e) for e in named for g in e["geometry"]), key=lambda x: x[0])
                    dist, g, e = best
                    in_town = tbox and tbox[0] <= g["lat"] <= tbox[1] and tbox[2] <= g["lon"] <= tbox[3]
                    if dist > 3 and not in_town:
                        reason = f"'{cname}' is {dist:.1f} km from {town}; stretch too vague to pin"
                    else:
                        res = dict(lat=g["lat"], lon=g["lon"], el=e, conf="high" if dist <= 1.5 else "medium",
                                   method=f"canal name '{cname}': nearest canal point to {town} ({dist:.1f} km{', inside the town boundary box' if dist > 3 else ''})")
            elif v["street"].strip():
                st = re.sub(r"\s*\([^)]*\)", "", v["street"]).split(",")[0].strip()
                geo = nominatim("search", {"q": f"{st}, {town}", "countrycodes": "gb", "limit": 3})
                geo = [g for g in geo if g.get("category") == "highway"]
                if not geo:
                    reason = f"unnamed canal; street '{st}, {town}' not found in OSM"
                else:
                    sp = (float(geo[0]["lat"]), float(geo[0]["lon"]))
                    near = {}
                    for e in canals:
                        for gg in e["geometry"]:
                            dd = hav(sp, (gg["lat"], gg["lon"]))
                            if dd <= 0.3 and (e["tags"]["name"] not in near or dd < near[e["tags"]["name"]][0]):
                                near[e["tags"]["name"]] = (dd, gg, e)
                    if len(near) == 1:
                        nm, (dd, gg, e) = next(iter(near.items()))
                        res = dict(lat=gg["lat"], lon=gg["lon"], el=e, conf="medium",
                                   method=f"only canal within 300 m of stated street '{st}' ({dd*1000:.0f} m)")
                    else:
                        reason = f"unnamed canal; {len(near)} canals within 300 m of '{st}'"
            else:
                reason = "canal row with no canal name and no street"
        else:
            cands = []
            for ln in lake_names:
                for c in clean_lake_name(ln):
                    cands.append(("lake", c))
            for c in title_names(v["post_title"]):
                cands.append(("venue", c))
            seen, clean = set(), []
            for src, c in cands:
                n = norm(c)
                if n in seen or not core(n):
                    continue
                seen.add(n); clean.append((src, c, n))
            water = [e for e in els if e.get("tags", {}).get("name") and e.get("tags", {}).get("waterway") != "canal"]
            matches = []  # (priority, cand, conf, element, dist)
            if not anchor:
                reason = no_town
            elif not clean:
                reason = "only generic lake names (e.g. 'Main Lake') - nothing distinctive to match"
            else:
                for pri, (src, c, n) in enumerate(clean):
                    bare_single = len(core(n)) == 1 and not (set(n.split()) & WATERWORDS)
                    hits = []
                    for e in water:
                        onames = [norm(e["tags"][k]) for k in ("name", "alt_name", "official_name", "old_name", "loc_name") if e["tags"].get(k)]
                        cen = e.get("center") or ({"lat": e.get("lat"), "lon": e.get("lon")} if e["type"] == "node" else None)
                        if not cen:
                            continue
                        d = hav(anchor, (cen["lat"], cen["lon"]))
                        if any(on == n for on in onames) and d <= 8 and not bare_single:
                            hits.append(("high", e, d))
                        elif any(core(on) == core(n) for on in onames) and d <= (3 if bare_single or len(core(n)) == 1 else 12):
                            hits.append(("medium", e, d))
                    if not hits:
                        continue
                    # prefer the lake polygon over a leisure=fishing duplicate
                    def isw(e):
                        t = e["tags"]; return t.get("natural") == "water" or t.get("landuse") == "reservoir" or "water" in t
                    pts = [(h[1]["center"]["lat"], h[1]["center"]["lon"]) if "center" in h[1] else (h[1]["lat"], h[1]["lon"]) for h in hits]
                    spread = max(hav(p, q) for p in pts for q in pts)
                    prox = ""
                    if spread > 1.0:
                        # same name more than once: accept the nearest only if it is <=3 km from the town and every
                        # other copy is at least 3x (and >=5 km) further away; otherwise ambiguous
                        hs = sorted(hits, key=lambda h: h[2])
                        near = [h for h in hs if hav(elpt(hs[0][1]), elpt(h[1])) <= 1.0]
                        rest = [h for h in hs if h not in near]
                        if hs[0][2] <= 3 and all(h[2] >= max(3 * hs[0][2], 5) for h in rest):
                            hits = [("medium", h[1], h[2]) for h in near]
                            prox = f"; {len(rest)} other same-name feature(s) >= {min(h[2] for h in rest):.0f} km away, nearest to town taken"
                            spread = 0
                    if spread > 1.0:
                        matches.append((pri, c, None, None, f"'{c}': {len(hits)} OSM features {spread:.1f} km apart - ambiguous"))
                        continue
                    hits.sort(key=lambda h: (h[0] != "high", not isw(h[1]), h[2]))
                    conf, e, d = hits[0]
                    matches.append((pri, c, conf, e, f"{src} name '{c}' = OSM '{e['tags']['name']}' ({'exact' if conf == 'high' else 'same name apart from generic words'}), {d:.1f} km from {town}{prox}"))
                good = [m for m in matches if m[3] is not None]
                if good:
                    pri, c, conf, e, meth = good[0]
                    others = [m for m in good[1:]]
                    if others:
                        pa = (e.get("center") or e)["lat"], (e.get("center") or e)["lon"]
                        far = [m for m in others if hav(pa, ((m[3].get("center") or m[3])["lat"], (m[3].get("center") or m[3])["lon"])) > 3]
                        if far:
                            conf = "medium"; meth += f"; other matched lakes >3 km away ({', '.join(m[1] for m in far)}) - pin is at '{c}'"
                    res = dict(el=e, conf=conf, method=meth)
                elif matches:
                    reason = "; ".join(m[4] for m in matches)
                else:
                    reason = f"no OSM water feature named like {', '.join(repr(c) for _, c, _ in clean)} within range of {town}"
            # address rule: the only leisure=fishing feature alongside a clearly stated street
            if res is None and anchor and v["street"].strip():
                st = re.sub(r"\s*\([^)]*\)", "", v["street"]).split(",")[0].split("/")[0].strip()
                st = re.sub(r"^(off|Off)\s+", "", st)
                geo = nominatim("search", {"q": f"{st}, {town}", "countrycodes": "gb", "limit": 3})
                geo = [g for g in geo if g.get("category") == "highway" and hav(anchor, (float(g["lat"]), float(g["lon"]))) <= 6]
                if geo:
                    s_, n_, w_, e_ = map(float, geo[0]["boundingbox"])
                    pad = 0.003
                    fish = [e for e in els if e.get("tags", {}).get("leisure") == "fishing"]
                    inbox = []
                    for e in fish:
                        cen = e.get("center") or {"lat": e.get("lat"), "lon": e.get("lon")}
                        if cen["lat"] is not None and s_ - pad <= cen["lat"] <= n_ + pad and w_ - pad * 1.6 <= cen["lon"] <= e_ + pad * 1.6:
                            inbox.append(e)
                    if len(inbox) == 1:
                        e = inbox[0]
                        res = dict(el=e, conf="medium", method=f"only leisure=fishing feature alongside stated street '{st}, {town}'")
                        reason = None
                    else:
                        reason = (reason + "; " if reason else "") + f"address rule: {len(inbox)} fishing features alongside '{st}'"
        results[slug] = dict(res=res, reason=reason, v=v)

    # --- exact centroids for matched polygons (one batched Overpass query) ---
    need = {(r["res"]["el"]["type"], r["res"]["el"]["id"]) for r in results.values()
            if r["res"] and "lat" not in r["res"] and r["res"]["el"]["type"] != "node"}
    geoms = {}
    if need:
        ids_w = ",".join(str(i) for t, i in sorted(need) if t == "way")
        ids_r = ",".join(str(i) for t, i in sorted(need) if t == "relation")
        parts = (f"way(id:{ids_w});" if ids_w else "") + (f"relation(id:{ids_r});" if ids_r else "")
        d = overpass(f"[out:json][timeout:120];({parts});out geom;")
        for e in d.get("elements", []):
            geoms[(e["type"], e["id"])] = e
    for slug, r in results.items():
        if not r["res"] or "lat" in r["res"]:
            continue
        e = r["res"]["el"]
        if e["type"] == "node":
            r["res"]["lat"], r["res"]["lon"] = e["lat"], e["lon"]
        else:
            g = geoms.get((e["type"], e["id"]))
            la, lo = element_centroid(g) if g else element_centroid(e)
            r["res"]["lat"], r["res"]["lon"] = la, lo

    # --- county sanity check ---
    pts = [(round(r["res"]["lat"], 6), round(r["res"]["lon"], 6)) for r in results.values() if r["res"]]
    pcs = dict(zip(pts, postcodes_reverse(pts))) if pts else {}
    for slug, r in results.items():
        v = r["v"]
        entry = dict(status="unmatched", post_title=v["post_title"], county=v["county"], nearest_town=v["nearest_town"],
                     checked_date=TODAY)
        if r["res"]:
            p = (round(r["res"]["lat"], 6), round(r["res"]["lon"], 6))
            pc = pcs.get(p)
            cc = ceremonial(pc)
            border = ""
            if cc != v["county"]:
                rc, addr = reverse_county(*p)
                if rc == v["county"]:
                    border = (f"; border: nearest postcode {pc.get('postcode') if pc else 'none'} is in "
                              f"{pc.get('admin_district') if pc else '?'}, but OSM boundaries put the point in {rc}")
                    cc = rc
            if cc == v["county"]:
                el = r["res"]["el"]
                entry.update(status="matched", latitude=f"{p[0]:.6f}", longitude=f"{p[1]:.6f}", osm_type=el["type"],
                             osm_id=el["id"], osm_name=el.get("tags", {}).get("name", ""), match_method=r["res"]["method"] + border,
                             confidence=r["res"]["conf"], county_check=f"{pc.get('postcode') if pc else ''} / {pc.get('admin_district') if pc else ''}{border}")
            else:
                entry["reason"] = (f"match '{r['res']['el'].get('tags', {}).get('name', '')}' failed county check: nearest postcode "
                                   f"{pc.get('postcode') if pc else 'none within 2 km'} is in {pc.get('admin_district') if pc else '?'} "
                                   f"({cc or 'unmapped'}), not {v['county']}")
        else:
            entry["reason"] = r["reason"] or "no match"
        state[slug] = entry
    with open(STATE, "w") as fh:
        json.dump(state, fh, indent=1, sort_keys=True)

    # --- outputs: only venues that are STILL blank in the current snapshot ---
    blank_ids = [v["venue_id"] for v in blank]
    with open(PINS, "w", newline="", encoding="utf-8") as fh:
        w = csv.writer(fh, quoting=csv.QUOTE_ALL)
        w.writerow(["slug", "latitude", "longitude", "osm_type", "osm_id", "osm_name", "match_method", "confidence", "checked_date"])
        for s in blank_ids:
            e = state.get(s)
            if e and e["status"] == "matched":
                w.writerow([s, e["latitude"], e["longitude"], e["osm_type"], e["osm_id"], e["osm_name"], e["match_method"], e["confidence"], e["checked_date"]])
    with open(UNMATCHED, "w", newline="", encoding="utf-8") as fh:
        w = csv.writer(fh, quoting=csv.QUOTE_ALL)
        w.writerow(["slug", "post_title", "county", "nearest_town", "reason", "checked_date"])
        for s in blank_ids:
            e = state.get(s)
            if e and e["status"] != "matched":
                w.writerow([s, e["post_title"], e["county"], e["nearest_town"], e.get("reason", ""), e["checked_date"]])
    m = [state[s] for s in blank_ids if state.get(s, {}).get("status") == "matched"]
    print(json.dumps(dict(snapshot=snap, no_coord_venues=len(blank_ids), matched=len(m),
                          high=sum(1 for e in m if e["confidence"] == "high"),
                          medium=sum(1 for e in m if e["confidence"] == "medium"),
                          unmatched=len(blank_ids) - len(m)), indent=2))


if __name__ == "__main__":
    main()
