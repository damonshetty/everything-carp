"""Compact per-site extract from the page cache (boilerplate lines removed).
usage: python3 extract.py host-or-url [...] [--max 2500] [--grep carp|£]"""
import sys, re, json, os, glob, collections
from urllib.parse import urlparse
C='/workspace/page-cache/'
args=[a for a in sys.argv[1:] if not a.startswith('--')]
mx=int(sys.argv[sys.argv.index('--max')+1]) if '--max' in sys.argv else 2500
if '--max' in sys.argv: args.remove(str(mx))
PC=re.compile(r'\b[A-Z]{1,2}\d[A-Z\d]? ?\d[A-Z]{2}\b')
pages=[json.load(open(f)) for f in glob.glob(C+'pages/*.json')]
for a in args:
    h=urlparse(a).netloc if '://' in a else a; h=h.replace('www.','')
    ps=[p for p in pages if urlparse(p['url']).netloc.replace('www.','')==h]
    ps.sort(key=lambda p:len(p['url'])); seen=set(); ps=[p for p in ps if not ((p.get('eff') or p['url']).rstrip('/') in seen or seen.add((p.get('eff') or p['url']).rstrip('/')))]
    cnt=collections.Counter(l for p in ps for l in set(p['text'].split('\n')))
    boiler={l for l,c in cnt.items() if len(ps)>2 and c>=max(2,len(ps)*0.6)}
    print(f'##### {h} ({len(ps)} pages)')
    allt=' '.join(p['text'] for p in ps)
    print('postcodes:',sorted(set(PC.findall(allt)))[:8],'| phones:',sorted(set(re.findall(r'\b0\d{3,4} ?\d{3} ?\d{3,4}\b',allt)))[:5],'| emails:',sorted(set(re.findall(r'[\w.+-]+@[\w-]+\.[\w.]+',allt)))[:3])
    for p in ps:
        flags=' '.join(k for k in ('captcha_visible','parked') if p.get(k))
        lines=[l for l in p['text'].split('\n') if l not in boiler and len(l)>2]
        t=' | '.join(dict.fromkeys(lines))
        print(f"== {p['url']} [{p['code']}] {flags}\n{t[:mx]}")
