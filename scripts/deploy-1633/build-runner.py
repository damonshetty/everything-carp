# Builds the 1.6.33 runner (copy of 1.6.27 approach). Usage: python3 build-runner.py <token-file> <theme-zip> <out>   (token never printed; only its sha256 goes in)
import sys, hashlib, os
D = os.path.dirname(os.path.abspath(__file__))
tok = open(sys.argv[1]).read().strip(); assert len(tok) >= 32 and tok.isalnum()
sh = lambda p: hashlib.sha256(open(p, 'rb').read()).hexdigest()
s = open(os.path.join(D, 'runner-src.php')).read()
for k, v in (('__TOKEN__', hashlib.sha256(tok.encode()).hexdigest()), ('__TSHA__', sh(sys.argv[2]))):
    assert k in s, k; s = s.replace(k, v)
open(sys.argv[3], 'w').write(s); print('built', sys.argv[3])
