#!/bin/sh
# Builds ukfd-child-1.6.62.zip + ec-theme-1662b.php from the repo (main 428b252 tree); token never printed
set -e; cd "$(dirname "$0")/.."
R=/workspace/repo-staging
git -C $R diff --quiet HEAD -- theme mu-plugins
[ -z "$(git -C $R diff main HEAD -- theme mu-plugins)" ]
T=$R/theme/ukfd-child/assets; find $T -name '*.min.*' -exec touch {} +; sleep 1; touch $T/css/crit-text.css
rm -f ukfd-child-1.6.62.zip; (cd $R/theme && python3 -c "import shutil;shutil.make_archive('/workspace/deploy-1662/ukfd-child-1.6.62','zip','.','ukfd-child')") && (cd $R && python3 -c "import zipfile;z=zipfile.ZipFile('/workspace/deploy-1662/ukfd-child-1.6.62.zip','a');z.write('mu-plugins/ukfd-stats.php','mu-plugins/ukfd-stats.php');z.close()")
[ -f token.txt ] || python3 -c "import secrets;open('token.txt','w').write(secrets.token_urlsafe(32))"
cat src/head.php src/tail.php src/mid.php src/tail2.php > src/main.php
python3 - <<'PY'
import hashlib,time
s=open('src/main.php').read()
tok=open('token.txt').read().strip()
R='/workspace/repo-staging'
out=s.replace('__TOKEN__',hashlib.sha256(tok.encode()).hexdigest()).replace('__EXPIRES__',str(int(time.time())+24*3600)).replace('__OSMSHA__',hashlib.sha256(open(R+'/theme/ukfd-child/inc/data/trip-osm.json','rb').read()).hexdigest()).replace('__MUSHA__',hashlib.sha256(open(R+'/mu-plugins/ukfd-stats.php','rb').read()).hexdigest()).replace('__TSHA__',hashlib.sha256(open('ukfd-child-1.6.62.zip','rb').read()).hexdigest())
assert '__' not in out.replace('__FILE__','').replace('__DIR__','')
open('ec-theme-1662b.php','w').write(out)
PY
/workspace/tools-8092/php -l ec-theme-1662b.php
sha256sum ec-theme-1662b.php ukfd-child-1.6.62.zip > SHA256SUMS.txt; ls -l ec-theme-1662b.php ukfd-child-1.6.62.zip
