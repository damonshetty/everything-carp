"""Robots-aware cached fetcher.  Cache: /workspace/page-cache/pages/<sha1-16>.json, index.tsv (url, file, sha256(raw), date).
usage: python3 fetch.py urls.txt [--crawl N]   (--crawl: for each URL also fetch up to N same-site links that look like
       ticket/price/rule/membership/contact/lake pages)"""
import re, sys, html, json, subprocess, time, os, hashlib, urllib.robotparser as rp
from urllib.parse import urlparse, urljoin
C='/workspace/page-cache/'; UA='Mozilla/5.0 (X11; Linux x86_64) Chrome/120'
KW=re.compile(r'ticket|price|pricing|tariff|fee|rule|member|join|contact|find|location|direction|lake|pool|water|pond|mere|fishery|fishing|about|info|species|stock|night|book',re.I)
BAD=re.compile(r'\.(css|js|png|jpe?g|gif|svg|ico|woff2?|pdf|mp4|mp3|zip|xml)(\?|$)|wp-json|xmlrpc|/feed|/tag/|/category/|/author/|/cart|/checkout|/my-account|login|wp-admin|mailto:|tel:|javascript:|facebook|twitter|instagram|google|youtube|/news/|/blog/|/product|/shop|/brand|/basket|/20\d\d/',re.I)
def curl(u,t=20):
    p=subprocess.run(['curl','-sL','--compressed','--max-time',str(t),'--connect-timeout','10','-A',UA,'-w','\n__CODE__%{http_code} %{url_effective}',u],capture_output=True)
    raw=p.stdout.decode('utf-8','replace'); m=re.search(r'\n__CODE__(\d+) (\S*)$',raw)
    return (raw[:m.start()] if m else raw),(m.group(1) if m else 'ERR'),(m.group(2) if m else '')
def robots(scheme,host):
    f=C+'robots/'+host+'.json'
    if os.path.exists(f): return json.load(open(f))
    raw,code,eff=curl(f'{scheme}://{host}/robots.txt',15)
    st={'code':code,'body':raw if code=='200' else '','date':time.strftime('%Y-%m-%d %H:%M')}
    if code=='200' and '<html' in raw[:800].lower(): st['body']=''
    json.dump(st,open(f,'w')); return st
def allowed(u):
    pu=urlparse(u); st=robots(pu.scheme,pu.netloc); c=st['code']
    if c in ('401','403'): return False,f'robots {c} -> disallow all',0
    if c.startswith('5') or c in ('000','ERR'): return False,f'robots {c} unreachable -> disallow all',0
    if c!='200' or not st['body']: return True,f'no robots ({c})',0
    p=rp.RobotFileParser(); p.parse(st['body'].splitlines()); ok=p.can_fetch('*',u)
    return ok,('allowed' if ok else 'DISALLOWED'),(p.crawl_delay('*') or 0)
def key(u): return hashlib.sha1(u.encode()).hexdigest()[:16]
def load(u):
    f=C+'pages/'+key(u)+'.json'
    return json.load(open(f)) if os.path.exists(f) else None
TAG=os.environ.get('AREA','')
last={}
def get(u):
    d=load(u)
    if d: return d,'CACHED'
    ok,why,cd=allowed(u); host=urlparse(u).netloc
    if not ok:
        open(C+'log.tsv','a').write(f'{time.strftime("%Y-%m-%d %H:%M")}\t{TAG}\t{u}\tSKIP\t{why}\t\n'); return None,why
    if host in last and time.time()-last[host]<cd: time.sleep(cd-(time.time()-last[host]))
    raw,code,eff=curl(u); last[host]=time.time()
    t=re.sub(r'<script[\s\S]*?</script>|<style[\s\S]*?</style>|<noscript[\s\S]*?</noscript>|<svg[\s\S]*?</svg>',' ',raw,flags=re.I)
    t=re.sub(r'<(br|p|div|li|h\d|tr)[^>]*>','\n',t,flags=re.I); t=re.sub(r'<[^>]+>',' ',t)
    t=re.sub(r'[ \t\xa0]+',' ',html.unescape(t)); t=re.sub(r'\s*\n\s*','\n',t).strip()
    links=sorted(set(urljoin(eff or u,l) for l in re.findall(r'href=["\']([^"\'#]+)["\']',raw)))
    capv=bool(re.search(r'captcha|verify you are human|are you a robot|just a moment',t[:3000],re.I))
    caps=bool(re.search(r'recaptcha|hcaptcha|sgcaptcha|turnstile',raw,re.I))
    parked=bool(re.search(r'domain (is )?for sale|buy this domain|parked free|this domain has expired',t[:3000],re.I))
    d={'url':u,'code':code,'eff':eff,'text':t,'links':links,'captcha_visible':capv,'captcha_script':caps,'parked':parked,'robots':why,'cd':cd,'date':time.strftime('%Y-%m-%d %H:%M')}
    f=key(u)+'.json'; json.dump(d,open(C+'pages/'+f,'w'))
    open(C+'index.tsv','a').write(f'{u}\t{f}\t{hashlib.sha256(raw.encode()).hexdigest()}\t{d["date"]}\n')
    flag='CAPTCHA-visible' if capv else ('PARKED' if parked else '')
    open(C+'log.tsv','a').write(f'{d["date"]}\t{TAG}\t{u}\t{code}\t{why}\t{flag}\n')
    return d,code
def pick(d,n):
    h=urlparse(d['eff'] or d['url']).netloc.replace('www.','')
    c=[l.split('?')[0] for l in d['links'] if urlparse(l).netloc.replace('www.','')==h and not BAD.search(l) and KW.search(urlparse(l).path)]
    c=sorted(set(c),key=lambda l:(not re.search(r'ticket|price|member|rule|contact|find',l,re.I),len(l)))
    return [l for l in c if l.rstrip('/')!=(d['eff'] or d['url']).rstrip('/')][:n]
if __name__=='__main__':
    n=int(sys.argv[sys.argv.index('--crawl')+1]) if '--crawl' in sys.argv else 0
    for u in [l.strip() for l in open(sys.argv[1]) if l.strip() and not l.startswith('#')]:
        d,st=get(u); print(st,u,('-> '+d['eff']) if d and d['eff'].rstrip('/')!=u.rstrip('/') else '',('CAPTCHA' if d and d['captcha_visible'] else ''),flush=True)
        if d and n and d['code']=='200':
            for l in pick(d,n):
                d2,st2=get(l); print('  ',st2,l,flush=True)
