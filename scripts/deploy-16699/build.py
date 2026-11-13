#!/usr/bin/env python3
"""Build the speed-pass 1.6.69.9 theme runner (disabled & enabled) for --target test|live.
Theme deploy plus guarded restore of 4 location rows (step locrestore). No content helper.
Usage:
  python3 build.py --target live --receipt receipts/live-backup-receipt.json --backup-remote /path/on/server/dbsXXXX.sql.gz
  python3 build.py --target live --preview
  python3 build.py --target test --preview
"""
import argparse, base64, hashlib, json, os, secrets, sys, time, zipfile
H = os.path.dirname(os.path.abspath(__file__)); ROOT = os.path.dirname(H)
sha = lambda b: hashlib.sha256(b).hexdigest()
def rd(p): return open(p, 'rb').read()
ap = argparse.ArgumentParser(); ap.add_argument('--target', required=True, choices=['test', 'live'])
ap.add_argument('--receipt'); ap.add_argument('--backup-remote'); ap.add_argument('--preview', action='store_true')
ap.add_argument('--hours', type=float, default=4.0); ap.add_argument('--max-age-s', type=int, default=7200)
a = ap.parse_args()
T = {
 'live': dict(HOST='everythingcarp.co.uk', HOME_HOST='everythingcarp.co.uk', ABSPATH='/home/www/public', DOCROOT='/home/www/public',
   WPLOAD_SHA='bfdc84087782be7aa13f64deb6fe6762f4c80058d9fa3d27705859716dc5dd11', PRIVATE_BASE='/home/www/ec-private-recovery-20261107',
   JOB_DIR='/home/www/ec-private-recovery-20261107/venue-16699'),
 'test': dict(HOST='127.0.0.1:8092', HOME_HOST='127.0.0.1', ABSPATH='/workspace/ec-local-1612', DOCROOT='/workspace/ec-local-1612',
   WPLOAD_SHA=sha(rd('/workspace/ec-local-1612/wp-load.php')), PRIVATE_BASE=H + '/test-private',
   JOB_DIR=H + '/test-private/venue-16699'),
}[a.target]
T['ZIP_FILE'] = T['JOB_DIR'] + '/ukfd-child-1.6.69.9.zip'
ZIP = ROOT + '/build/ukfd-child-1.6.69.9.zip'; T['ZIP_SHA'] = sha(rd(ZIP))
OLDZIP = '/workspace/ga-virtual-16698/build/ukfd-child-1.6.69.8.zip'
assert os.path.isfile(OLDZIP) and os.path.isfile(ZIP)
def manifest(zp, prefix='ukfd-child/'):
    m = {}
    with zipfile.ZipFile(zp) as z:
        for i in z.infolist():
            if i.filename.startswith(prefix) and not i.is_dir():
                m[i.filename[len(prefix):]] = sha(z.read(i))
    return json.dumps(m, sort_keys=True, separators=(',', ':')).encode()
mo, mn = manifest(OLDZIP), manifest(ZIP)
T.update(MANIFEST_OLD_SHA=sha(mo), MANIFEST_OLD_B64=base64.b64encode(mo).decode(), MANIFEST_NEW_SHA=sha(mn), MANIFEST_NEW_B64=base64.b64encode(mn).decode())
if a.receipt:
    r = json.load(open(a.receipt))
    assert r.get('commit_tail') or r.get('sha256')
    remote = a.backup_remote or r['file']
    T.update(BACKUP_FILE=remote, BACKUP_SHA=r['sha256'], BACKUP_BYTES=str(r['bytes']), BACKUP_TABLES=str(r['tables']), BACKUP_ROWS=str(r['rows']),
             BACKUP_NAMES_SHA=r['table_names_sha256'], BACKUP_EXPORT_GMT=r['generation_time_utc'])
