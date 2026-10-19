# Consent gate proof for drafts-1613 (local harness http://127.0.0.1:8092, copy of the site + Site Kit 1.189.0 with the
# live Site Kit settings). Google requests other than gtag.js itself are ABORTED (logged, never sent) so Dan's GA gets no test hits.
import json, time, re, urllib.parse
from playwright.sync_api import sync_playwright
B = 'http://127.0.0.1:8092'
OUT = '/workspace/shots-consent/'
UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0 Safari/537.36'
GOOG = re.compile(r'(googletagmanager\.com|google-analytics\.com|doubleclick\.net|google\.com/(ccm|pagead|g/collect)|googleadservices)')
results = []

def run(pw, name, path='/', width=1280, cookie=None, action=None, shots=()):
    br = pw.chromium.launch()
    ctx = br.new_context(viewport={'width': width, 'height': 844 if width < 600 else 900}, user_agent=UA, is_mobile=width < 600)
    if cookie:
        ctx.add_cookies([{'name': 'ukfd_consent', 'value': cookie, 'url': B}])
    log = []
    def route(r):
        u = r.request.url
        if 'googletagmanager.com/gtag/js' in u:
            log.append(('LOADED', u)); return r.continue_()
        q = urllib.parse.parse_qs(urllib.parse.urlparse(u).query)
        log.append(('ABORTED(would send)', u.split('?')[0] + ('  gcs=' + q['gcs'][0] if 'gcs' in q else '') + ('  en=' + q['en'][0] if 'en' in q else '')))
        return r.abort()
    ctx.route(GOOG, route)
    p = ctx.new_page()
    p.goto(B + path, wait_until='load'); p.wait_for_timeout(3500)
    phase = {}
    def snap(tag):
        dl = p.evaluate("()=>JSON.stringify((window.dataLayer||[]).filter(a=>a&&a[0]==='consent').map(a=>Array.from(a)))")
        phase[tag] = {'google_requests': list(log), 'consent_calls': json.loads(dl),
                      'gtag_script_live': p.evaluate("()=>!!document.querySelector('script[src*=\"googletagmanager.com/gtag/js\"]')"),
                      'banner_visible': p.evaluate("()=>{var b=document.getElementById('ukfd-cc');return !!b&&!b.hidden}")}
    snap('on_load')
    if 'before' in shots: p.screenshot(path=OUT + shots['before'])
    if action:
        n0 = len(log)
        p.click('#ukfd-cc [data-ukfd-cc="%s"]' % action); p.wait_for_timeout(4000)
        snap('after_' + action)
        phase['after_' + action]['new_google_requests'] = log[n0:]
    if 'after' in shots: p.screenshot(path=OUT + shots['after'])
    results.append({'scenario': name, 'path': path, 'width': width, 'cookie': cookie, 'phases': phase})
    br.close()

with sync_playwright() as pw:
    run(pw, 'A. TODAY (gate off, = live now): no choice made yet', '/?harness_gate=off', shots={'before': 'A-live-today-before-choice-desktop.png'})
    run(pw, 'B. DRAFT: no choice yet, then Accept', '/', action='yes', shots={'before': 'B-draft-banner-before-desktop.png', 'after': 'B-draft-after-accept-desktop.png'})
    run(pw, 'B-mobile. DRAFT: no choice yet, then Accept (390px)', '/', width=390, action='yes', shots={'before': 'B-draft-banner-before-mobile.png', 'after': 'B-draft-after-accept-mobile.png'})
    run(pw, 'C. DRAFT: Decline', '/', action='no', shots={'after': 'C-draft-after-decline-desktop.png'})
    run(pw, 'D. DRAFT: returning visitor who accepted earlier (cookie yes)', '/', cookie='yes')
    run(pw, 'E. DRAFT: returning visitor who declined earlier (cookie no)', '/', cookie='no')
    run(pw, 'F. DRAFT: venue page, no choice', '/places/panshill-fishery/')
    run(pw, 'G. DRAFT: search page, no choice', '/search/?geodir_search=1&stype=gd_place&s=kent')
json.dump(results, open(OUT + 'network-proof.json', 'w'), indent=1)
# Human-readable proof page + screenshot
rows = ''
for r in results:
    for ph, d in r['phases'].items():
        reqs = d.get('new_google_requests', d['google_requests'])
        req = '<br>'.join('%s %s' % x for x in reqs) or '<b class=ok>none</b>'
        cons = '<br>'.join(json.dumps(c[1:]) for c in d['consent_calls']) or '–'
        rows += '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td class=s>%s</td><td class=s>%s</td></tr>' % (r['scenario'], ph, 'yes' if d['banner_visible'] else 'no', 'yes' if d['gtag_script_live'] else '<b class=ok>no</b>', req, cons)
html = '''<html><head><meta charset=utf-8><style>body{font:14px Arial;margin:16px}td,th{border:1px solid #999;padding:5px;vertical-align:top}table{border-collapse:collapse}
.s{font:11px monospace;max-width:520px;word-break:break-all}.ok{color:#08711c}</style></head><body>
<h2>Google tag consent gate: network proof (local harness, Site Kit 1.189.0, GT-KVFT86D4, %s)</h2>
<p>"google requests" = every request to Google domains seen by the browser in that phase. gtag.js is allowed to load; all hits
(collect etc.) are aborted by the test so nothing reaches Dan's GA. gcs=G100 means analytics denied, G101 analytics granted (ads denied).</p>
<table><tr><th>Scenario</th><th>Phase</th><th>Banner shown</th><th>gtag.js loaded</th><th>Google requests</th><th>Consent calls in dataLayer</th></tr>%s</table></body></html>''' % (time.strftime('%d %b %Y %H:%M %Z'), rows)
open(OUT + 'network-proof.html', 'w').write(html)
with sync_playwright() as pw:
    br = pw.chromium.launch(); p = br.new_page(viewport={'width': 1500, 'height': 900}); p.goto('file://' + OUT + 'network-proof.html'); p.screenshot(path=OUT + 'network-proof.png', full_page=True); br.close()
for r in results:
    for ph, d in r['phases'].items():
        reqs = d.get('new_google_requests', d['google_requests'])
        print(r['scenario'], '|', ph, '| banner', d['banner_visible'], '| gtag live', d['gtag_script_live'], '|', [x[0] + ' ' + x[1][:90] for x in reqs], '|', [c[1:] for c in d['consent_calls']])
