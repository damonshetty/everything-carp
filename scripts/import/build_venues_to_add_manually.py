#!/usr/bin/env python3
"""Compile /workspace/venues-to-add-manually.csv (+ .md) from existing local files only.
No web requests. Reads carp-directory.csv read-only (exclusion only).
Sources: no-website-todo.csv, facebook-checklist.csv, fbcheck/res.tsv, county todo.csv files,
manual-list.md, blocked-breakdown.md (reason lookup + missing names)."""
import csv, glob, re, os, json, shutil, datetime
from collections import Counter, defaultdict, OrderedDict

W = "/workspace"
OUT = f"{W}/venues-to-add-manually.csv"
MD = f"{W}/venues-to-add-manually.md"
COLS = ["name", "county", "town", "reason", "link", "aggregator_listings", "fields_needed", "priority", "status", "notes"]

def norm(s):
    return re.sub(r"[^a-z0-9]", "", (s or "").lower().replace("&", "and"))
def norm_core(s):
    return norm(re.sub(r"\([^)]*\)", "", s or ""))

FOLDER_COUNTY = {}
def county_from_path(p):
    parts = p.split("/")
    slug = parts[-2]
    return {"berkshire-pass2": "Berkshire", "cheshire-pass2": "Cheshire", "greater-manchester-topup": "Greater Manchester",
            "oxfordshire-pass2": "Oxfordshire", "west-midlands-backfill": "West Midlands"}.get(
        slug, " ".join(w if w in ("of", "and") else w.capitalize() for w in slug.split("-")))

# ---------- directory (exclusion) ----------
dir_rows = list(csv.DictReader(open(f"{W}/carp-directory.csv", encoding="utf-8")))
DIR = defaultdict(set)
for r in dir_rows:
    for v in [r["post_title"], r["venue_id"]] + [x for x in re.split(r"[;|]", r.get("lake_names", "")) if x.strip()]:
        n = norm_core(v)
        if len(n) >= 4:
            DIR[r["county"]].add(n)
def in_directory(name, county):
    n = norm_core(name); n2 = norm(name)
    if not n:
        return False
    s = DIR.get(county, set())
    if n in s or n2 in s:
        return True
    if len(n) >= 10:
        return any(len(d) >= 10 and (n in d or d in n) for d in s)
    return False

# ---------- reason classification ----------
def classify(text):
    t = (text or "").lower()
    if re.search(r"captcha|bot wall|bot challenge|http 202|\b202\b|verify you are human|unusual traffic", t): return "captcha"
    if re.search(r"login|log in|members only area|paid members only|member app|members area", t): return "login"
    if re.search(r"script|\bjs\b|javascript|pdf|empty frames|no page text|no text|no readable|empty to fetcher|gocatch|consent-manager|numeric page dump|only a one-line|106 chars|js stub", t): return "browser_or_pdf"
    if re.search(r"robots", t): return "robots"
    if re.search(r"\b403\b|forbidden|refus", t): return "forbidden"
    if re.search(r"dns|nxdomain|\b5\d\d\b|hijack|casino|gambling|parked|\b404\b|down|unreachable|timeout|time out|ssl|tls|spam|holding|suspended|database error|plesk|dead|no response|connection|blank page|redirects to|lander|for sale|not resolve|\b000\b", t): return "down"
    return ""

INELIG_RE = re.compile(r"syndicate|permanently closed|closed until|now closed|no longer (permitted|operat|available)|tidal|sea fishing|sea angling|trout (fly )?fishery|fly fishery|trout only|trout/fly|lodge guests only|guests only|looks closed|closed to day tickets|no fish, redevelopment|lease ended", re.I)
DOMAIN_RE = re.compile(r"(https?://[^\s|,;)]+|\b[a-z0-9][a-z0-9.-]*\.(?:co\.uk|org\.uk|me\.uk|com|net|org|uk|club|info|biz)(?:/[^\s|,;)]*)?)", re.I)
AGG_DOMAINS = re.compile(r"4thirds|allaboutangling|badangling|dayticketlakes|fishadviser|fishinglakesuk|norfolkfishing|ukfisherman|fishe\.net|fishsoutheast|swimbooker|castbooker|fish-uk|fisheries\.co\.uk|tripadvisor|facebook|gocatch|anglersnet|fishingcompanion|fishhound", re.I)
def extract_link(text):
    for m in DOMAIN_RE.findall(text or ""):
        m = m.rstrip(".:")
        if AGG_DOMAINS.search(m) or "postcodes.io" in m or "what3words" in m or "search" == m:
            continue
        return m if m.startswith("http") else "https://" + m.split("/")[0] + ("/" + m.split("/", 1)[1] if "/" in m else "/")
    return ""