else:
    assert a.preview, '--receipt required unless --preview'
    T.update(BACKUP_FILE='', BACKUP_SHA='', BACKUP_BYTES='0', BACKUP_TABLES='0', BACKUP_ROWS='0', BACKUP_NAMES_SHA='', BACKUP_EXPORT_GMT='')
T['BACKUP_MAX_AGE_S'] = str(a.max_age_s)
if a.target == 'live': assert a.max_age_s == 7200, 'live backup max age is fixed at 2h'
st = H + '/private-tokens'; os.makedirs(st, mode=0o700, exist_ok=True)
nf = f'{st}/{a.target}-names.json'
if not os.path.exists(nf):
    json.dump({'runner': f'ec-theme-16699-{secrets.token_hex(6)}.php',
               'runner_enabled': f'ec-theme-16699-{secrets.token_hex(6)}.php',
               'runner_token': secrets.token_urlsafe(32)}, open(nf, 'w'))
    os.chmod(nf, 0o600)
N = json.load(open(nf))
if 'runner_enabled' not in N:
    N['runner_enabled'] = f'ec-theme-16699-{secrets.token_hex(6)}.php'
    json.dump(N, open(nf, 'w')); os.chmod(nf, 0o600)
now = int(time.time()); exp = now + int(a.hours * 3600)
T.update(EXPIRES=str(exp), EXPIRES_GMT=time.strftime('%Y-%m-%dT%H:%M:%SZ', time.gmtime(exp)))
common = rd(H + '/src/common.inc.php').decode().replace('<?php\n', '', 1)
pma = rd(H + '/src/pma-verbatim.inc.php').decode().replace('<?php\n', '', 1)
outdir = f'{H}/configured/{a.target}{"-PREVIEW-no-backup-pins" if a.preview else ""}'
res = {'target': a.target, 'built_utc': time.strftime('%Y-%m-%dT%H:%M:%SZ', time.gmtime(now)), 'expires_utc': T['EXPIRES_GMT'],
       'zip_sha256': T['ZIP_SHA'], 'manifest_old_sha256': T['MANIFEST_OLD_SHA'], 'manifest_new_sha256': T['MANIFEST_NEW_SHA'],
       'backup_pins': {k: T[k] for k in ('BACKUP_FILE', 'BACKUP_SHA', 'BACKUP_BYTES', 'BACKUP_TABLES', 'BACKUP_ROWS', 'BACKUP_EXPORT_GMT', 'BACKUP_MAX_AGE_S')},
       'job_dir': T['JOB_DIR'], 'zip_remote': T['ZIP_FILE'], 'files': {}, 'note': 'theme 1.6.69.8 -> 1.6.69.9, then locrestore inserts location rows 3472/3517/3518/3519 if absent (12:14 values); no content helper'}
for en in ('disabled', 'enabled'):
    name = N['runner'] if en == 'disabled' else N['runner_enabled']
    s = rd(H + '/src/theme-runner.tpl.php').decode().replace('/*@@COMMON@@*/', common).replace('/*@@PMA@@*/', pma)
    V = dict(T, ENABLED='true' if en == 'enabled' else 'false', TOKEN_SHA=sha(N['runner_token'].encode()),
             BUILD_LABEL=f'{a.target} {en} {res["built_utc"]}')
    for k, v in V.items(): s = s.replace('{{' + k + '}}', str(v))
    assert '{{' not in s, [x for x in s.split('{{')[1:3]]
    d = f'{outdir}/runner-{en}'; os.makedirs(d, exist_ok=True)
    p = f'{d}/{name}'; open(p, 'w').write(s); os.chmod(p, 0o644)
    res['files'][f'runner-{en}'] = {'basename': name, 'path': p, 'bytes': len(s.encode()), 'sha256': sha(s.encode())}
json.dump(res, open(f'{outdir}/BUILD.json', 'w'), indent=1)
print('wrote', outdir)
print('zip_sha256', T['ZIP_SHA'])
print('runners', {k: v['basename'] for k,v in res['files'].items()})
