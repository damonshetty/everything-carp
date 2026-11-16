import json, re, sys
from urllib.parse import urlparse
from playwright.sync_api import sync_playwright
B="http://localhost:8080"
pages=[("01-home","/"),("02-county-essex","/location/england/essex/"),("03-town-chelmsford","/location/england/essex/chelmsford/"),
("04-search-carp","/?geodir_search=1&stype=gd_place&s=carp&snear="),("05-venue-baulking","/places/baulking-lake/"),
("06-venue-hollow-ponds","/places/hollow-ponds-epping-forest/"),("07-venue-newland-hall","/places/newland-hall-fishery/"),
("08-venue-pype-hayes","/places/pype-hayes-park-birmingham-city-council/"),("09-venue-earlswood","/places/earlswood-lower-lake-horley-piscatorial-society/"),
("10-places-all","/places/")]
out={}
with sync_playwright() as p:
    b=p.chromium.launch()
    ctx=b.new_context(viewport={"width":1366,"height":900})
    for name,path in pages:
        pg=ctx.new_page(); ext={}; live=[]; badimg=[]; errs=[]
        def onreq(r):
            h=urlparse(r.url).hostname or ""
            if "everythingcarp" in h: live.append(r.url)
            elif h not in ("localhost",""): ext[h]=ext.get(h,0)+1
        pg.on("request",onreq)
        pg.on("response",lambda r: badimg.append((r.status,r.url)) if r.status>=400 else None)
        pg.on("pageerror",lambda e: errs.append(str(e)[:150]))
        try:
            resp=pg.goto(B+path,wait_until="networkidle",timeout=45000)
        except Exception as e:
            resp=None; errs.append("goto:"+str(e)[:100])
        pg.wait_for_timeout(2500)
        info=pg.evaluate("""()=>({title:document.title,
          imgs:[...document.images].filter(i=>i.currentSrc).length,
          imgsBroken:[...document.images].filter(i=>i.complete&&i.currentSrc&&i.naturalWidth===0).map(i=>i.currentSrc).slice(0,5),
          maps:document.querySelectorAll('.leaflet-container,.geodir_map_container,[id*=map_canvas]').length,
          markers:document.querySelectorAll('.leaflet-marker-icon,.leaflet-marker-pane img,.leaflet-marker-pane div').length,
          tiles:document.querySelectorAll('.leaflet-tile-loaded').length,
          tilesAll:document.querySelectorAll('.leaflet-tile').length})""")
        pg.screenshot(path=f"/workspace/ec-demo-20261116/shots/{name}.png",full_page=False)
        out[name]=dict(path=path,status=resp.status if resp else None,ext_hosts=ext,live_requests=live,http_errors=badimg[:8],js_errors=errs[:3],**info)
        pg.close()
    # interactive search from home page
    pg=ctx.new_page(); pg.goto(B+"/",wait_until="networkidle")
    inp=pg.locator("input[name='s']:visible").first
    ok=inp.count()>0
    if ok:
        inp.fill("Baulking"); inp.press("Enter"); pg.wait_for_load_state("networkidle"); pg.wait_for_timeout(1500)
        pg.screenshot(path="/workspace/ec-demo-20261116/shots/11-home-search-baulking.png")
        out["11-home-search"]=dict(url=pg.url,title=pg.title(),hasBaulking=("Baulking" in pg.content()))
    else: out["11-home-search"]="no visible search input"
    b.close()
json.dump(out,open("/workspace/ec-demo-20261116/test/browser-results.json","w"),indent=1)
for k,v in out.items(): print(k, json.dumps(v)[:600])
