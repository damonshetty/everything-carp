"""Check the 499-field derivative against the frozen 511 and 522 files."""
from pathlib import Path
import json, hashlib, subprocess, sys
ROOT = Path(__file__).resolve().parent
INP = ROOT / 'inputs'
OUT = ROOT / 'out'
HOLDS = {(203, 'parking'), (141, 'facilities_notes'), (203, 'facilities_notes'), (356, 'facilities_notes'), (376, 'facilities_notes'), (434, 'facilities_notes'), (449, 'facilities_notes'), (520, 'facilities_notes'), (911, 'facilities_notes'), (1403, 'facilities_notes'), (344, 'key_rules'), (1154, 'key_rules')}
PREVIOUS = {(553, 'post_content'), (554, 'post_content'), (555, 'post_content'), (556, 'post_content'), (1108, 'post_content'), (1109, 'post_content'), (1118, 'post_content'), (475, 'post_content'), (480, 'post_content'), (1105, 'location_notes'), (552, 'location_notes')}
PROTECTED = {742, 342, 1721, 1375, 1395, 1360}
HELD_DESC = {433, 476, 477, 478, 479, 512, 523}

def sha(p):
    return hashlib.sha256(p.read_bytes()).hexdigest()

def kind(old):
    if old is None:
        return 'NULL'
    if old == '':
        return 'EMPTY'
    return 'NONEMPTY'

def main():
    assert sha(INP / 'candidate-manifest.guard144.json') == '4687a47a62950e69d8d578ffeb8ad049b0a6752290fd6ba0fc5dc17ddcb4140a'
    assert sha(INP / 'execution-manifest.guard144.json') == 'f1c973d080c1f819cf97823b1eea86bfd4915edd59903a40527dc94a7972a86e'
    assert sha(OUT / 'candidate-manifest.derivative1154.json') == '66bbf1b2b8c062a3b0c7e539d54de115b5c66475a5d926798b0b6fe94c4f063b'
    assert sha(OUT / 'execution-manifest.derivative1154.json') == '4b62ba882031584405d3879897775eb267b86ac23d87bf96d0510a56c8795c5c'
    assert sha(OUT / 'provenance-sidecar.derivative1154.json') == 'c8a359ee63e810761b93957117217745290ffc0c8a7eec6644b13039fb0b7324'
    assert sha(OUT / 'ec-data-review-1154-DISABLED.php') == '0a42de9c15fd15b9c698c47552948cbec36b86906dd9d23c59cc403c6778d859'
    assert sha(INP / 'backup-only-lib.php') == '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333'
    old_c = {v['expected_id']: v for v in json.loads((OUT / 'candidate-manifest.derivative1154.json').read_text())['venues']}
    old_e = {v['id']: v for v in json.loads((OUT / 'execution-manifest.derivative1154.json').read_text())['venues']}
    new_c = json.loads((OUT / 'candidate-manifest.derivative499.json').read_text())
    new_e = json.loads((OUT / 'execution-manifest.derivative499.json').read_text())
    assert new_c['theme_QA_released'] is False and new_e['theme_QA_released'] is False
    assert sha(OUT / 'candidate-manifest.derivative499.json') == new_e['candidate_manifest_sha256']
    nc = {v['expected_id']: v for v in new_c['venues']}
    ne = {v['id']: v for v in new_e['venues']}
    assert set(nc) == set(old_c) == set(ne)
    counts = {'EMPTY': 0, 'NULL': 0, 'NONEMPTY': 0}
    seen = 0
    for vid, v in nc.items():
        assert vid not in PROTECTED
        if vid in HELD_DESC:
            assert 'post_content' not in v['fields']
        for name, fld in v['fields'].items():
            assert (vid, name) not in HOLDS and (vid, name) not in PREVIOUS
            src = old_c[vid]['fields'][name]
            assert fld['old'] == src['old'] and type(fld['old']) is type(src['old'])
            assert fld['new'] == src['new']
            assert ne[vid]['fields'][name]['old'] == fld['old']
            assert type(ne[vid]['fields'][name]['old']) is type(fld['old'])
            assert ne[vid]['fields'][name]['new'] == fld['new']
            counts[kind(fld['old'])] += 1
            seen += 1
        for name in HOLDS:
            if name[0] == vid:
                assert name[1] not in v['fields'] and name[1] not in ne[vid]['fields']
    assert seen == 499 and counts == {'NONEMPTY': 271, 'EMPTY': 133, 'NULL': 95}
    assert len(HOLDS) == 12
    runner = (OUT / 'ec-data-review-499-DISABLED.php').read_text()
    assert 'const RELEASE_ENABLED = false;' in runner
    assert 'TOKEN_NOT_PROVISIONED' in runner and '__FIELD_COUNT__' not in runner
    assert '__FIELD_COUNT__' not in runner and '499' in runner
    lint = subprocess.run(['php', '-l', str(OUT / 'ec-data-review-499-DISABLED.php')], capture_output=True, text=True)
    assert lint.returncode == 0, lint.stderr
    side = json.loads((OUT / 'provenance-sidecar.derivative499.json').read_text())
    assert side['theme_QA_released'] is False and side['fields'] == 499
    assert 'not a finding that the rule is false' in side['hold_1154']
    plan = json.loads((OUT / 'PLAN-499.json').read_text())
    assert plan['theme_QA_released'] is False
    assert plan['renderer_qa']['complete_wordpress_request'] is False
    assert plan['renderer_qa']['ukfd_render_venue_calls'] == 240
    assert plan['renderer_qa']['unproved_fullcontext_not_failed'] == 260
    waiver = subprocess.run(['php', str(ROOT / 'test_display_qa_waiver.php')], capture_output=True, text=True)
    assert waiver.returncode == 0, waiver.stderr
    assert sha(OUT / 'candidate-manifest.derivative499.json') == 'f52f3671c55e89898070907df3d334a06a36f292f42263f4ec98ac4527cd6e69'
    assert sha(OUT / 'execution-manifest.derivative499.json') == '8b2c5fd097b840790423a3bc08be3a8adee36a6bb1778ea128ecfd6626aecb21'
    print('ALL PASS')
    print('venues 80 fields 499 old', counts)
    print('candidate', side['derivative_candidate_sha256'])
    print('payload', side['derivative_payload_sha256'])

if __name__ == '__main__':
    try:
        main()
    except AssertionError as e:
        print('FAIL', e)
        sys.exit(1)
