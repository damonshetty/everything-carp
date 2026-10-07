import re, sys, json, urllib.parse, urllib.request, html, csv, time
Q = sys.argv[1:] or ["Wales","Scotland","Northern Ireland","NI","England","UK","Gwynedd","Isle of Anglesey","Ynys Môn","Anglesey","Powys","Fife","Highland","Highlands","West Lothian","County Fermanagh","Co. Fermanagh","Fermanagh","County Down","Co Antrim","Tyrone","County Londonderry","County Derry","Derry","Londonderry","Derry/Londonderry","Caerdydd","Abertawe","Cardiff","Swansea","Wrexham","Bangor","Glasgow","Edinburgh","Aberdeen","Dundee","Inverness","Belfast","Enniskillen","Omagh","Newry","Dyfed","Clwyd","carp Fife","toilets Belfast","trout Scotland","carp Wales","trout near Enniskillen","carp bangor","fishing near me","CF10","SA1","LL57","SY23","NP20","LD1","G1","EH1","AB10","KY1","PH1","DD1","IV1","DG1","TD1","BT1","BT74","BT74 7","Kent","Witney"]
rows=[]
def get(u):
    t=time.time(); r=urllib.request.urlopen(u, timeout=60); b=r.read().decode('utf-8','replace'); return r.status, b, time.time()-t
for q in Q:
    u='http://localhost/?'+urllib.parse.urlencode({'geodir_search':1,'stype':'gd_place','s':q})
    st,b,t=get(u)
    h1=re.search(r'<h1[^>]*>(.*?)</h1>',b,re.S); h1=html.unescape(re.sub('<[^>]+>','',h1.group(1))).strip() if h1 else ''
    title=re.search(r'<title>(.*?)</title>',b,re.S); title=html.unescape(title.group(1)).strip() if title else ''
    cnt=re.search(r'id="uf-count">(.*?)</p>',b,re.S); cnt=html.unescape(re.sub('<[^>]+>','',cnt.group(1))).strip() if cnt else ''
    cards=[html.unescape(re.sub('<[^>]+>','',x)) for x in re.findall(r'uf-areahit.*?class="uf-rlink"[^>]*>(.*?)</a>',b,re.S)]
    first=[html.unescape(x) for x in re.findall(r'<li class="uf-row(?! uf-clubhit)[^"]*".*?class="uf-rloc"[^>]*>(.*?)</p>',b,re.S)][:3]
    eng='England' in h1 or 'England' in title
    nores='uf-nores' in b
    nat=re.findall(r'uf-nores-nat">(.*?)</p>',b)
    rows.append(dict(query=q,status=st,secs=round(t,2),h1=h1,title=title,count=cnt,area_cards=' | '.join(cards),first_results=' | '.join(re.sub('<[^>]+>','',f) for f in first),no_results=nores,england_in_title=eng))
    print(f"{q!r:24} {st} {t:.2f}s | {h1} | {cnt[:60]} | cards: {' | '.join(cards)[:160]} | nores={nores} | {' | '.join(re.sub('<[^>]+>','',f) for f in first)[:120]}")
if len(sys.argv)==1:
    w=csv.DictWriter(open('/workspace/launch/nations-launch/verify/search-tests.csv','w',newline=''),fieldnames=list(rows[0]))
    w.writeheader(); w.writerows(rows)
