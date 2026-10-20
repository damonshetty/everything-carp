# Scans saved OFFICIAL venue pages for camping / touring evidence. Output: camping-scan.csv (all hits), camping-candidates.csv (not yet typed).
import json,glob,os,re,csv
V={str(r['post_id']):r for r in json.load(open('venues.json'))}
docs={}  # id -> list of (url,text)
for f in glob.glob('/workspace/overnight-1615/pages/*.json'):
    vid=os.path.basename(f)[:-5]
    for u,t in json.load(open(f)): docs.setdefault(vid,[]).append((u,t))
for idx,base in [('/workspace/winter-lodges/crawl.json','/workspace/winter-lodges/sources'),('/workspace/launch/hot-tub-crawl.json','/workspace/launch/hot-tub-sources'),('/workspace/launch/hot-tub-crawl-1016.json','/workspace/launch/hot-tub-sources'),('/workspace/launch/hot-tub-crawl-retry.json','/workspace/launch/hot-tub-sources')]:
    if not os.path.exists(idx): continue
    for e in json.load(open(idx)):
        for p in e.get('pages',[]):
            fn=os.path.join(base,str(e['post_id']),p[2]) if len(p)>2 and p[2] else ''
            if fn and os.path.exists(fn): docs.setdefault(str(e['post_id']),[]).append((p[0],open(fn,errors='ignore').read()))
RX=re.compile(r"\b(touring (?:caravans?|pitch(?:es)?|park|site)|campervans?|motorhomes?|camp ?sites?|camping (?:field|pitch(?:es)?|area|site|is available|available|allowed)|tent pitch(?:es)?|pitch (?:a|your) tent|tents? (?:are )?(?:welcome|allowed|permitted)|caravan (?:site|park|club|pitch(?:es)?)|hook-?ups?|electric (?:pitches|hook)|certificated (?:site|location)|\bCL site|hard ?standings?)\b",re.I)
NEG=re.compile(r"no (?:camping|tents|caravans|motorhomes)|not (?:allowed|permitted)|bivv",re.I)
hits={}
for vid,L in docs.items():
    if vid not in V: continue
    for u,t in L:
        t=re.sub(r'\s+',' ',t)
        for m in RX.finditer(t):
            s=t[max(0,m.start()-110):m.end()+110]
            if NEG.search(t[max(0,m.start()-40):m.end()+40]): continue
            hits.setdefault(vid,[]).append((u,m.group(0),s))
def typed(r): return bool(re.search(r'camping|caravans|hook-ups',r['accommodation_types'] or ''))
with open('camping-scan.csv','w',newline='') as f:
    w=csv.writer(f); w.writerow(['venue_id','name','already_typed','match','evidence_quote','source_url'])
    for vid,H in sorted(hits.items(),key=lambda x:int(x[0])):
        seen=set()
        for u,g,s in H:
            if (g.lower(),u) in seen: continue
            seen.add((g.lower(),u)); w.writerow([vid,V[vid]['post_title'],'yes' if typed(V[vid]) else 'no',g,s,u])
print('venues with docs',len([v for v in docs if v in V]),'with hits',len(hits),'untyped with hits',sum(1 for v in hits if not typed(V[v])))
for v in sorted(hits,key=int):
    if not typed(V[v]): print(v,V[v]['post_title'][:40],'|',V[v]['venue_type'],'|',V[v]['accommodation_types'],'|',sorted({g.lower() for _,g,_ in hits[v]}))