AGG_NAMES = {"4thirds": "4thirds", "allaboutangling": "allaboutangling", "badangling": "badangling", "dtl": "dayticketlakes",
             "dayticketlakes": "dayticketlakes", "fishadviser": "fishadviser", "fishinglakesuk": "fishinglakesuk",
             "norfolkfishing": "norfolkfishing", "ukfisherman": "ukfisherman", "fish-uk": "fish-uk", "fishe": "fishe.net",
             "fishsoutheast": "fishsoutheast", "fisheries.co.uk": "fisheries.co.uk", "swimbooker": "swimbooker"}
def agg_names(text):
    out = []
    for tok in re.split(r"[;,/|]+|\s+", (text or "").lower()):
        tok = tok.strip().replace("https://", "").replace("www.", "")
        for k, v in AGG_NAMES.items():
            if tok.startswith(k) and v not in out:
                out.append(v)
    return ", ".join(out)

# ---------- collect ----------
cands = OrderedDict()   # key -> row dict
excluded = Counter(); excl_examples = defaultdict(list)
inel_river_trout = set()
inel_keys = set()
added_keys = set()

def key(name, county): return (county, norm_core(name) or norm(name))

def note_excl(why, name, county):
    excluded[why] += 1
    if len(excl_examples[why]) < 8: excl_examples[why].append(f"{name} ({county})")

def add(name, county, reason, link="", aggs="", town="", notes="", src=""):
    name = (name or "").strip()
    county = re.split(r"\s*/\s*|\s*\(", (county or "").strip())[0].strip()
    if not name or not county:
        return
    k = key(name, county)
    if k in added_keys or in_directory(name, county):
        note_excl("already in carp-directory.csv / added", name, county); return
    if k in inel_keys:
        note_excl("ineligible in a todo.csv (syndicate/closed/other/out of county)", name, county); return
    if k in inel_river_trout:
        note_excl("inel_river / inel_trout (counted separately)", name, county); return
    if INELIG_RE.search(notes or ""):
        note_excl("note says syndicate / closed / trout / guests-only / tidal", name, county); return
    if k not in cands:
        n = k[1]
        for kk, cc in cands.items():
            if kk[0] != county: continue
            m = kk[1]; short, long_ = (n, m) if len(n) <= len(m) else (m, n)
            if len(short) >= 7 and short in long_:
                k = kk; cc["_keys"].add(key(name, county)); cc["_alias"].append(name); break
    if k in cands:
        c = cands[k]
        # merge: a blocked reason beats no_website_other; keep first link/town; append src
        if c["reason"] == "no_website_other" and reason not in ("no_website_other", ""):
            c["reason"] = reason
        if not c["link"] and link: c["link"] = link
        if not c["town"] and town: c["town"] = town
        if aggs:
            c["aggregator_listings"] = ", ".join(OrderedDict.fromkeys([x for x in (c["aggregator_listings"] + ", " + aggs).split(", ") if x]))
        if notes and notes not in c["notes"]:
            c["notes"] = (c["notes"] + " | " + notes).strip(" |")
        c["_src"].add(src)
        return
    cands[k] = dict(name=name, county=county, town=town, reason=reason or "no_website_other", link=link,
                    aggregator_listings=aggs, fields_needed="", priority="", status="", notes=notes, _src={src}, _keys={k}, _alias=[])

todo_files = sorted(glob.glob(f"{W}/counties/*/todo.csv") + glob.glob(f"{W}/counties/group*/*/todo.csv"))
todo_rows = []
for f in todo_files:
    fc = county_from_path(f)
    for r in csv.DictReader(open(f, encoding="utf-8")):
        r["_county"] = (r.get("county") or fc).strip()
        r["_file"] = os.path.relpath(f, W)
        todo_rows.append(r)

