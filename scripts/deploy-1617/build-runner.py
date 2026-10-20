# Builds the runner. Usage: python3 build-runner.py <token-file> <out>
import sys, hashlib, base64, os, json
D = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
tok = open(sys.argv[1]).read().strip(); assert len(tok) >= 32 and tok.isalnum()
sha = lambda f: hashlib.sha256(open(os.path.join(D, f), 'rb').read()).hexdigest()
data = open(os.path.join(D, 'stay-1617.json'), 'rb').read(); json.loads(data)
riv = open(os.path.join(D, 'rivers-1617.json'), 'rb').read(); json.loads(riv)
s = ''.join(open(os.path.join(D, 'src', f)).read() for f in ('head.php', 'common-blocks.php', 'tail.php'))
for k, v in (('__TOKEN__', tok), ('__SHA__', sha('ukfd-child-1.6.17.zip')), ('__DATAB64__', base64.b64encode(data).decode()), ('__DATASHA__', hashlib.sha256(data).hexdigest()), ('__RIVB64__', base64.b64encode(riv).decode()), ('__RIVSHA__', hashlib.sha256(riv).hexdigest())):
    assert k in s, k; s = s.replace(k, v)
assert '__TOKEN' not in s and '__SHA' not in s and '__DATA' not in s and '__RIV' not in s
open(sys.argv[2], 'w').write(s); print('built', sys.argv[2])
