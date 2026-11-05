#!/bin/sh
# Builds ukfd-child-1.6.69.zip + ec-theme-1669.php from the TEST copy theme (1.6.69); token never printed
set -e; cd "$(dirname "$0")/.."
THEME=/workspace/ec-local-1612/wp-content/themes
MU=/workspace/ec-local-1612/wp-content/mu-plugins/ukfd-stats.php
grep -q '^Version: 1.6.69$' "$THEME/ukfd-child/style.css"
python3 -c "import hashlib,sys; h=hashlib.sha256(open(sys.argv[1],'rb').read()).hexdigest(); assert h=='fb5d76e411689073eb68a2ed57b7250da6d76666fb597135a56ec3c04a9afdae', h" "$MU"
T=$THEME/ukfd-child/assets; find $T -name '*.min.*' -exec touch {} +; sleep 1; touch $T/css/crit-text.css
rm -f ukfd-child-1.6.69.zip
(cd "$THEME" && python3 -c "import shutil;shutil.make_archive('/workspace/deploy-1669/ukfd-child-1.6.69','zip','.','ukfd-child')")
python3 -c "import zipfile;z=zipfile.ZipFile('/workspace/deploy-1669/ukfd-child-1.6.69.zip','a');z.write('$MU','mu-plugins/ukfd-stats.php');z.close()"
[ -f token.txt ] || python3 -c "import secrets;open('token.txt','w').write(secrets.token_urlsafe(32))"
cat src/head.php src/tail.php src/mid.php src/tail2.php > src/main.php
python3 - <<'PY'
import hashlib,time
s=open('src/main.php').read()
tok=open('token.txt').read().strip()
THEME='/workspace/ec-local-1612/wp-content/themes'
MU='/workspace/ec-local-1612/wp-content/mu-plugins/ukfd-stats.php'
out=s.replace('__TOKEN__',hashlib.sha256(tok.encode()).hexdigest()).replace('__EXPIRES__',str(int(time.time())+24*3600)).replace('__OSMSHA__',hashlib.sha256(open(THEME+'/ukfd-child/inc/data/trip-osm.json','rb').read()).hexdigest()).replace('__MUSHA__',hashlib.sha256(open(MU,'rb').read()).hexdigest()).replace('__TSHA__',hashlib.sha256(open('ukfd-child-1.6.69.zip','rb').read()).hexdigest())
assert '__' not in out.replace('__FILE__','').replace('__DIR__','')
open('ec-theme-1669.php','w').write(out)
PY
/workspace/tools-8092/php -l ec-theme-1669.php
sha256sum ec-theme-1669.php ukfd-child-1.6.69.zip > SHA256SUMS.txt; ls -l ec-theme-1669.php ukfd-child-1.6.69.zip
