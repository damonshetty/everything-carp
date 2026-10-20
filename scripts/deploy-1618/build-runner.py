# Builds the 1.6.18 runner. Usage: python3 build-runner.py <token-file> <zip> <out>   (token is never printed)
import sys, hashlib, base64, os, json
D = os.path.dirname(os.path.abspath(__file__))
tok = open(sys.argv[1]).read().strip(); assert len(tok) >= 32 and tok.isalnum()
zsha = hashlib.sha256(open(sys.argv[2], 'rb').read()).hexdigest()
pg = open(os.path.join(D, 'pages-1618.json'), 'rb').read(); json.loads(pg)
ht = open(os.path.join(D, 'htaccess-block-1618.txt'), 'rb').read()
s = open(os.path.join(D, 'runner-src.php')).read()
for k, v in (('__TOKEN__', tok), ('__SHA__', zsha), ('__PAGESB64__', base64.b64encode(pg).decode()), ('__PAGESSHA__', hashlib.sha256(pg).hexdigest()), ('__HTB64__', base64.b64encode(ht).decode()), ('__HTSHA__', hashlib.sha256(ht).hexdigest())):
    assert k in s, k; s = s.replace(k, v)
assert '__TOKEN' not in s and '__SHA__' not in s and '__PAGES' not in s and '__HT' not in s
open(sys.argv[3], 'w').write(s); print('built', sys.argv[3], 'zip sha256', zsha)
