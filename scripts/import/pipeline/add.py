# usage: python3 add.py rows_module.py   (module defines V=[...venue dicts], L=[...lake dicts])
# Appends venues/lakes not already present (by venue_id / (venue_id,lake_name)); derived fields as in the original build.py.
import csv, json, sys, os, urllib.request, importlib.util, shutil
W='/workspace/'; C=W+'gapfill-cache/'
spec=importlib.util.spec_from_file_location('m',sys.argv[1]); m=importlib.util.module_from_spec(spec); spec.loader.exec_module(m)
A=list(csv.DictReader(open(W+'carp-directory.csv',encoding='utf-8'))); B=list(csv.DictReader(open(W+'carp-lakes.csv',encoding='utf-8')))
COLS_A=list(A[0].keys()); COLS_B=list(B[0].keys())
have={r['venue_id'] for r in A}; haveL={(r['venue_id'],r['lake_name']) for r in B}
pcf='/workspace/page-cache/pc.json'; PC=json.load(open(pcf)) if os.path.exists(pcf) else {}
need=[v['zip'] for v in m.V if v.get('zip') and v['zip'] not in PC]
if need:
    req=urllib.request.Request('https://api.postcodes.io/postcodes',data=json.dumps({'postcodes':need}).encode(),headers={'Content-Type':'application/json'})
    for r in json.load(urllib.request.urlopen(req,timeout=30))['result']:
        PC[r['query']]=r['result'] and {k:r['result'][k] for k in ('latitude','longitude','parish','admin_district','admin_ward')}
    json.dump(PC,open(pcf,'w'))
BOOK={"walk_up":"Walk-up","prebook":"Pre-book","group_only":"Group booking","members_only":"Members only"}
GAPS=["street","zip","latitude","longitude","phone","email","booking_url","open_hours","night_fishing","max_rods","dogs","payment_methods","toilets","parking","disabled_access","concession_price"]
newA=[];newL=[]
LCO={x['venue_id']:x['lake_count'] for x in csv.DictReader(open(W+'launch/lake-count-overrides.csv',encoding='utf-8'))} if os.path.exists(W+'launch/lake-count-overrides.csv') else {}
lk={}
for l in m.L: lk.setdefault(l['venue_id'],[]).append(l)
for v in m.V:
    if v['venue_id'] in have: print('exists, skipped',v['venue_id']); continue
    r={c:"" for c in COLS_A}
    for k,val in v.items():
        if k in r: r[k]=val
    ls=lk.get(v['venue_id'],[])
    if v['venue_type']=='river_stretch': assert v.get('river_name'), 'river_stretch needs river_name '+v['venue_id']
    assert ls, 'no lakes for '+v['venue_id']
    r.update(ID="",post_status="publish",post_author="1",post_type="gd_place",country="United Kingdom",region=v['county'],city=v['nearest_town'],
             lake_count=LCO.get(v['venue_id'],str(len(ls))),lake_names="; ".join(l['lake_name'] for l in ls))
    # lake_count = number of lake rows unless /workspace/launch/lake-count-overrides.csv (venue_id,lake_count,reason; 2026-09-28)
    # gives a stated count (or blank = unclear -> 'lake_count unclear' added to data_gaps below). validate.py enforces the same rule.
    r['location_notes']="; ".join(v[k] for k in ("location_note","coords_note","town_note","county_note") if v.get(k))
    z=v.get('zip')
    if z:
        g=PC.get(z); assert g, 'postcode not found '+z
        r['latitude']=f"{g['latitude']:.6f}"; r['longitude']=f"{g['longitude']:.6f}"; r['coords_source']="postcode centroid (postcodes.io)"
    sp=[s.strip().lower() for s in v['species'].split(';')]
    cats=["Day Ticket Carp" if all('carp' in s for s in sp) else "Coarse Fishery"]
    if v['venue_type']=="trout_fishery": cats=["Trout Fishery"]                       # 2026-09-27 rivers/trout scope
    if v['venue_type']=="river_stretch": cats=["River Fishing"]+(["Club Water"] if v['booking_type']=="members_only" else [])
    if v['venue_type']=="club_water": cats.append("Club Water")
    if v['venue_type']=="council_water": cats.append("Council Water")
    if v['venue_type']=="canal_crt": cats.append("Canal & River Trust")
    if v['booking_type']=="group_only": cats.append("Group Booking")
    r['post_category']=",".join(cats)
    tags=[v['county'],BOOK[v['booking_type']]]
    if r['night_fishing']=="yes": tags.append("Night fishing")
    r['post_tags']=",".join(tags)
    g=[f for f in GAPS if not r[f]]
    if not v['species'].strip(): g.insert(0,'species not stated')   # 2026-09-27 basic council/CRT listings (Damon rule)
    if not any(r[p] for p in ["day_per_angler","day_1rod","day_2rod","day_3rod"]): g.insert(0,"day_price")
    if not r['night_24h'] and not r['night_session'] and r['night_fishing']!="no": g.append("night_price")
    if (v['venue_type']=="club_water" or (v['venue_type']=="river_stretch" and v['booking_type']=="members_only")) and not r['membership_adult']: g.append("membership_adult")
    if 'aggregator_listings' in r and isinstance(v.get('aggregator_listings'),(list,tuple,set)):   # admin-only, 2026-09-27: domains then URLs, pipe-separated
        it=list(dict.fromkeys(v['aggregator_listings'])); r['aggregator_listings']="|".join(sorted(x for x in it if '://' not in x)+sorted(x for x in it if '://' in x))
    if v['venue_id'] in LCO and not r['lake_count']: g.append('lake_count unclear')
    r['data_gaps']="; ".join(g); r['last_checked']=__import__('time').strftime('%Y-%m-%d')
    newA.append(r)
    for l in ls:
        lr={c:l.get(c,"") for c in COLS_B}; lr['last_checked']=__import__('time').strftime('%Y-%m-%d')
        if 'venue_name' in lr: lr.update(venue_name=r['post_title'],county=r['county'],nearest_town=r['nearest_town']); newL.append(lr)
for fn,cols,old,new in [(W+'carp-directory.csv',COLS_A,A,newA),(W+'carp-lakes.csv',COLS_B,B,newL)]:
    tmp=fn+'.tmp'
    with open(tmp,'w',encoding='utf-8',newline='') as f:
        w=csv.DictWriter(f,fieldnames=cols,quoting=csv.QUOTE_ALL); w.writeheader(); w.writerows(old+new)
    os.replace(tmp,fn)
if 'species_tags' in COLS_A:
    sys.path.insert(0,os.path.dirname(os.path.abspath(__file__))); import tags; tags.apply()   # fill species_tags / fishing_type (format-guide.md)
if 'source_type' in COLS_A:
    sys.path.insert(0,os.path.dirname(os.path.abspath(__file__))); import source_type; source_type.apply()   # source_type / source_official from source_urls (2026-09-27)
print('added venues',len(newA),'lakes',len(newL))