# pass 1: exclusion sets
for r in todo_rows:
    cat = (r.get("category") or "").strip(); st = (r.get("status") or "").strip()
    note = r.get("note") or r.get("backfill_result") or ""
    k = key(r["name"], r["_county"])
    if cat == "added" or st in ("added", "done") or note.lower().startswith("added"):
        added_keys.add(k)
    elif cat in ("inel_river", "inel_trout"):
        inel_river_trout.add(k)
    elif cat.startswith("inel_") or st == "ineligible":
        inel_keys.add(k)
for r in csv.DictReader(open(f"{W}/no-website-todo.csv", encoding="utf-8")):
    if r["status"] == "resolved_added":
        added_keys.add(key(r["name"], r["county"]))

# ---------- Facebook links ----------
fb = {}
def fb_ok(u):
    return u and "facebook.com" in u and "/groups/" not in u
for r in csv.DictReader(open(f"{W}/facebook-checklist.csv", encoding="utf-8")):
    u = r["facebook_url"].strip()
    k = key(r["name"], r["county"])
    if fb_ok(u):
        fb[k] = (u, r["fb_match_confidence"] or "unrated", "facebook-checklist.csv", r.get("notes", ""))
    if INELIG_RE.search(r.get("notes", "")):
        inel_keys.add(k)
nwt = list(csv.DictReader(open(f"{W}/no-website-todo.csv", encoding="utf-8")))
if os.path.exists(f"{W}/fbcheck/res.tsv"):
    for line in open(f"{W}/fbcheck/res.tsv", encoding="utf-8"):
        p = line.rstrip("\n").split("\t")
        if len(p) >= 3 and p[0].isdigit() and int(p[0]) < len(nwt) and fb_ok(p[1]):
            r = nwt[int(p[0])]; k = key(r["name"], r["county"])
            fb.setdefault(k, (p[1], p[2] or "unrated", "fbcheck/res.tsv", p[4] if len(p) > 4 else ""))
for r in nwt:
    m = re.search(r"(?:https?://)?(?:www\.)?facebook\.com/[^\s,;\"']+", r["note"] + " " + r["follow_up"])
    if m and "/groups/" not in m.group(0):
        u = m.group(0) if m.group(0).startswith("http") else "https://www." + m.group(0).replace("www.", "")
        fb.setdefault(key(r["name"], r["county"]), (u.rstrip("/.") + "/", "unrated", "no-website-todo.csv note", "URL only in search synthesis"))

# ---------- 1. no-website-todo ----------
for r in nwt:
    if r["status"] != "no_official_site":
        continue
    add(r["name"], r["county"], "no_website_other", aggs=agg_names(r["found_on"]),
        notes=("; ".join(x for x in [r["note"].strip(), r["follow_up"].strip()] if x))[:300], src="no-website-todo.csv")

# ---------- 2. county todo.csv ----------
for r in todo_rows:
    cat = (r.get("category") or "").strip(); st = (r.get("status") or "").strip()
    note = (r.get("note") or r.get("backfill_result") or "").strip()
    aggs = agg_names(r.get("sources") or r.get("source") or "")
    if cat == "no_website" or st == "not_found":
        add(r["name"], r["_county"], "no_website_other", aggs=aggs, notes=note[:300], src=r["_file"])
    elif cat in ("manual", "down") or st in ("manual", "down", "404") or (st == "skipped" and not cat and classify(note)):
        if re.search(r"not processed|not researched|budget", note, re.I):
            continue
        reason = classify(note) or ("down" if cat == "down" or st in ("down", "404") else "no_website_other")
        add(r["name"], r["_county"], reason, link=extract_link(note + " " + (r.get("link") or "")), aggs=aggs,
            notes=note[:300], src=r["_file"])

