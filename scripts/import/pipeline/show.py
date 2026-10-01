"""show.py URL [URL...] [--max N] [--from TEXT]: boilerplate-stripped text of specific cached pages (dedup lines vs same-host pages)."""
import sys,json,glob,collections,re
from urllib.parse import urlparse
sys.path.insert(0,'/workspace/pipeline'); from fetch import load
a=sys.argv[1:]; mx=int(a[a.index('--max')+1]) if '--max' in a else 3000
fr=a[a.index('--from')+1] if '--from' in a else None
us=[x for i,x in enumerate(a) if x.startswith('http')]
idx={}
for l in open('/workspace/page-cache/index.tsv'):
    p=l.split('\t'); idx.setdefault(urlparse(p[0]).netloc.replace('www.',''),[]).append(p[0])
for u in us:
    d=load(u)
    if not d: print('== NOT CACHED',u); continue
    h=urlparse(u).netloc.replace('www.',''); sib=[load(x) for x in set(idx.get(h,[]))][:40]
    cnt=collections.Counter(l for s in sib if s for l in set(s['text'].split('\n')))
    n=len([s for s in sib if s]); boiler={l for l,c in cnt.items() if n>2 and c>=max(2,n*0.6)}
    t=' | '.join(l for l in d['text'].split('\n') if l not in boiler)
    if fr and fr in t: t=t[t.index(fr):]
    print(f'== {u} [{d["code"]}]'); print(t[:mx])
