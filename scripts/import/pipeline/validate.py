import csv,collections,json,os
W='/workspace/'
A=list(csv.DictReader(open(W+'carp-directory.csv',encoding='utf-8'))); B=list(csv.DictReader(open(W+'carp-lakes.csv',encoding='utf-8')))
oA={r['venue_id']:r for r in csv.DictReader(open(W+''+os.environ.get('BAK_A','carp-directory.v8.bak.csv')+'',encoding='utf-8'))}
oB={(r['venue_id'],r['lake_name']):r for r in csv.DictReader(open(W+''+os.environ.get('BAK_B','carp-lakes.v4.bak.csv')+'',encoding='utf-8'))}
err=[]
# lake_count overrides (2026-09-28) - see comment at the lake_count check below
LCO={r['venue_id']:r['lake_count'] for r in csv.DictReader(open(W+'launch/lake-count-overrides.csv',encoding='utf-8'))} if os.path.exists(W+'launch/lake-count-overrides.csv') else {}
err+=['lake_count override for unknown venue '+v for v in LCO if v not in {r['venue_id'] for r in A}]
ids=[r['venue_id'] for r in A]; err+=['dup '+k for k,c in collections.Counter(ids).items() if c>1]
PA=["day_per_angler","day_1rod","day_2rod","day_3rod","half_day","night_session","night_24h","night_48h","season_ticket","concession_price","membership_adult","membership_junior","membership_concession","joining_fee","guest_ticket"]
PB=["day_per_angler","day_1rod","day_2rod","day_3rod","night_session","night_24h","night_48h"]
for r in A+B:
    for k,v in r.items():
        if 'UNKNOWN' in v.upper(): err.append('UNKNOWN '+r['venue_id']+' '+k)
        if '£' in v and k!='post_content': err.append('£ '+r['venue_id']+' '+k)
for r in A:
    if not r['county'] or not r['nearest_town']: err.append('county/town '+r['venue_id'])
    # lake_count normally == number of rows in carp-lakes.csv, EXCEPT venues listed in
    # /workspace/launch/lake-count-overrides.csv (venue_id,lake_count,reason; 2026-09-28): there lake_count must equal the
    # override (a stated count where one row groups several lakes / only some lakes have rows), or be blank with
    # 'lake_count unclear' in data_gaps.
    if r['venue_id'] in LCO:
        if r['lake_count']!=LCO[r['venue_id']]: err.append('lake_count override not applied '+r['venue_id'])
        if not r['lake_count'] and 'lake_count unclear' not in r['data_gaps']: err.append('blank lake_count without data_gaps "lake_count unclear" '+r['venue_id'])
    elif str(sum(1 for l in B if l['venue_id']==r['venue_id']))!=r['lake_count']: err.append('lake_count '+r['venue_id'])
    for p in PA:
        if r[p]:
            try: float(r[p])
            except: err.append('nonnum '+r['venue_id']+' '+p)
for l in B:
    if l['venue_id'] not in ids: err.append('orphan '+l['venue_id'])
    for p in PB:
        if l[p]:
            try: float(l[p])
            except: err.append('nonnum lake '+l['venue_id']+' '+p)
ALLOW={x for x in os.environ.get('ALLOW_CHANGED','').split(',') if x}; allowed=[]
for r in A:
    o=oA.get(r['venue_id'])
    if o and any(r.get(c)!=o[c] for c in o if not (r['venue_id'] in LCO and c in ('lake_count','data_gaps'))):   # override venues may differ only in lake_count/data_gaps
        (allowed.append(r['venue_id']) if r['venue_id'] in ALLOW else err.append('OLD ROW CHANGED '+r['venue_id']))
for k,o in oB.items():
    if k[0] not in ALLOW and not any((l['venue_id'],l['lake_name'])==k and all(l.get(c)==o[c] for c in o) for l in B): err.append('OLD LAKE CHANGED '+str(k))
AD={r['venue_id']:r for r in A}
if 'venue_name' in B[0]:
    if list(B[0].keys())[:4]!=['venue_id','venue_name','county','nearest_town']: err.append('lake column order')
    for l in B:
        v=AD.get(l['venue_id'])
        if v and (l['venue_name'],l['county'],l['nearest_town'])!=(v['post_title'],v['county'],v['nearest_town']): err.append('lake venue cols mismatch '+l['venue_id'])