# ---------- 3. manual-list.md ----------
SECTION_REASON = [("captcha", "captcha"), ("login", "login"), ("robots", "robots"), ("script", "browser_or_pdf"), ("down or refusing", "")]
section = ""
ml_seen = 0
for line in open(f"{W}/manual-list.md", encoding="utf-8"):
    s = line.strip()
    if s.startswith("#"):
        section = s.lower(); continue
    if s.startswith("- ") and "group 3" in section:
        txt = s[2:]
        if "added via" in txt or txt.lower().startswith("see "):
            continue
        name, _, why = txt.partition(" — ")
        for nm in re.split(r"\s*/\s*", name):
            add(nm, "", "", notes=why)  # county unknown here -> skipped by add(); covered by group3 todo.csv
        continue
    if not s.startswith("|") or s.startswith("|---") or "Venue" in s[:12]:
        continue
    cells = [c.strip() for c in s.strip("|").split("|")]
    if len(cells) < 3 or not cells[0] or cells[0].startswith("NOTE") or "not processed in this lean pass" in s or "correction" in cells[0]:
        continue
    if "group 2" in section:
        name, county, url, why = (cells + [""] * 4)[:4]
        town = ""
    elif len(cells) >= 5:
        name, town, county, _area, why = cells[:5]; url = why
    else:
        name, town, county, why = (cells + [""] * 4)[:4]; url = why
    sec_reason = next((v for k2, v in SECTION_REASON if k2 in section), "")
    reason = classify(why) if (sec_reason in ("", "browser_or_pdf") and classify(why)) else sec_reason
    if sec_reason == "robots" and classify(why) == "captcha": reason = "captcha"
    reason = reason or classify(why) or "down"
    link = extract_link(url) or extract_link(name)
    multi = ":" in name or re.search(r"\bwaters\b", name, re.I)
    if multi and link:
        dom = re.sub(r"^https?://(www\.)?", "", link).split("/")[0]
        if any(c["county"] == county and dom in c["link"] for c in cands.values()):
            continue   # club-wide row already represented by its individual venues
    town_ok = town if (town and town not in (county, "-") and not re.search(r"listed|per |area$|\?", town)) else ""
    ml_seen += 1
    add(name, county, reason, link=link, town=town_ok, notes=why[:300], src="manual-list.md")

# ---------- 4. blocked-breakdown.md (reason lookup + missing names) ----------
BD = {"captcha": "captcha", "robots_disallowed": "robots", "http_403 / blocked by server": "forbidden", "down_dead": "down",
      "js_or_pdf": "browser_or_pdf", "login_or_members_area": "login", "other/unknown": "", "newton-le-willows aa (separate manual)": "captcha"}
bd_reason = {}
cat = None
def split_names(s):
    out, depth, cur = [], 0, ""
    for ch in s:
        if ch == "(": depth += 1
        if ch == ")": depth -= 1
        if ch == "," and depth == 0:
            out.append(cur.strip()); cur = ""
        else:
            cur += ch
    if cur.strip(): out.append(cur.strip().rstrip("."))
    return out
for line in open(f"{W}/blocked-breakdown.md", encoding="utf-8"):
    s = line.strip()
    if s.startswith("### "):
        cat = BD.get(s[4:].strip().lower()); continue
    if s.startswith("## "):
        cat = None if "by category" not in s.lower() else cat; continue
    if cat is None or not s.startswith("- `"):
        continue
    m = re.match(r"- `([^`]*)` — (.*)", s)
    if not m: continue
    site, rest = m.groups()
    for cm in re.finditer(r"\*\*([^*]+)\*\*: (.*?)(?=; \*\*|$)", rest):
        county, names = cm.group(1), cm.group(2)
        for nm in split_names(names):
            if len(nm) < 4: continue
            k = key(nm, county)
            bd_reason[k] = (cat, site)
            link = ("https://" + site.split(" ")[0].split("/")[0] + "/") if re.match(r"^[a-z0-9.-]+\.[a-z.]+(\s|/|$)", site) else ""
            add(nm, county, cat or "no_website_other", link=link, notes=f"blocked-breakdown: {site}", src="blocked-breakdown.md")
for k, (c_, site) in bd_reason.items():
    if k in cands and c_ and cands[k]["reason"] != c_ and "blocked-breakdown.md" not in cands[k]["_src"]:
        cands[k]["reason"] = c_   # breakdown is the reviewed categorisation for the original 20 counties

