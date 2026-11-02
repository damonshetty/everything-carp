#!/usr/bin/env python3
"""Polite read-only check of each venue's official website link.
Usage: link_check.py sites.tsv out.csv   (sites.tsv: post_id<TAB>slug<TAB>url, e.g. from `wp db query`)
HEAD (falls back to GET on 405/403/501), 1 request/second overall, real UA, no venue data changed.
Status: ok | redirect_same | redirect_other_domain | dead_4xx | server_5xx | dns_fail (possible lapsed domain) | timeout | ssl_error | error
"""
import csv, sys, time, socket, ssl, urllib.parse as up, urllib.request as ur, urllib.error as ue
UA = 'Mozilla/5.0 (compatible; EverythingCarpLinkCheck/1.0; +https://everythingcarp.co.uk/contact/)'
class NoRedir(ur.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
op = ur.build_opener(NoRedir)
def host(u): return (up.urlsplit(u).hostname or '').lower().removeprefix('www.')
def req(u, m):
    r = ur.Request(u, method=m, headers={'User-Agent': UA, 'Accept': 'text/html,*/*'})
    try:
        with op.open(r, timeout=15) as x: return x.status, x.headers.get('Location')
    except ue.HTTPError as e: return e.code, e.headers.get('Location')
def check(u, last=[0.0]):
    hops, cur = 0, u
    while True:
        w = 1.0 - (time.time() - last[0]);  time.sleep(max(0, w)); last[0] = time.time()
        try:
            c, loc = req(cur, 'HEAD')
            if c in (403, 405, 501): last[0] = time.time(); time.sleep(1); c, loc = req(cur, 'GET')
        except ue.URLError as e:
            r = e.reason
            if isinstance(r, socket.gaierror): return 'dns_fail', '', cur
            if isinstance(r, ssl.SSLError): return 'ssl_error', '', cur
            if isinstance(r, (socket.timeout, TimeoutError)): return 'timeout', '', cur
            return 'error', str(r)[:80], cur
        except (socket.timeout, TimeoutError): return 'timeout', '', cur
        except Exception as e: return 'error', str(e)[:80], cur
        if c in (301, 302, 303, 307, 308) and loc and hops < 5:
            cur = up.urljoin(cur, loc); hops += 1; continue
        if c >= 500: s = 'server_5xx'
        elif c >= 400: s = 'dead_4xx'
        elif hops and host(cur) != host(u): s = 'redirect_other_domain'
        elif hops: s = 'redirect_same'
        else: s = 'ok'
        return s, str(c), cur
rows = [l.rstrip('\n').split('\t') for l in open(sys.argv[1]) if l.count('\t') >= 2]
with open(sys.argv[2], 'w', newline='') as f:
    w = csv.writer(f); w.writerow(['post_id', 'slug', 'url', 'status', 'http_code', 'final_url'])
    for pid, slug, url in rows:
        url = url.strip()
        if not url: w.writerow([pid, slug, '', 'no_url', '', '']); continue
        if not url.startswith('http'): url = 'https://' + url
        s, c, fin = check(url); w.writerow([pid, slug, url, s, c, fin]); f.flush()
