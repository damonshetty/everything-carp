# robots-aware fetcher; each page saved immediately to /workspace/gapfill-cache/pages/
# usage: python3 rf.py urls.txt
import re, sys, html, json, subprocess, time, os, hashlib, urllib.robotparser as rp
from urllib.parse import urlparse
C='/workspace/gapfill-cache/'; UA='Mozilla/5.0 (X11; Linux x86_64) Chrome/120'
def curl(u, t=20):
    p=subprocess.run(['curl','-sL','--max-time',str(t),'--connect-timeout','10','-A',UA,'-w','\n__CODE__%{http_code} %{url_effective}',u],capture_output=True)
    raw=p.stdout.decode('utf-8','replace'); m=re.search(r'\n__CODE__(\d+) (\S*)$',raw)
    code=m.group(1) if m else 'ERR'; eff=m.group(2) if m else ''; raw=raw[:m.start()] if m else raw
    return raw,code,eff
def robots(scheme, host):
    f=C+'robots/'+host+'.json'
    if os.path.exists(f): return json.load(open(f))
    raw,code,eff=curl(f'{scheme}://{host}/robots.txt',15)
    st={'code':code,'body':raw if code=='200' else '','fetched':time.strftime('%H:%M')}
    if code=='200' and '<html' in raw[:800].lower(): st['body']=''; st['note']='html instead of robots'
    json.dump(st,open(f,'w')); return st
def allowed(u):
    pu=urlparse(u); st=robots(pu.scheme,pu.netloc); c=st['code']
    if c in ('401','403'): return False,f'robots {c} -> disallow all',0
    if c.startswith('5') or c in ('000','ERR'): return False,f'robots {c} unreachable -> disallow all',0
    if c!='200' or not st['body']: return True,f'no robots ({c})',0
    p=rp.RobotFileParser(); p.parse(st['body'].splitlines())
    return p.can_fetch('*',u), ('allowed' if p.can_fetch('*',u) else 'DISALLOWED'), (p.crawl_delay('*') or 0)
def key(u): return hashlib.sha1(u.encode()).hexdigest()[:16]
def load(u):
    f=C+'pages/'+key(u)+'.json'
    return json.load(open(f)) if os.path.exists(f) else None
if __name__=='__main__':
    last={}
    for u in [l.strip() for l in open(sys.argv[1]) if l.strip() and not l.startswith('#')]:
        if load(u): print('CACHED',u,flush=True); continue
        ok,why,cd=allowed(u); host=urlparse(u).netloc
        if not ok:
            print('SKIP',why,u,flush=True); open(C+'log.tsv','a').write(f'{time.strftime("%H:%M")}\t{u}\tSKIP\t{why}\n'); continue
        if host in last and time.time()-last[host]<cd: time.sleep(cd-(time.time()-last[host]))
        raw,code,eff=curl(u); last[host]=time.time()
        t=re.sub(r'<script[\s\S]*?</script>|<style[\s\S]*?</style>|<noscript[\s\S]*?</noscript>',' ',raw,flags=re.I)
        t=re.sub(r'<[^>]+>',' ',t); t=re.sub(r'\s+',' ',html.unescape(t))
        links=sorted(set(re.findall(r'href=["\']([^"\'#]+)["\']',raw)))
        cap_visible=bool(re.search(r'captcha|verify you are human|are you a robot|Just a moment',t[:5000],re.I))
        cap_script=bool(re.search(r'recaptcha|hcaptcha|sgcaptcha|turnstile',raw,re.I))
        d={'url':u,'code':code,'eff':eff,'text':t,'links':links,'captcha_visible':cap_visible,'captcha_script':cap_script,'robots':why,'cd':cd,'time':time.strftime('%H:%M')}
        json.dump(d,open(C+'pages/'+key(u)+'.json','w'))
        open(C+'log.tsv','a').write(f'{d["time"]}\t{u}\t{code}\t{why}\t{"CAPTCHA-visible" if cap_visible else ""}\n')
        print(code,len(t),'CAPTCHA-VISIBLE' if cap_visible else '',why,f'cd={cd}' if cd else '',u,('->'+eff) if eff!=u else '',flush=True)