# ---------- facebook overlay ----------
fb_used = Counter()
for k, c in cands.items():
    hit = next((kk for kk in [k] + sorted(c["_keys"]) if kk in fb), None)
    if hit:
        u, conf, srcf, fnote = fb[hit]
        if c["reason"] in ("no_website_other",):
            c["reason"] = "facebook"
        c["link"] = u if c["reason"] == "facebook" else c["link"]
        c["notes"] = (f"FB link ({conf} match, from {srcf}){'; ' + fnote if fnote else ''} | " + c["notes"]).strip(" |")
        if c["reason"] != "facebook":
            c["notes"] = f"Facebook: {u} | " + c["notes"]
        fb_used[conf] += 1

# ---------- fields / priority ----------
CLUB = re.compile(r"\b(ac|aa|as|das|daa|acs|fc|fa|club|society|association|anglers|angling|piscatorial|council|canal|park lake|country park|reservoirs?)\b|\bwaters\b", re.I)
COMM = re.compile(r"fisher|carp|lakes?\b|pools?\b|farm|leisure|pits?\b", re.I)
for c in cands.values():
    c["priority"] = "high" if (COMM.search(c["name"]) and not CLUB.search(c["name"])) else "normal"
    base = "postcode, day price, night fishing, species, rules"
    if c["reason"] == "facebook":
        c["fields_needed"] = "confirm FB page is the venue's own; official terms source; " + base
    elif c["reason"] == "no_website_other":
        c["fields_needed"] = "official source (none found yet); " + base
    else:
        c["fields_needed"] = "official page read by hand; " + base + ("; membership price" if CLUB.search(c["name"]) else "")
    if c["_alias"]:
        c["notes"] = ("also listed as: " + "; ".join(OrderedDict.fromkeys(c["_alias"])) + " | " + c["notes"])
    c["notes"] = re.sub(r"\s+", " ", c["notes"])[:500]

G = set("the and fishery fisheries fishing lake lakes pool pools pond ponds farm park carp coarse water waters reservoir angling club ac aa as society association country leisure mill hall lodge estate complex pit pits".split())
def toks(x): return {t for t in re.findall(r"[a-z]{3,}", re.sub(r"\([^)]*\)", "", x.lower())) if t not in G}
DT = defaultdict(list)
for r in dir_rows:
    DT[r["county"]].append((r["venue_id"], toks(r["post_title"]) | toks(r["venue_id"].replace("-", " "))))
for c in cands.values():
    t = toks(c["name"])
    if len(t) >= 2:
        hit = next((vid for vid, dt in DT[c["county"]] if t <= dt), None)
        if hit:
            c["notes"] = f"CHECK possible existing directory row: {hit} | " + c["notes"]
# carry hand-worked status/notes from the existing file (re-run safe)
kept = 0
if os.path.exists(OUT):
    for o in csv.DictReader(open(OUT, encoding="utf-8")):
        if not o.get("status", "").strip():
            continue
        k = key(o["name"], o["county"])
        tgt = cands.get(k) or next((c for c in cands.values() if k in c["_keys"]), None)
        if tgt:
            tgt["status"] = o["status"]; tgt["notes"] = o["notes"]; tgt["town"] = tgt["town"] or o["town"]
        else:
            o.update(_src={"kept from previous file (status set)"}, _keys={k}, _alias=[]); cands[k] = o
        kept += 1
rows = sorted(cands.values(), key=lambda c: (c["county"], c["reason"], c["name"].lower()))

# ---------- write ----------
stamp = datetime.datetime.now().strftime("%Y%m%d-%H%M")
for p in (OUT, MD):
    if os.path.exists(p):
        shutil.copy2(p, p.replace(".csv", f".{stamp}.bak.csv").replace(".md", f".{stamp}.bak.md") if p.endswith((".csv", ".md")) else p + ".bak")
with open(OUT, "w", encoding="utf-8", newline="") as fh:
    w = csv.DictWriter(fh, fieldnames=COLS, quoting=csv.QUOTE_ALL, extrasaction="ignore")
    w.writeheader(); w.writerows(rows)

