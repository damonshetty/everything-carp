import json,glob,re,csv,subprocess,collections,urllib.parse
def dom(u):
    try: h=urllib.parse.urlparse(u.strip()).netloc.lower()
    except: return ''
    return h[4:] if h.startswith('www.') else h
corp=collections.defaultdict(list)
for f in glob.glob('/workspace/launch/*/pages/*.json'):
    try: d=json.load(open(f))
    except: continue
    if isinstance(d,dict) and 'pages' in d:
        for p in d['pages']:
            corp[dom(p.get('final') or p.get('url',''))].append(p.get('text') or '')
            corp[dom(d.get('home',''))].append(p.get('text') or '')
for f in glob.glob('/workspace/page-cache/pages/*.json')+glob.glob('/workspace/gapfill-cache/pages/*.json'):
    try: d=json.load(open(f))
    except: continue
    if isinstance(d,dict):
        corp[dom(d.get('eff') or d.get('url',''))].append(d.get('text') or '')
        corp[dom(d.get('url',''))].append(d.get('text') or '')
FIELDS=['price_notes','concessions_notes','membership_notes','night_fishing_notes','trout_ticket_notes','guest_notes','special_offers']
q="SELECT d.post_id,d.venue_id,REPLACE(p.post_title,'\\t',' '),REPLACE(CONCAT_WS(' ',d.website,d.source_urls,d.onsite_sources),'\\t',' ')," + ",".join("REPLACE(REPLACE(IFNULL(d.%s,''),'\\t',' '),'\\n',' ')"%f for f in FIELDS)+" FROM wp_geodir_gd_place_detail d JOIN wp_posts p ON p.ID=d.post_id WHERE p.post_status='publish'"
out=subprocess.run(['sudo','mysql','-N','-B','fishing_dir','-e',q],capture_output=True,text=True,timeout=30).stdout
label=r'(?:adults?|juniors?|child(?:ren)?|kids|seniors?|over[- ]?6[05]s?|65\+|disabled|concessions?|conc\.?|OAPs?|guests?|members?|non[- ]members?|family|couple|spouse|infants|season|annual|membership|tickets?|permits?|full|off[- ]peak|joining fee|fee|fees|day|days|night|overnight|evening|week|weekly|half[- ]day|late|24h|48h|72h|24hr|48hr|24 hours?|48 hours?|session|cost|costs|price|at just|about|renewals?|carrier|boat|second rod|extra rod|whip|visitors?|non-fishing|catch(?: and| &) release|C&R)'
stop=r'(?!\s?[–-]\s?\d|[\d%:.,]\d|\+|/|-[A-Za-z]|\s*(?:am|pm|a\.m|p\.m|lb|lbs|kg|%|pegs?|lakes?|acres?|miles?|yards?|hrs?|hours?|h\b|rods?|years?|yrs?|fish|C&R|days?|nights?|weeks?|months?|metres?|m\b|ft\b|oz|minutes?|mins?|members|anglers?|people|places|swims?|and under|or under|and over|st\b|nd\b|rd\b|th\b)|\s+(?:and|or)\s+(?:under|over)|\s*[-–]?\s*(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\b)'
num=r'((?!(?:19|20)\d\d\b)\d{1,4}(?:\.\d{2})?)'
pat=re.compile(r'(?<![£\w-])('+label+r'(?:\s*\([^)]*\))?\s*(?:ticket|permit)?\s*(?:\d rods?\s*)?[:=]?\s*)'+num+r'\b'+stop,re.I)
pat2=re.compile(r'(?<![£\w])(\d rods?[:=]?\s+)'+num+r'\b'+stop,re.I)
pat3=re.compile(r'([,;(/]\s*)'+num+r'\b(?=\s*(?:\)|,|;|$|/|\s+(?:per|a day|each|for)\b))',re.I)
res=[]
for line in out.strip().split('\n'):
    c=line.split('\t'); pid,vid,title,urls=c[:4]; vals=dict(zip(FIELDS,c[4:]))
    doms={dom(u) for u in re.split(r'[\s;]+',urls) if u.startswith('http')}
    txt=' '.join(t for d_ in doms for t in corp.get(d_,[]))
    pounds=set(re.findall(r'£\s?(\d{1,4}(?:\.\d{2})?)',txt))
    pounds|={p[:-3] for p in pounds if p.endswith('.00')}
    for f,v in vals.items():
        if not v or not re.search(r'\d',v): continue
        new=v; changes=[]; unver=[]
        def rep(m,g=2):
            n=m.group(g); pre=m.group(1)
            if n in pounds or (n+'.00') in pounds:
                changes.append(n); return pre+'£'+n
            unver.append(n); return m.group(0)
        prev=None
        while prev!=new:
            prev=new
            new=pat.sub(rep,new); new=pat2.sub(rep,new)
            # list continuation only if field already has £ and a number follows comma after a £ value
            if '£' in new:
                new=re.sub(r'(£\d[\d.]*[^;.,()]{0,40}?,\s*(?:'+label+r')?\s*)'+num+r'\b'+stop,lambda m:rep(m),new,flags=re.I)
        if changes or unver:
            res.append([pid,vid,title,f,v,new,' '.join(changes),' '.join(sorted(set(unver))),'Y' if txt else 'N'])
w=csv.writer(open('/workspace/launch/decisions3/pound_scan.csv','w',newline=''),quoting=csv.QUOTE_ALL)
w.writerow(['post_id','venue_id','title','field','old','new','added','unverified','have_text']); w.writerows(res)
print(len(res), sum(1 for r in res if r[6]), sum(1 for r in res if r[8]=='N'))
