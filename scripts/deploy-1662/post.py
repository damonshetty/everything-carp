# usage: python3 post.py <base url> <outdir>   tap targets + stylesheet list + screenshots (UA has ukfd-verify-bot)
import asyncio,sys,json
from playwright.async_api import async_playwright
B=sys.argv[1].rstrip('/'); O=sys.argv[2]
UA='Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Safari/537.36 ukfd-verify-bot'
TAP="""()=>{const out=[];for(const e of document.querySelectorAll('a[href],button,input:not([type=hidden]),select,summary,label[for],[role=button]')){const r=e.getBoundingClientRect();if(!r.width||!r.height)continue;const cs=getComputedStyle(e);if(cs.visibility=='hidden')continue;
if(e.tagName=='A'&&cs.display=='inline'&&e.parentElement&&/^(P|LI|TD|SPAN|EM|STRONG)$/.test(e.parentElement.tagName)&&e.parentElement.textContent.trim().length>e.textContent.trim().length+15)continue;
if(r.height<44||r.width<24)out.push(e.tagName.toLowerCase()+(e.className&&typeof e.className=='string'?'.'+e.className.trim().split(/\\s+/).join('.'):'')+' ['+e.parentElement.tagName+'.'+(e.parentElement.className||'').toString().slice(0,30)+'] '+(e.innerText||e.value||e.getAttribute('aria-label')||'').trim().slice(0,30)+' '+Math.round(r.width)+'x'+Math.round(r.height))}return out}"""
async def main():
  async with async_playwright() as p:
    b=await p.chromium.launch(executable_path='/usr/bin/google-chrome',args=['--no-sandbox']); rep=[]
    for w,h in ((390,844),(1366,900)):
      for consent in (None,'no'):
        c=await b.new_context(viewport={'width':w,'height':h},user_agent=UA,is_mobile=w<500,has_touch=w<500)
        if consent: await c.add_cookies([{'name':'ukfd_consent','value':consent,'url':B}])
        pg=await c.new_page(); tag='cookie' if not consent else 'clean'
        for n,path in (('home','/'),('first','/first-carp-lake-under-10/'),('kent','/location/england/kent/'),('chidd','/places/chiddingstone-castle-lake/'),('lodges','/guides/carp-fishing-lodges-cabins-cottages/'),('learn','/learn/'),('beginners','/carp-fishing-for-beginners/'),('maidstone','/location/england/kent/maidstone/'),('rawlings','/places/rawlings-retreat-newbury-aa/'),('cheapest','/cheapest-carp-day-tickets/'),('cheapest-price','/cheapest-carp-day-tickets/?sort=price'),('longmoor','/places/longmoor-lake-california-country-park/'),('quiz-easy','/quizzes/easy/')):
          r=await pg.goto(B+path,wait_until='networkidle'); await pg.wait_for_timeout(500)
          css=await pg.evaluate("()=>[...document.querySelectorAll('link[rel=stylesheet]')].map(l=>l.id+(l.media!='all'?'('+l.media+')':''))")
          crit=await pg.evaluate("()=>!!document.getElementById('ukfd-crit-text')")
          rep.append(f'== {w} {tag} {path} HTTP {r.status} | sheets {css} | inline crit {crit}')
          if consent and n in ('maidstone','rawlings'): rep += ['   '+x for x in await pg.evaluate(TAP)]
          if not consent and n in ('home','learn'):
            bb=await pg.locator('#ukfd-cc').bounding_box(); rep.append(f'   cookie box {bb}')
            await pg.screenshot(path=f'{O}/cookie-bar-{n}-{w}.png')
          if consent: await pg.screenshot(path=f'{O}/{n}-{w}.png',full_page=n.startswith('cheapest') or n=='longmoor')
        if consent and w==390:
          for city in ('London','Leeds'):
            await pg.goto(B+'/venues/',wait_until='networkidle'); i=pg.locator('input[type=search], input[name=s]').first
            await i.click(); await i.type(city,delay=60); await pg.wait_for_timeout(1500); await pg.screenshot(path=f'{O}/city-dropdown-{city.lower()}-390.png')
        await c.close()
    await b.close(); open(f'{O}/report.txt','w').write('\n'.join(rep)+'\n'); print('\n'.join(rep))
asyncio.run(main())