by_reason = Counter(r["reason"] for r in rows)
by_county = Counter(r["county"] for r in rows)
by_prio = Counter(r["priority"] for r in rows)
n_fb = sum(1 for r in rows if "facebook.com" in r["link"] or "Facebook:" in r["notes"])
stats = dict(total=len(rows), by_reason=dict(by_reason.most_common()), by_county=dict(by_county.most_common()),
             by_priority=dict(by_prio), facebook_link_rows=n_fb, fb_confidence=dict(fb_used),
             inel_river_trout_separate=len(inel_river_trout), excluded=dict(excluded), excluded_examples=dict(excl_examples),
             sources=dict(Counter(s for r in rows for s in r["_src"] if s)))
REASON_ORDER = ["facebook", "no_website_other", "captcha", "robots", "down", "browser_or_pdf", "login", "forbidden"]
L = ["# Venues to add manually\n",
     f"Generated {datetime.datetime.now().strftime('%Y-%m-%d %H:%M')} (Europe/London) by `manual-tools/build_venues_to_add_manually.py` from local files only (no web requests; facebook.com and blocked sites were not fetched). The CSV is `/workspace/venues-to-add-manually.csv`.\n",
     "Work through a row, add the venue to carp-directory.csv / carp-lakes.csv in the normal format with an **official** source, then set `status` (e.g. `added`, `ineligible`, `no data`).\n",
     f"**Total rows: {len(rows)}** (deduplicated on name + county; already-listed, syndicate / closed / tidal / guests-only / out-of-county names excluded).\n",
     "## By reason\n", "| reason | rows | meaning |", "|---|---:|---|"]
MEAN = {"facebook": "no website; the venue's own Facebook page link is recorded (read by hand, links only so far)",
        "no_website_other": "no official website found; only aggregator listings",
        "captcha": "official site behind a CAPTCHA / bot wall", "robots": "official site's robots.txt disallows (or couldn't be read, treated as disallow)",
        "down": "official site dead: DNS, 5xx, parked, hijacked, 404", "browser_or_pdf": "site needs a browser (script-rendered) or data is in PDFs",
        "login": "details behind a login / members area / app", "forbidden": "HTTP 403 to automated requests"}
for rsn in REASON_ORDER:
    L.append(f"| {rsn} | {by_reason.get(rsn, 0)} | {MEAN[rsn]} |")
L += ["", "## By county\n", "| county | rows |", "|---|---:|"]
for c_, n in by_county.most_common():
    L.append(f"| {c_} | {n} |")
L += ["", f"| **Total** | **{len(rows)}** |", "",
      "## Notes\n",
      f"- Facebook link recorded: **{n_fb}** rows ({sum(1 for r in rows if r['reason']=='facebook')} with reason=facebook; the rest are blocked-site rows whose FB link is in notes). Match confidence from the link search: {dict(fb_used)}. 'low'/'unrated' links need checking that the page really is the venue's own. Facebook *group* links were not used.",
      f"- Priority: high = name looks like a commercial fishery (fishery/carp/lakes/pool/farm, not a club/council/canal) — {by_prio.get('high',0)} high, {by_prio.get('normal',0)} normal. Simple name rule; adjust by hand.",
      "- `town` is filled only from manual-list.md (the official-site town recorded when the site was found blocked). Towns in no-website-todo.csv and the county todo.csv files come from aggregator name lists, so they are left blank; look them up when you do the row.",
      "- `aggregator_listings` = aggregator names from the found_on / sources columns (names only).",
      "- `link` for blocked rows is the official domain recorded in the notes (it may be dead/blocked — that's why the row is here).",
      f"- Not in the list, counted separately: **{len(inel_river_trout)}** inel_river / inel_trout names in the county todo files.",
      "- Excluded while compiling: " + "; ".join(f"{k}: {v}" for k, v in excluded.items()) + ".",
      "- Not included: Group 1 'official site found but not processed in the lean pass' rows in manual-list.md (they have a readable official site, so they're county-process work, not manual), 'club name from memory / not checked' rows, and skip_terms / skip_carp rows (official site read, but no terms / no species stated).",
      "- New groups: the county playbook now says to append each group's new facebook / no-website / blocked / manual names here at the end of the group (same columns)."]
open(MD, "w", encoding="utf-8").write("\n".join(L) + "\n")
json.dump(stats, open(f"{W}/manual-tools/last-stats.json", "w"), indent=1)
print(json.dumps({k: v for k, v in stats.items() if k != "excluded_examples"}, indent=1))
