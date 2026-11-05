#!/bin/sh
# Builds ukfd-child-1.6.67.zip + ec-theme-1667.php from the repo (main tree); token never printed
# Theme only; zip also carries live mu-plugins/ukfd-stats.php 1.5.0 unchanged (for runner checks)
# Outputs land in /workspace/deploy-1667 (operational kit; zip/token not committed)
set -e; cd "$(dirname "$0")/.."
OUT=/workspace/deploy-1667
R=/workspace/wt-main2
git -C $R diff --quiet HEAD -- theme mu-plugins
[ -z "$(git -C $R diff main HEAD -- theme mu-plugins)" ]
grep -q '^Version: 1.6.67$' $R/theme/ukfd-child/style.css
python3 -c "import hashlib,sys; h=hashlib.sha256(open(sys.argv[1],'rb').read()).hexdigest(); assert h=='fb5d76e411689073eb68a2ed57b7250da6d76666fb597135a56ec3c04a9afdae', h" $R/mu-plugins/ukfd-stats.php
T=$R/theme/ukfd-child/assets; find $T -name '*.min.*' -exec touch {} +; sleep 1; touch $T/css/crit-text.css
mkdir -p $OUT
rm -f $OUT/ukfd-child-1.6.67.zip
(cd $R/theme && python3 -c "import shutil;shutil.make_archive('/workspace/deploy-1667/ukfd-child-1.6.67','zip','.','ukfd-child')")
python3 -c "import zipfile;z=zipfile.ZipFile('/workspace/deploy-1667/ukfd-child-1.6.67.zip','a');z.write('$R/mu-plugins/ukfd-stats.php','mu-plugins/ukfd-stats.php');z.close()"
[ -f $OUT/token.txt ] || python3 -c "import secrets;open('/workspace/deploy-1667/token.txt','w').write(secrets.token_urlsafe(32))"
cat src/head.php src/tail.php src/mid.php src/tail2.php > src/main.php
python3 - <<'PY'
import hashlib,time
s=open('src/main.php').read()
tok=open('/workspace/deploy-1667/token.txt').read().strip()
R='/workspace/wt-main2'
out=s.replace('__TOKEN__',hashlib.sha256(tok.encode()).hexdigest()).replace('__EXPIRES__',str(int(time.time())+24*3600)).replace('__OSMSHA__',hashlib.sha256(open(R+'/theme/ukfd-child/inc/data/trip-osm.json','rb').read()).hexdigest()).replace('__MUSHA__',hashlib.sha256(open(R+'/mu-plugins/ukfd-stats.php','rb').read()).hexdigest()).replace('__TSHA__',hashlib.sha256(open('/workspace/deploy-1667/ukfd-child-1.6.67.zip','rb').read()).hexdigest())
assert '__' not in out.replace('__FILE__','').replace('__DIR__','')
open('/workspace/deploy-1667/ec-theme-1667.php','w').write(out)
PY
/workspace/tools-8092/php -l /workspace/deploy-1667/ec-theme-1667.php
(cd /workspace/deploy-1667 && sha256sum ec-theme-1667.php ukfd-child-1.6.67.zip > SHA256SUMS.txt && ls -l ec-theme-1667.php ukfd-child-1.6.67.zip)
