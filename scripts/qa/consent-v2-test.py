# 1.6.13 CONSENT-V2 test on the local harness (http://127.0.0.1:8092): ONE banner, one Accept for Independent Analytics + Google
# Analytics; footer "Cookie settings" reopens it; Decline stops GA (gtag.js gone after reload, _ga cookies cleared).
# Google hits other than gtag.js itself are ABORTED (logged, never sent), so Dan's GA gets no test data.
import json, re, sys, urllib.parse
from playwright.sync_api import sync_playwright
B = 'http://127.0.0.1:8092'
OUT = (sys.argv[1] if len(sys.argv) > 1 else '/workspace/shots-consent-v2').rstrip('/') + '/'
UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0 Safari/537.36'
GOOG = re.compile(r'(googletagmanager\.com|google-analytics\.com|doubleclick\.net|google\.com/(ccm|pagead|g/collect)|googleadservices)')
fails, report = [], []

def check(name, ok, info=''):
    report.append(('PASS' if ok else 'FAIL', name, info))
    if not ok:
        fails.append(name)

def flow(pw, label, width):
    br = pw.chromium.launch()
    mob = width < 600
    ctx = br.new_context(viewport={'width': width, 'height': 844 if mob else 900}, user_agent=UA, is_mobile=mob, has_touch=mob)
    log = []
    def route(r):
        u = r.request.url
        if 'googletagmanager.com/gtag/js' in u:
            log.append('LOADED gtag.js'); return r.continue_()
        log.append('ABORTED ' + u.split('?')[0]); return r.abort()
    ctx.route(GOOG, route)
    p = ctx.new_page()
    vis = lambda: p.evaluate("()=>{var b=document.getElementById('ukfd-cc');return !!b&&!b.hidden}")
    gt = lambda: p.evaluate("()=>!!document.querySelector('script[src*=\"googletagmanager.com/gtag/js\"]')")
    iawp = lambda: p.evaluate("()=>!!document.querySelector('#independent-analytics-script[data-ran]')")
    cookies = lambda: {c['name']: c['value'] for c in ctx.cookies()}
    p.goto(B + '/', wait_until='load'); p.wait_for_timeout(2500)
    txt = p.inner_text('#ukfd-cc') if vis() else ''
    check(label + ' first visit: banner shown', vis())
    check(label + ' banner names visitor stats AND Google Analytics', 'visitor stats and Google Analytics' in txt, txt.replace('\n', ' | '))
    check(label + ' first visit: no Google request at all', not log, str(log))
    p.screenshot(path=OUT + '01-banner-first-visit-%s.png' % label)
    p.click('#ukfd-cc [data-ukfd-cc="yes"]'); p.wait_for_timeout(3500)
    check(label + ' Accept: banner closes', not vis())
    check(label + ' Accept: gtag.js loads', gt() and 'LOADED gtag.js' in log, str(log[:3]))
    check(label + ' Accept: Independent Analytics runs', iawp())
    check(label + ' Accept: cookie ukfd_consent=yes', cookies().get('ukfd_consent') == 'yes')
    # footer link
    link = p.locator('footer [data-ukfd-cc-open]')
    link.scroll_into_view_if_needed(); p.wait_for_timeout(300)
    check(label + ' footer Cookie settings link visible', link.is_visible(), link.inner_text())
    p.evaluate("()=>{var l=document.querySelector('footer [data-ukfd-cc-open]');l.style.outline='3px solid #e33';l.style.outlineOffset='3px'}")
    p.screenshot(path=OUT + '02-footer-cookie-settings-link-%s.png' % label)  # link outlined in red for the screenshot only
    p.evaluate("()=>{var l=document.querySelector('footer [data-ukfd-cc-open]');l.style.outline='';}")
    url0 = p.url
    link.click(); p.wait_for_timeout(600)
    st = p.inner_text('#ukfd-cc .ukfd-cc-st') if vis() else ''
    check(label + ' footer link reopens banner (no navigation)', vis() and p.url == url0, p.url)
    check(label + ' reopened banner says both are on', 'are on' in st, st)
    p.screenshot(path=OUT + '03-reopened-banner-after-accept-%s.png' % label)
    # plant GA cookies like gtag.js would (in case the aborted hits stopped gtag writing them)
    p.evaluate("()=>{document.cookie='_ga=GA1.1.123.456;path=/;max-age=9999';document.cookie='_ga_TEST123=GS1.1.1;path=/;max-age=9999'}")
    n0 = len(log)
    with p.expect_navigation(wait_until='load', timeout=15000):
        p.click('#ukfd-cc [data-ukfd-cc="no"]')
    p.wait_for_timeout(3000)
    ck = cookies()
    check(label + ' Decline: page reloads and gtag.js is NOT loaded', not gt() and not [x for x in log[n0:]], str(log[n0:]))
    check(label + ' Decline: Independent Analytics not running', not iawp())
    check(label + ' Decline: GA cookies cleared', not [k for k in ck if k.startswith('_ga') or k in ('_gid',)], str(sorted(ck)))
    check(label + ' Decline: cookie ukfd_consent=no, banner closed', ck.get('ukfd_consent') == 'no' and not vis())
    dl = p.evaluate("()=>JSON.stringify((window.dataLayer||[]).filter(a=>a&&a[0]==='consent').map(a=>Array.from(a)))")
    check(label + ' Decline: consent default analytics_storage denied', '"analytics_storage":"denied"' in dl, dl[:160])
    p.locator('footer [data-ukfd-cc-open]').scroll_into_view_if_needed(); p.click('footer [data-ukfd-cc-open]'); p.wait_for_timeout(600)
    st = p.inner_text('#ukfd-cc .ukfd-cc-st') if vis() else ''
    check(label + ' reopened after Decline says both are off', 'are off' in st, st)
    p.screenshot(path=OUT + '04-reopened-banner-after-decline-%s.png' % label)
    # second page after decline: still nothing from Google
    n1 = len(log)
    p.goto(B + '/places/docklow-pools/', wait_until='load'); p.wait_for_timeout(2500)
    check(label + ' Decline: next page sends nothing to Google', not log[n1:], str(log[n1:]))
    br.close()

with sync_playwright() as pw:
    flow(pw, 'desktop', 1280)
    flow(pw, 'mobile', 390)
for r in report:
    print('\t'.join(r))
json.dump(report, open(OUT + 'consent-v2-results.json', 'w'), indent=1)
print('ALL PASS' if not fails else 'FAILED: %d' % len(fails))
sys.exit(1 if fails else 0)
