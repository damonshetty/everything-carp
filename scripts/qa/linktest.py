import re,urllib.request,html,sys,json
def fetch(u):
    try:
        r=urllib.request.urlopen(u,timeout=60); return r.status,r.read().decode('utf8','replace')
    except urllib.error.HTTPError as e: return e.code,''
def count(u):
    st,h=fetch(u)
    if st!=200: return st,0,''
    n=len(re.findall(r'class="[^"]*\bgeodir-post post-\d+',h))
    title=html.unescape((re.findall(r'<title>([^<]*)',h) or [''])[0])
    pages=[int(x) for x in re.findall(r'class="page-link[^"]*"[^>]*>(\d+)<',h)]
    last=max(pages) if pages else 1
    total=n
    if last>1:
        sep='&' if '?' in u else '?'
        # GD paginates as /page/N/ on archives and &paged on search
        lu=re.findall(r'href="([^"]*)">%d<'%last,h)
        st2,h2=fetch(html.unescape(lu[0])) if lu else (0,'')
        total=(last-1)*10+len(re.findall(r'class="[^"]*\bgeodir-post post-\d+',h2))
    return st,total,title
home=fetch('http://localhost/')[1]
links=[]
for cls,name in [('uf-chips','chip'),('uf-types','type'),('uf-topc','topcounty'),('uf-places','places'),('uf-nav','nav'),]:
    i=home.find('class="'+cls); seg=home[i:i+20000]
    end=seg.find('</section>') if cls not in ('uf-nav','uf-chips') else seg.find('</div>' if cls=='uf-chips' else '</nav>')
    for m in re.finditer(r'<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>',seg[:end],re.S):
        links.append((name,html.unescape(m.group(1)),re.sub(r'<[^>]+>|\s+',' ',m.group(2)).strip()[:40]))
extra=[('search','http://localhost/search/?geodir_search=1&stype=gd_place&snear=&sgeo_lat=&sgeo_lon=&s=Bank+End','keyword Bank End'),
       ('search','http://localhost/search/?geodir_search=1&stype=gd_place&snear=&sgeo_lat=&sgeo_lon=&s=Coventry','keyword Coventry'),
       ('nearme','http://localhost/search/?geodir_search=1&stype=gd_place&s=&snear=&sgeo_lat=52.40680&sgeo_lon=-1.51970&dist=25','Near me (Coventry coords)'),
       ('postcode','http://localhost/search/?geodir_search=1&stype=gd_place&s=&snear=DN9+3NT&sgeo_lat=53.48&sgeo_lon=-0.98&dist=25','postcode DN9 3NT')]
seen=set()
for k,u,t in links+extra:
    if (k,u) in seen: continue
    seen.add((k,u))
    st,n,title=count(u)
    print(f'{k:9} {st} results={n:4}  {t:32} {u}')
