#!/usr/bin/env python3
"""Precompute nearby OpenStreetMap amenities (ODbL) for the TRIAL trip planner.
Usage: trip-osm-build.py venues.json uk.osm.pbf out.json
venues.json: [[post_id, lat, lon], ...]. Keeps the 3 nearest per kind within 8 km.
Kinds: t = tackle/bait (shop=fishing; outdoor shops tagged fishing=yes), f = takeaways/cafes, p = pubs, s = stays.
Mis-tag filter: shop=fishing names that are clearly chip shops / fishmongers / fisheries are dropped."""
import json, math, re, sys, osmium
venues = json.load(open(sys.argv[1]))
R, MAXKM, KEEP = 6371.0, 8.0, 3
BAD_TACKLE = re.compile(r"fish\s*(&|and|n)?\s*chip|chippy|fish bar|fishmonger|seafood|fish market|plaice|fishery|fisheries|lakes?$|aquatic|aquarium|koi|pet|anglers.? association|angling (club|society|association)|\bAA$", re.I)
BAD_STAY = re.compile(r"fishery|fisheries|\blakes?\b|angling|carp", re.I)   # review SHOULD-10: the venue's own stay is shown first
BAD_FOOD = re.compile(r"vineyard|winery|wine estate|brewery|distillery", re.I)
pts = []
class H(osmium.SimpleHandler):
    def add(self, tags, lat, lon):
        name = tags.get('name')
        if not name:
            return
        k = None
        shop, am, tour = tags.get('shop'), tags.get('amenity'), tags.get('tourism')
        if shop == 'fishing' or (shop == 'outdoor' and tags.get('fishing') in ('yes', 'only')):
            if BAD_TACKLE.search(name):
                return
            k = 't'
        elif am in ('fast_food', 'cafe'):
            if BAD_FOOD.search(name):
                return
            k = 'f'
        elif am == 'pub':
            k = 'p'
        elif tour in ('hotel', 'guest_house', 'camp_site', 'caravan_site', 'chalet', 'motel'):
            if tags.get('access') in ('private', 'no') or tags.get('disused') == 'yes' or BAD_STAY.search(name) or tags.get('craft') == 'winery':
                return
            k = 's'
        if not k or tags.get('disused:shop') or tags.get('opening_hours') == 'closed':
            return
        pts.append((k, name, lat, lon))
    def node(self, n):
        if n.tags and n.location.valid():
            self.add(n.tags, n.location.lat, n.location.lon)
    def area(self, a):
        try:
            lats = []; lons = []
            for ring in a.outer_rings():
                for nd in ring:
                    lats.append(nd.lat); lons.append(nd.lon)
            if lats:
                self.add(a.tags, sum(lats) / len(lats), sum(lons) / len(lons))
        except Exception:
            pass
H().apply_file(sys.argv[2], locations=True)
print('points', len(pts), file=sys.stderr)
grid = {}
for p in pts:
    grid.setdefault((int(p[2] * 10), int(p[3] * 10)), []).append(p)
def km(a, b, c, d):
    p1, p2 = math.radians(a), math.radians(c)
    x = math.sin((p2 - p1) / 2) ** 2 + math.cos(p1) * math.cos(p2) * math.sin(math.radians(d - b) / 2) ** 2
    return 2 * R * math.asin(math.sqrt(x))
out = {}
for pid, lat, lon in venues:
    gi, gj = int(lat * 10), int(lon * 10)
    near = {}
    for di in range(-1, 2):
        for dj in range(-2, 3):
            for k, name, a, b in grid.get((gi + di, gj + dj), []):
                d = km(lat, lon, a, b)
                if d <= MAXKM:
                    near.setdefault(k, []).append((d, name, a, b))
    pubs = {n.lower() for d, n, a, b in near.get('p', [])}
    near['s'] = [x for x in near.get('s', []) if x[1].lower() not in pubs]   # a pub also tagged as a stay stays in Pubs
    rec = {}
    for k, l in near.items():
        if not l:
            continue
        l.sort(); seen = set(); keep = []
        for d, name, a, b in l:
            if name.lower() in seen:
                continue
            seen.add(name.lower()); keep.append([name, round(d, 1), round(a, 5), round(b, 5)])
            if len(keep) == KEEP:
                break
        rec[k] = keep
    if rec:
        out[str(pid)] = rec
json.dump(out, open(sys.argv[3], 'w'), ensure_ascii=False, separators=(',', ':'))
print('venues with data', len(out), 'of', len(venues), file=sys.stderr)
