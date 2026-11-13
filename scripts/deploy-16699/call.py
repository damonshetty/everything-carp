#!/usr/bin/env python3
"""call.py <step> [GET|POST] [apply]   EC_TARGET=test|live (default live). Token from private-tokens/<target>-names.json; never printed."""
import json, sys, os, urllib.request, urllib.parse, urllib.error
H = os.path.dirname(os.path.abspath(__file__))
step = sys.argv[1]
method = sys.argv[2] if len(sys.argv) > 2 and sys.argv[2] in ('GET','POST') else None
apply = 'apply' in sys.argv[2:]
target = os.environ.get('EC_TARGET', 'live')
N = json.load(open(f'{H}/private-tokens/{target}-names.json'))
tok = N['runner_token']
name = N['runner'] if os.environ.get('EC_RUNNER') == 'disabled' else N['runner_enabled']
base = 'http://127.0.0.1:8092/' if target == 'test' else 'https://everythingcarp.co.uk/'
url = base + name + '?step=' + urllib.parse.quote(step) + ('&apply=1' if apply else '')
if method is None:
    method = 'GET' if step == 'check' else 'POST'
hdr = {
    'X-EC-Deploy-Token': tok,
    'User-Agent': 'EverythingCarpOfficialReview/1.0',
    'Cache-Control': 'no-cache',
}
data = b'' if method == 'POST' else None
req = urllib.request.Request(url, data=data, headers=hdr, method=method)
try:
    r = urllib.request.urlopen(req, timeout=300)
    code, body = r.status, r.read()
except urllib.error.HTTPError as e:
    code, body = e.code, e.read()
out = os.environ.get('EC_CALL_OUT') or f'{H}/../{target}-run/{step}{"-apply" if apply else ""}.json'
open(out, 'wb').write(body)
# Print HTTP code and body; body is runner JSON and must not include the token.
sys.stdout.write(f'HTTP {code}\n')
sys.stdout.write(body.decode('utf-8', 'replace')[:20000])
sys.stdout.write('\n')
