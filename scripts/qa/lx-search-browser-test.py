# 1.6.13 LX-SEARCH browser test on the local harness (http://127.0.0.1:8092). Banner hidden via ukfd_consent=no.
import json, re
from playwright.sync_api import sync_playwright
B='http://127.0.0.1:8092'; OUT='/workspace/shots-lx-search/'
UA='Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0 Safari/537.36'
res=[]
def info(p):
    return p.evaluate("""()=>({url:location.href,
      count:(document.querySelector('.uf-count')||{}).textContent||'',
      h1:(document.querySelector('h1')||{}).textContent||'',
      chips:[...document.querySelectorAll('.uf-chip,.uf-qc a,.uf-qc span,[class*=chip]')].map(e=>e.textContent.trim()).filter(t=>/exclusive/i.test(t)).slice(0,4),
      cards:document.querySelectorAll('.uf-card,.uf-vcard,article.uf-v').length,
      ws:[...document.querySelectorAll('.uf-ws a, .uf-ws h2')].map(e=>e.textContent.trim()).slice(0,6)})""")
with sync_playwright() as pw:
    br=pw.chromium.launch()
    for w in (1280,390):
        ctx=br.new_context(viewport={'width':w,'height':900 if w>600 else 844},user_agent=UA,is_mobile=w<600)
        ctx.add_cookies([{'name':'ukfd_consent','value':'no','url':B}])
        ctx.route(re.compile(r'google|doubleclick'),lambda r:r.abort())
        p=ctx.new_page(); tag='desktop' if w>600 else 'mobile'
        for q in ['exclusive lake','whole lake hire','lake exclusive kent']:
            p.goto(B+'/venues/',wait_until='load'); p.wait_for_timeout(800)
            inp=p.locator('form[data-uf-search] input[name="s"]').first
            inp.click(); inp.fill(''); inp.type(q,delay=40); p.wait_for_timeout(1500)
            rows=p.evaluate("()=>[...document.querySelectorAll('.uf-sugg li')].map(l=>l.textContent.trim()).slice(0,5)")
            slug=q.replace(' ','-')
            if q!='lake exclusive kent' or w>600:
                p.screenshot(path=OUT+f'typed-{slug}-suggest-{tag}.png')
            inp.press('Escape'); 
            with p.expect_navigation(): inp.press('Enter')
            p.wait_for_timeout(1200)
            i=info(p); i.update({'query':q,'width':w,'suggest_rows':rows}); res.append(i)
            p.screenshot(path=OUT+f'typed-{slug}-results-{tag}.png')
        # site search (/?s=) and the 'hire' control
        for q in ['exclusive hire','hire']:
            p.goto(B+'/?s='+q.replace(' ','+'),wait_until='load'); p.wait_for_timeout(800)
            i=info(p); i.update({'query':'/?s='+q,'width':w}); res.append(i)
            if w>600: p.screenshot(path=OUT+f'site-search-{q.replace(" ","-")}-{tag}.png')
        ctx.close()
    br.close()
json.dump(res,open(OUT+'lx-browser-test.json','w'),indent=1)
for r in res: print(r['width'],r['query'],'|',r['url'].replace(B,''),'|',r['count'].strip()[:80],'|',r['chips'],'| sugg',r.get('suggest_rows','')[:2],'| ws',r['ws'][:3])
