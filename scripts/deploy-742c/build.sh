#!/bin/sh
set -e; cd "$(dirname "$0")"
[ -f token.txt ] || python3 -c "import secrets;open('token.txt','w').write(secrets.token_urlsafe(32))"
python3 - <<'PY'
import hashlib,time,json
s=open('src-main.php').read()
tok=open('token.txt').read().strip()
spec=json.dumps(json.load(open('spec742c.json')),ensure_ascii=False)
out=s.replace('__TOKEN__',hashlib.sha256(tok.encode()).hexdigest()).replace('__EXPIRES__',str(int(time.time())+24*3600)).replace('__FNS__',open('fns.txt').read()).replace('__BACKUP__',open('backup.txt').read()).replace('__SPEC__',spec)
assert '__TOKEN__' not in out and '__SPEC__' not in out
open('ec-data-742c.php','w').write(out)
PY
/workspace/tools-8092/php -l ec-data-742c.php
sha256sum ec-data-742c.php > SHA256SUMS.txt; ls -l ec-data-742c.php
