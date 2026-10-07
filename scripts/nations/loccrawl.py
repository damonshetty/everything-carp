#!/usr/bin/env python3
"""Location Manager page crawl (1.5.55 NATIONS): every /location/ URL in the LM sitemaps, all four nations."""
import re, json, html, csv, time, math, subprocess, sys, statistics, urllib.request, urllib.error
from concurrent.futures import ThreadPoolExecutor
from collections import defaultdict
B='http://localhost'
OUT=sys.argv[1] if len(sys.argv)>1 else '/workspace/launch/nations-launch/verify/location-crawl.csv'
def q(sql):
    r=subprocess.run(['sudo','mysql','-N','-B','fishing_dir','-e',sql],capture_output=True,text=True,check=True).stdout
    return [l.split('\t') for l in r.splitlines() if l]
CS={'england':'England','wales':'Wales','scotland':'Scotland','northern-ireland':'Northern Ireland'}
BOX={'England':(49.8,55.9,-6.5,1.9),'Wales':(51.3,53.5,-5.4,-2.6),'Scotland':(54.6,60.9,-8.7,-0.7),'Northern Ireland':(54.0,55.4,-8.2,-5.4)}
V={}  # id -> (country, region, city, lat, lon)
for i,c,r,ci,la,lo in q("select p.ID,d.country,d.region,d.city,d.latitude,d.longitude from wp_posts p join wp_geodir_gd_place_detail d on d.post_id=p.ID where p.post_type='gd_place' and p.post_status='publish'"):
    V[int(i)]=(c,r,ci,float(la or 0),float(lo or 0))
LM={}
for c,cs,r,rs,ci,cis,la,lo in q("select country,country_slug,region,region_slug,city,city_slug,latitude,longitude from wp_geodir_post_locations"):
    LM[(cs,rs,cis)]=(c,r,ci,float(la or 0),float(lo or 0))
REG={(k[0],k[1]):(v[0],v[1]) for k,v in LM.items()}
def dbset(level,cs,rs=None,cis=None):
    c=CS[cs]
    if level=='country': return {i for i,v in V.items() if v[0]==c}
    rname=REG.get((cs,rs),(c,None))[1]
    if level=='region': return {i for i,v in V.items() if v[0]==c and v[1]==rname}
    t=LM.get((cs,rs,cis))
    return {i for i,v in V.items() if t and v[0]==c and v[1]==t[1] and v[2]==t[2]}
def url_count(u):
    p=u.split('?')[0].split('#')[0].replace(B,'').strip('/').split('/')
    if not p or p[0]!='location': return None
    p=p[1:]
    if len(p)==1 and p[0] in CS: return len(dbset('country',p[0]))
    if len(p)==2 and p[0] in CS: return len(dbset('region',p[0],p[1]))
    if len(p)==3 and p[0] in CS: return len(dbset('city',p[0],p[1],p[2]))
    return None
def get(u):
    t=time.time()
    try:
        r=urllib.request.urlopen(urllib.request.Request(u,headers={'User-Agent':'ukfd-crawl'}),timeout=60); b=r.read().decode('utf-8','replace'); s=r.status; fu=r.geturl()
    except urllib.error.HTTPError as e:
        b=e.read().decode('utf-8','replace'); s=e.code; fu=u
    return s,b,time.time()-t,fu
def km(a,b,c,d):
    R=6371; p=math.radians
    return 2*R*math.asin(math.sqrt(math.sin(p(c-a)/2)**2+math.cos(p(a))*math.cos(p(c))*math.sin(p(d-b)/2)**2))
urls=[]
for t in ('country','region','city'):
    s,b,_,_=get(f'{B}/wp-sitemap-geodirlocations-{t}-1.xml')
    urls+= [(t,x) for x in re.findall(r'<loc>([^<]+)</loc>',b)]
