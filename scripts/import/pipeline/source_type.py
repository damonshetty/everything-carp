"""source_type / source_official for carp-directory.csv, classified from source_urls domains (added 2026-09-27).
usage: python3 source_type.py         -> (re)compute both columns in carp-directory.csv (inserted after source_urls)
       from source_type import classify_row, SOURCE_TYPES   (used by add.py / validate.py)
Rules: type of the FIRST (primary) source URL decides; 'aggregator' if ANY source URL is an aggregator/directory.
source_official = 'no' only for aggregator/unclear rows."""
import csv, os, re
from urllib.parse import urlparse

SOURCE_TYPES = ["official_council", "official_crt", "official_ea", "official_club", "official_fishery", "aggregator", "unclear"]

# Aggregators / directories / social media (none present on 2026-09-27; kept so future rows are caught).
AGGREGATORS = re.compile(r"(^|\.)(facebook\.com|fb\.com|fb\.me|instagram\.com|twitter\.com|x\.com|tiktok\.com|youtube\.com|"
                         r"tripadvisor\.[a-z.]+|yell\.com|google\.[a-z.]+|goo\.gl|wikipedia\.org|swimbooker\.com|castbooker\.[a-z.]+|"
                         r"gocatch\.fish|fishingmegastore\.com|anglersnet\.co\.uk|whatsthecatch\.[a-z.]+|fishingclubs\.co\.uk|"
                         r"ukfisheries\.net|fisheries\.co\.uk|go-fishing\.co\.uk|fishing-uk\.[a-z.]+|carpfishing\.[a-z.]+|"
                         r"anglingtimes\.co\.uk|fishingmagic\.com|getoutside\.ordnancesurvey\.co\.uk|hookedapp\.[a-z.]+|"
                         r"yelp\.[a-z.]+|thomsonlocal\.com|cylex-uk\.co\.uk|freeindex\.co\.uk|scoot\.co\.uk|opendi\.co\.uk)$")
# Hosted own-site platforms: the subdomain/path is the venue's or club's own site, so it counts as official.
HOSTED = re.compile(r"(\.wixsite\.com|\.weebly\.com|\.blogspot\.com|\.areafish\.com|\.clubmate\.co\.uk|^sites\.google\.com|^1066\.net)$")
# Council / public-body sites that are not on .gov.uk (decided by domain name / site title, see README note in launch/qa.md).
COUNCIL_EXTRA = {"wokinghamcountryside.co.uk",   # Wokingham Borough Council countryside service (domain name)
                 "arrowvalley.co.uk",            # Arrow Valley Visitor Centre, Redditch BC country park (site title)
                 "visitrochdale.com",            # Rochdale borough tourism site (domain name); secondary source only
                 "biddulph.co.uk",               # Biddulph Town Council (site menu 'Your Town Council')
                 "birkenhead-park.org.uk"}       # Birkenhead Park visitor-centre site, Wirral Council park (site title)
OWNER_EXTRA = {"forestryengland.uk", "nationaltrust.org.uk",   # public landowner / charity owner sites -> official_fishery (owner)
               "yateleyangling.co.uk",       # Yateley Angling Centre (operator of the fishery; site title)
               "clumberparkangling.co.uk"}   # Clumber Park Angling, commercial fishery operator (site title)
CLUB_WORDS = re.compile(r"angl|anglers|society|assoc|piscator|preservation|wildfowl|fishingclub|(?<!country)club")
CLUB_OWNER = re.compile(r"\b(angling|anglers|club|society|association|A\.?C\.?|A\.?A\.?|A\.?S\.?|D\.?A\.?A\.?|preservation|piscatorial)\b", re.I)


def host(u):
    return urlparse(u.strip()).netloc.lower().split(":")[0].removeprefix("www.")


def url_class(u):
    h = host(u)
    if not h:
        return "unclear"
    if HOSTED.search(h):
        return "official_other"   # venue's/club's own site on a hosting platform
    if AGGREGATORS.search(h):
        return "aggregator"
    if h in ("gov.uk", "environment-agency.gov.uk") or h.endswith(".environment-agency.gov.uk") or (h == "gov.uk"):
        return "official_ea"
    if h.endswith(".gov.uk") or h in COUNCIL_EXTRA:
        return "official_council"
    if h == "canalrivertrust.org.uk" or h.endswith(".canalrivertrust.org.uk"):
        return "official_crt"
    return "official_other"   # club or fishery; decided with the row context


def club_or_fishery(u, row):
    h = host(u)
    if h in OWNER_EXTRA:
        return "official_fishery"
    label = h.split("/")[0]
    if "anglingcentre" in label:
        return "official_fishery"
    if CLUB_WORDS.search(label) and "golf" not in label:
        return "official_club"
    vt = row.get("venue_type", "")
    if vt in ("club_water",):
        return "official_club"
    if vt in ("commercial_fishery", "trout_fishery"):
        return "official_fishery"
    # council / CRT / river rows whose primary source is not the council or CRT
    return "official_club" if CLUB_OWNER.search(row.get("club_or_owner", "")) or row.get("booking_type") == "members_only" else "official_fishery"


def classify_row(row):
    urls = [u.strip() for u in row.get("source_urls", "").split(";") if u.strip()]
    if not urls:
        return "unclear", "no"
    classes = [url_class(u) for u in urls]
    if "aggregator" in classes:
        return "aggregator", "no"
    first = classes[0]
    if first == "official_other":
        first = club_or_fishery(urls[0], row)
    if first == "unclear":
        return "unclear", "no"
    return first, "yes"


def apply(fn="/workspace/carp-directory.csv"):
    A = list(csv.DictReader(open(fn, encoding="utf-8")))
    cols = list(A[0].keys())
    if "source_type" not in cols:
        i = cols.index("source_urls") + 1
        cols[i:i] = ["source_type", "source_official"]
    for r in A:
        r["source_type"], r["source_official"] = classify_row(r)
    with open(fn + ".tmp", "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=cols, quoting=csv.QUOTE_ALL)
        w.writeheader(); w.writerows(A)
    os.replace(fn + ".tmp", fn)
    return A


if __name__ == "__main__":
    import collections
    A = apply()
    print("classified", len(A), dict(collections.Counter(r["source_type"] for r in A)))
