from playwright.sync_api import sync_playwright
from urllib.parse import urlparse
with sync_playwright() as p:
    b=p.chromium.launch(); ctx=b.new_context(viewport={"width":1366,"height":900})
    blocked=[]
    def route(r):
        h=urlparse(r.request.url).hostname
        if h!="localhost": blocked.append(h); r.abort()
        else: r.continue_()
    ctx.route("**/*",route)
    for n,u in [("12-offline-essex-no-tiles","/location/england/essex/"),("13-offline-baulking","/places/baulking-lake/")]:
        pg=ctx.new_page(); r=pg.goto("http://localhost:8080"+u,wait_until="networkidle"); pg.wait_for_timeout(2000)
        m=pg.evaluate("document.querySelectorAll('.leaflet-marker-icon,.leaflet-marker-pane > *').length")
        pg.screenshot(path=f"/workspace/ec-demo-20261116/shots/{n}.png"); print(n,r.status,"markers",m)
    pg=ctx.new_page(); pg.goto("http://localhost:8080/places/baulking-lake/"); pg.screenshot(path="/workspace/ec-demo-20261116/shots/05b-venue-baulking-full.png",full_page=True)
    print("blocked hosts",sorted(set(blocked))); b.close()