links=defaultdict(set)
def crawl(item):
    level,u=item
    p=u.replace(B,'').strip('/').split('/')[1:]
    cs=p[0]; rs=p[1] if len(p)>1 else None; cis=p[2] if len(p)>2 else None
    c=CS.get(cs,'?')
    s,b,elapsed,fu=get(u)
    iss=[]
    if s!=200: iss.append(f'status {s}')
    if fu.rstrip('/')!=u.rstrip('/'): iss.append(f'redirected to {fu}')
    if re.search(r'(<b>)?(Warning|Notice|Fatal error|Parse error|Deprecated)(</b>)?:\s',b) and re.search(r'on line\s*(<b>)?\d',b): iss.append('PHP error text on page')
    h1=re.search(r'<h1[^>]*>(.*?)</h1>',b,re.S); h1=html.unescape(re.sub('<[^>]+>','',h1.group(1))).strip() if h1 else ''
    intro=re.search(r'<p class="uf-intro">(.*?)</p>',b,re.S); intro=html.unescape(re.sub('<[^>]+>','',intro.group(1))) if intro else ''
    if level=='country': name=c
    elif level=='region': name=REG.get((cs,rs),(c,'?'))[1]
    else: name=LM.get((cs,rs,cis),(0,0,'?'))[2]
    if h1!=f'Fishing in {name}': iss.append(f'h1 "{h1}" != "Fishing in {name}"')
    if name not in intro: iss.append('intro does not name the place')
    if level=='country' and f'{c}, UK' not in intro: iss.append('country intro lacks ", UK"')
    if level!='country' and c!='England' and c not in intro: iss.append('intro lacks the nation')
    if c=='Scotland' and re.search(r'rod licen[cs]e (is )?(needed|required)|you (also )?need a rod licen',intro,re.I) and 'No rod licence' not in intro: iss.append('Scotland page says a rod licence is needed')
    if 'England' in h1 and c!='England': iss.append('England in heading')
    cnt=re.search(r'id="uf-loc-count">(?:<b>)?([\d,]+) venues?',b); pc=int(cnt.group(1).replace(',','')) if cnt else -1
    db=dbset(level,cs,rs,cis); dbn=len(db)
    md=re.search(r'id="uf-mapdata">(.*?)</script>',b,re.S)
    ids=set()
    if md:
        try: ids={int(x) for x in json.loads(md.group(1)).get('ids',[])}
        except Exception: iss.append('map data unreadable')
    listed={int(x) for x in re.findall(r'data-id="(\d+)"',b)}
    pages=[int(x) for x in re.findall(r'[?&]pg=(\d+)',b)]
    for pg in range(2,(max(pages) if pages else 1)+1):  # follow the venue list's pages
        s2,b2,_,_=get(u+('&' if '?' in u else '?')+f'pg={pg}')
        if s2!=200: iss.append(f'page {pg} status {s2}')
        listed|={int(x) for x in re.findall(r'data-id="(\d+)"',b2)}
    if pc!=dbn: iss.append(f'count shown {pc} != DB {dbn}')
    pins_ok='n/a'
    if level=='country':
        # county list counts must match the DB, and sum to the total
        rows=re.findall(r'<li><a href="([^"]+)"><span class="uf-cty-name">(.*?)</span> <span class="uf-cty-n">([\d,]+) venues?</span>',b)
        tot=0
        for href,nm,n in rows:
            n=int(n.replace(',','')); tot+=n
            dn=url_count(href)
            if dn!=n: iss.append(f'county list {html.unescape(nm)} shows {n}, DB {dn}')
        if tot!=dbn: iss.append(f'county list totals {tot} != DB {dbn}')
        listed_ok = tot==dbn
    else:
        if listed!=db: iss.append(f'venue list differs from DB (missing {sorted(db-listed)[:5]}, extra {sorted(listed-db)[:5]})')
        listed_ok = listed==db
    if ids:
        if level!='country' and ids!=db: iss.append(f'map pins differ from DB set (missing {sorted(db-ids)[:5]}, extra {sorted(ids-db)[:5]})')
        bad=[i for i in ids if i in V and not (BOX[V[i][0]][0]<=V[i][3]<=BOX[V[i][0]][1] and BOX[V[i][0]][2]<=V[i][4]<=BOX[V[i][0]][3])]
        if bad: iss.append(f'pins outside {c}: {bad[:5]}')
        if level=='city':
            t=LM.get((cs,rs,cis))
            far=[(i,round(km(t[3],t[4],V[i][3],V[i][4]),1)) for i in ids if i in V and t and t[3] and km(t[3],t[4],V[i][3],V[i][4])>30]
            if far: iss.append(f'pins over 30 km from the town centre: {far[:3]}')
        pins_ok='yes' if not any(x.startswith(('map pins','pins')) for x in iss) else 'no'
    elif level!='country' and dbn: iss.append('no map pins'); pins_ok='no'
    elif level=='country':
        pins_ok='country map (all venues in nation, loaded by filter)' if md else 'no map data'
    # breadcrumbs (JSON-LD)
    bc=None
    for m in re.findall(r'<script type="application/ld\+json">(.*?)</script>',b,re.S):
        try: d=json.loads(m)
        except Exception: continue
        if d.get('@type')=='BreadcrumbList': bc=d
    exp=['Home','Venues',c]+([REG.get((cs,rs),('',''))[1]] if level!='country' else [])+([name] if level=='city' else [])
    if not bc: iss.append('no breadcrumb JSON-LD')
    else:
        names=[x.get('name') for x in bc['itemListElement']]
        if names!=exp: iss.append(f'breadcrumbs {names} != {exp}')
        items=[x.get('item') for x in bc['itemListElement']]
        if level!='country' and len(items)>2 and items[2]!=f'{B}/location/{cs}/': iss.append(f'country crumb links {items[2]}')
        if level=='city' and len(items)>3 and items[3]!=f'{B}/location/{cs}/{rs}/': iss.append(f'county crumb links {items[3]}')
    rob=re.search(r"<meta name=['\"]robots['\"] content=['\"]([^'\"]+)",b)
    rob=rob.group(1) if rob else ''
    if 'noindex' not in rob: iss.append('not noindex (site should be noindex until approval)')
    hrefs=set(h for h in re.findall(r'href="(http://localhost/[^"#]*)"',b))
    for h in hrefs: links[h].add(u)
    empty=[h for h in hrefs if '/location/' in h and (url_count(h)==0)]
    if empty: iss.append(f'links to empty location pages: {empty[:3]}')
    return dict(url=u,level=level,country=c,status=s,secs=round(elapsed,3),venue_count=pc,db_count=dbn,match='yes' if pc==dbn and listed_ok else 'no',map_pins=pins_ok,robots=rob,h1=h1,issues='; '.join(iss))
