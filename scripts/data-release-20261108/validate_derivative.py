"""Independent checks of the built derivative. No database and no network."""
from pathlib import Path
import json, hashlib, subprocess, sys
ROOT = Path(__file__).resolve().parent
INP = ROOT / 'inputs'
OUT = ROOT / 'out'
CLAUSE = 'Pegs 11–13 are pole-only; poles must not be pushed back through the railway fence.'
OMIT = {(553, 'post_content'), (554, 'post_content'), (555, 'post_content'), (556, 'post_content'),
        (1108, 'post_content'), (1109, 'post_content'), (1118, 'post_content'), (475, 'post_content'),
        (480, 'post_content'), (1105, 'location_notes'), (552, 'location_notes')}
PROTECTED = {742, 342, 1721, 1375, 1395, 1360}
HELD = {433, 476, 477, 478, 479, 512, 523}

def sha(p):
    return hashlib.sha256(p.read_bytes()).hexdigest()

def kind(old):
    if old is None:
        return 'NULL'
    if old == '':
        return 'EMPTY'
    return 'NONEMPTY'

def main():
    frozen_c = json.loads((INP / 'candidate-manifest.guard144.json').read_text())
    frozen_e = json.loads((INP / 'execution-manifest.guard144.json').read_text())
    new_c = json.loads((OUT / 'candidate-manifest.derivative1154.json').read_text())
    new_e = json.loads((OUT / 'execution-manifest.derivative1154.json').read_text())
    assert sha(INP / 'candidate-manifest.guard144.json') == '4687a47a62950e69d8d578ffeb8ad049b0a6752290fd6ba0fc5dc17ddcb4140a'
    assert sha(INP / 'execution-manifest.guard144.json') == 'f1c973d080c1f819cf97823b1eea86bfd4915edd59903a40527dc94a7972a86e'
    assert sha(OUT / 'candidate-manifest.derivative1154.json') == new_e['candidate_manifest_sha256']
    fc = {v['expected_id']: v for v in frozen_c['venues']}
    fe = {v['id']: v for v in frozen_e['venues']}
    nc = {v['expected_id']: v for v in new_c['venues']}
    ne = {v['id']: v for v in new_e['venues']}
    assert set(nc) == set(fc) == set(ne) == set(fe)
    assert len(nc) == 80
    counts = {'EMPTY': 0, 'NULL': 0, 'NONEMPTY': 0}
    seen = 0
    for vid, v in nc.items():
        assert v['title'] == fc[vid]['title']
        assert set(v['fields']) == set(fc[vid]['fields']) - ({OMIT_field(vid)} if vid in dict(OMIT) else set())
        for name, fld in v['fields'].items():
            seen += 1
            old = fc[vid]['fields'][name]
            assert fld['old'] == old['old'] and type(fld['old']) is type(old['old'])
            assert ne[vid]['fields'][name]['old'] == fld['old']
            if not (vid == 1154 and name == 'key_rules'):
                assert fld['new'] == old['new']
                assert ne[vid]['fields'][name]['new'] == old['new']
            counts[kind(fld['old'])] += 1
        assert (vid, 'post_content') not in ((i, 'post_content') for i in HELD if 'post_content' in v['fields'])
    assert seen == 511
    assert counts == {'NONEMPTY': 271, 'EMPTY': 144, 'NULL': 96}
    rule = nc[1154]['fields']['key_rules']
    assert rule['old'] == ''
    assert CLAUSE in rule['new'] and 'electrification' not in rule['new'] and 'hazard' not in rule['new']
    assert ne[1154]['fields']['key_rules']['new'] == rule['new']
    for vid, field in OMIT:
        assert field not in nc[vid]['fields'] and field not in ne[vid]['fields']
    assert not PROTECTED & set(nc)
    allow = json.loads((INP / 'reviewed-field-allowlist.json').read_text())
    assert len(allow) == 46
    runner = (OUT / 'ec-data-review-1154-DISABLED.php').read_text()
    assert 'const RELEASE_ENABLED = false;' in runner
    assert 'TOKEN_NOT_PROVISIONED' in runner
    assert '__PAYLOAD_B64__' not in runner
    assert '1794117600' not in runner
    assert '10019d90d2b220f72f2f45b6361bab26e259dc4050788fea8cca28c0b8eb04c7' not in runner
    assert "const EXPECTED_THEME_VERSION = '1.6.69.2';" in runner
    assert '4dfcc9dbae18583243656c2039bb2fe7ddd7d9fafb213901136fe8ec354c949b' in runner
    backup = (OUT / 'ec-backup-only-DISABLED.php').read_text()
    assert 'const APPLY_ENABLED = false;' in backup and 'backup_started' in backup
    assert sha(INP / 'backup-only-lib.php') == '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333'
    for php in (OUT / 'ec-data-review-1154-DISABLED.php', OUT / 'ec-backup-only-DISABLED.php'):
        r = subprocess.run(['php', '-l', str(php)], capture_output=True, text=True)
        assert r.returncode == 0, r.stderr
    side = json.loads((OUT / 'provenance-sidecar.derivative1154.json').read_text())
    assert side['replaces_sidecar_sha256'].startswith('80ffdc')
    assert side['derivative_candidate_sha256'] == sha(OUT / 'candidate-manifest.derivative1154.json')
    assert side['derivative_payload_sha256'] == sha(OUT / 'execution-manifest.derivative1154.json')
    assert side['approval'] == {'runtime': False, 'backup': False, 'review': False, 'reason': 'Source-only review does not fill these gates.'}
    assert side['evidence']['replacement_1154']['saved_file_sha256'] == 'b5d2eb9d87b744ff66b895ce0dd05500b96fccaf54a37515abbfb76e5279e79f'
    assert side['evidence']['clarify_1332']['not_events_capture'] is True
    assert side['evidence']['clarify_539']['night_pass_receipt'].startswith('Not located')
    plan = json.loads((OUT / 'PLAN-MANIFEST.json').read_text())
    native = plan['native_phpmyadmin_export']
    assert native['export_file_exists'] is False
    assert native['satisfies_verified_backup'] is False
    assert native['guarded_backup_only_prestep_still_required'] is True
    assert 'stopped before Go' in native['status_1228_utc']
    assert native['message_identified_as'].startswith('SQL console debug render')
    fixture = json.loads((OUT / 'mariadb-511-results.json').read_text())
    assert fixture['pass'] == 11 and fixture['fail'] == 0
    assert plan['local_mariadb_fixture']['pass'] == 11
    assert plan['local_mariadb_fixture']['not_release_approval'] is True
    print('ALL PASS')
    print('venues', 80, 'fields', 511, 'old', counts)
    print('candidate', side['derivative_candidate_sha256'])
    print('payload', side['derivative_payload_sha256'])

def OMIT_field(vid):
    return dict(OMIT).get(vid)

if __name__ == '__main__':
    try:
        main()
    except AssertionError as e:
        print('FAIL', e)
        sys.exit(1)