NEWCOLS=['species_tags','fishing_type','river_name','stretch_description','close_season','trout_ticket_notes','source_type','source_official','aggregator_listings']   # aggregator_listings 2026-09-27 (admin-only, after source_official); river/trout cols added 2026-09-27; source_type/source_official 2026-09-27 (after source_urls)
oAcols=list(next(iter(oA.values())).keys())
if [c for c in A[0].keys() if c not in NEWCOLS or c in oAcols]!=oAcols: err.append('DIRECTORY COLUMNS CHANGED')
import sys; sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
from tags import VOCAB, FISHING_TYPES, species_tags
for label,R in [('venue',A),('lake',B)]:
    if 'species_tags' not in R[0]: err.append('missing species_tags/fishing_type in '+label+' file'); continue
    for r in R:
        rid=r['venue_id']+('' if label=='venue' else ' / '+r['lake_name'])
        st=[t for t in r['species_tags'].split(',') if t]; ft=[t for t in r['fishing_type'].split(',') if t]
        bad=[t for t in st if t not in VOCAB]+[t for t in ft if t not in FISHING_TYPES]
        if bad: err.append(f'VOCAB {label} {rid}: {bad}')
        if r['species_tags']!=species_tags(r['species']): err.append(f'species_tags out of date {label} {rid}')
        if len(set(st))!=len(st) or len(set(ft))!=len(ft): err.append(f'duplicate tag {label} {rid}')
        if 'Carp' in ft and 'Carp' not in st: err.append(f'fishing_type Carp without Carp tag {label} {rid}')
        if label=='venue' and not r['species'].strip() and 'species not stated' not in r.get('data_gaps',''): err.append(f'blank species without data_gaps "species not stated" {rid}')   # basic council/CRT listings rule 2026-09-27
VT={'commercial_fishery','club_water','council_water','canal_crt','river_stretch','trout_fishery'}
for r in A:
    if r['venue_type'] not in VT: err.append('venue_type '+r['venue_id']+' '+r['venue_type'])
    if 'river_name' in r and r['venue_type']=='river_stretch' and not r['river_name']: err.append('river_stretch without river_name '+r['venue_id'])
    if 'river_name' in r and r['venue_type']!='river_stretch' and (r['river_name'] or r['stretch_description']): err.append('river cols on non-river row '+r['venue_id'])
from source_type import SOURCE_TYPES, classify_row   # source_type / source_official (2026-09-27)
if 'source_type' not in A[0]: err.append('missing source_type/source_official')
else:
    cols=list(A[0].keys())
    if cols[cols.index('source_urls')+1:cols.index('source_urls')+3]!=['source_type','source_official']: err.append('source_type/source_official must follow source_urls')
    for r in A:
        if r['source_type'] not in SOURCE_TYPES: err.append('source_type '+r['venue_id']+' '+r['source_type'])
        if r['source_official'] not in ('yes','no'): err.append('source_official '+r['venue_id']+' '+r['source_official'])
        if (r['source_official']=='no')!=(r['source_type'] in ('aggregator','unclear')): err.append('source_official inconsistent '+r['venue_id'])
        if (r['source_type'],r['source_official'])!=classify_row(r): err.append('source_type out of date '+r['venue_id'])
# aggregator_listings (2026-09-27): admin-only record of aggregator domains|URLs that listed the venue. NEVER a data source.
import re as _re
if 'aggregator_listings' not in A[0]: err.append('missing aggregator_listings')
else:
    cols=list(A[0].keys())
    if cols[cols.index('source_official')+1]!='aggregator_listings': err.append('aggregator_listings must follow source_official')
    for r in A:
        v=r['aggregator_listings']
        if not v: continue
        items=v.split('|')
        if len(set(items))!=len(items): err.append('aggregator_listings duplicate '+r['venue_id'])
        for it in items:
            if not (_re.fullmatch(r'[a-z0-9.-]+\.[a-z]{2,}',it) or it.startswith(('http://','https://'))) or ' ' in it: err.append('aggregator_listings bad item '+r['venue_id']+' '+it[:60])
        srcs={u.strip().rstrip('/') for u in r['source_urls'].split(';')}
        if any(it.startswith('http') and it.rstrip('/') in srcs for it in items): err.append('aggregator URL used as a source '+r['venue_id'])
print(len(A),'venues',len(B),'lakes | new',len(A)-len(oA),len(B)-len(oB),'| allowed changes:',allowed or 'none','| errors:',err or 'none')