with ThreadPoolExecutor(6) as ex:
    res=list(ex.map(crawl,urls))
# link check (every internal link seen on a location page, once)
def chk(h):
    try:
        r=urllib.request.urlopen(urllib.request.Request(h,headers={'User-Agent':'ukfd-crawl'}),timeout=60); return h,r.status
    except urllib.error.HTTPError as e: return h,e.code
    except Exception as e: return h,str(e)
skip=re.compile(r'wp-json|\.xml$|\.(css|js|webp|png|jpg|svg|woff2?)(\?|$)|/feed/|wp-content|xmlrpc|\?')
todo=[h for h in links if not skip.search(h)]
with ThreadPoolExecutor(8) as ex:
    st=dict(ex.map(chk,todo))
bad={h:s for h,s in st.items() if s!=200}
byurl={r['url']:r for r in res}
for h,s in bad.items():
    for u in links[h]:
        r=byurl[u]; r['issues']=(r['issues']+'; ' if r['issues'] else '')+f'broken link {h} ({s})'
# same-name towns across counties / nations stay separate
names=defaultdict(list)
for k,v in LM.items(): names[v[2].lower()].append(k)
dups={n:ks for n,ks in names.items() if len(ks)>1}
# sitemap coverage: every LM location with venues is in the sitemap, nothing else
sm={r['url'] for r in res}
want=set()
for (cs,rs,cis),v in LM.items():
    if dbset('city',cs,rs,cis): want.add(f'{B}/location/{cs}/{rs}/{cis}/')
    if dbset('region',cs,rs): want.add(f'{B}/location/{cs}/{rs}/')
    want.add(f'{B}/location/{cs}/')
w=csv.DictWriter(open(OUT,'w',newline=''),fieldnames=list(res[0]))
w.writeheader(); w.writerows(sorted(res,key=lambda r:({'country':0,'region':1,'city':2}[r['level']],r['url'])))
summ={'pages':len(res),'by_level':{l:sum(1 for r in res if r['level']==l) for l in ('country','region','city')},
 'by_country':{c:sum(1 for r in res if r['country']==c) for c in CS.values()},
 'status_200':sum(1 for r in res if r['status']==200),'match_yes':sum(1 for r in res if r['match']=='yes'),
 'with_issues':sum(1 for r in res if r['issues']),'links_checked':len(todo),'broken_links':len(bad),
 'sitemap_missing':sorted(want-sm)[:20],'sitemap_extra':sorted(sm-want)[:20],
 'same_name_towns':{n:['/'.join(k) for k in ks] for n,ks in dups.items()},
 'speed':{}}
for lvl in ('country','region','city'):
    for c in CS.values():
        t=[r['secs'] for r in res if r['level']==lvl and r['country']==c]
        if t: summ['speed'][f'{lvl}/{c}']={'n':len(t),'median_s':round(statistics.median(t),3),'max_s':round(max(t),3)}
json.dump(summ,open(OUT.replace('.csv','-summary.json'),'w'),indent=1)
print(json.dumps({k:v for k,v in summ.items() if k!='same_name_towns'},indent=1)); print('same-name towns:',len(dups))
for r in res:
    if r['issues']: print(r['url'],'|',r['issues'][:300])
