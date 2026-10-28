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
BAD_STAY = re.compile(r"fishery|fisheries|\blakes?\b|angling|carp", re.I)
# 28 Oct v4: "Fishing" in a stay name drops it only when the place is a fishery, not a campsite with fishing
FISHING = re.compile(r"\bfishing\b", re.I)
STAY_WORDS = re.compile(r"hotel|motel|\bb ?(&|and|n) ?b\b|bed (&|and) breakfast|guest ?house|camp|caravan|touring|holiday park|lodge|cottage|glamping|pods?\b|yurt|shepherd", re.I)
# A stay is never dropped by the 150 m pub rule when its name says it is a stay, it is tagged as a motel / guest house /
# camp or caravan site / chalet, or it has rooms or beds tagged (an inn with rooms). tourism=hotel on its own is the usual
# pub mis-tag, so a "hotel" needs the word in its name (or rooms/beds) to be protected.
PROTECT_TOURISM = ('motel', 'guest_house', 'camp_site', 'caravan_site', 'chalet')
protected = set()   # review SHOULD-10: the venue's own stay is shown first
BAD_FOOD = re.compile(r"vineyard|winery|wine estate|brewery|distillery", re.I)
pts = []
FISH_DROPPED = []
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
            # Damon 28 Oct 2026: pubs that serve food also appear under Food
            if tags.get('food') in ('yes', 'only') or tags.get('kitchen') or tags.get('cuisine') or tags.get('diet:vegetarian') or tags.get('kitchen_hours'):
                pts.append(('f', name, lat, lon))
        elif tour in ('hotel', 'guest_house', 'camp_site', 'caravan_site', 'chalet', 'motel'):
            if tags.get('access') in ('private', 'no') or tags.get('disused') == 'yes' or BAD_STAY.search(name) or tags.get('craft') == 'winery':
                return
            is_fishery = tags.get('leisure') == 'fishing' or tags.get('sport') == 'fishing' or tags.get('fishing') in ('yes', 'only')
            campsite = tour in ('camp_site', 'caravan_site') or STAY_WORDS.search(name)
            if FISHING.search(name) and not campsite:  # a campsite with fishing stays; is_fishery kept for reference
                FISH_DROPPED.append(name)
                return
            k = 's'
        if not k or tags.get('disused:shop') or tags.get('opening_hours') == 'closed':
            return
        t = (k, name, lat, lon)
        pts.append(t)
        if k == 's' and (STAY_WORDS.search(name) or tour in PROTECT_TOURISM or tags.get('rooms') or tags.get('beds')):
            protected.add(id(t))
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
def km(a, b, c, d):
    p1, p2 = math.radians(a), math.radians(c)
    x = math.sin((p2 - p1) / 2) ** 2 + math.cos(p1) * math.cos(p2) * math.sin(math.radians(d - b) / 2) ** 2
    return 2 * R * math.asin(math.sqrt(x))
# Pub within 150 m rule: a stay that is really a pub (same or contained name, pub within 150 m) is dropped from stays.
def _n(x):
    return re.sub(r'[^a-z0-9 ]', '', x.lower().replace('&', 'and')).strip()
pubgrid = {}
for k, name, a, b in pts:
    if k == 'p':
        pubgrid.setdefault((int(a * 100), int(b * 100)), []).append((_n(name), a, b))
def pub_near(name, a, b):
    nn = _n(name)
    for di in (-1, 0, 1):
        for dj in (-1, 0, 1, 2, -2):
            for pn, pa, pb in pubgrid.get((int(a * 100) + di, int(b * 100) + dj), []):
                if km(a, b, pa, pb) <= 0.15 and pn and (pn == nn or pn in nn or nn in pn):
                    return True
    return False
print('stays dropped as fisheries ("Fishing")', len(FISH_DROPPED), FISH_DROPPED[:20], file=sys.stderr)
cand = [p for p in pts if p[0] == 's' and pub_near(p[1], p[2], p[3])]
print('150 m pub matches before protection', len(cand), file=sys.stderr)
dropped_pub_stays = [p for p in cand if id(p) not in protected]
json.dump([p[1] for p in cand if id(p) in protected], open(sys.argv[3] + '.kept.json', 'w'))
print('stays dropped as pubs (150 m rule)', len(dropped_pub_stays), file=sys.stderr)
json.dump([p[1] for p in dropped_pub_stays], open(sys.argv[3] + '.pubstays.json', 'w'))
_drop = set(map(id, dropped_pub_stays))
pts = [p for p in pts if id(p) not in _drop]
grid = {}
for p in pts:
    grid.setdefault((int(p[2] * 10), int(p[3] * 10)), []).append(p)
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
