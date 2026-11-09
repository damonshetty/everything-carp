"""Derive 80 venues / 499 fields from the frozen 511-field files. Does not edit those files."""
from pathlib import Path
import json, hashlib, copy, base64
ROOT = Path(__file__).resolve().parent
INP = ROOT / 'inputs'
OUT = ROOT / 'out'
HOLDS = [
    (203, 'parking', 'Renderer marks nonempty parking other than exact no as a positive filter. Live value is not deleted.'),
    (141, 'facilities_notes', 'Whole-clause facilities dedup can drop confirmed safety or access text. Live value is not deleted.'),
    (203, 'facilities_notes', 'Whole-clause facilities dedup can drop confirmed safety or access text. Live value is not deleted.'),
    (356, 'facilities_notes', 'Whole-clause facilities dedup can drop confirmed safety or access text. Live value is not deleted.'),
    (376, 'facilities_notes', 'Whole-clause facilities dedup can drop confirmed safety or access text. Live value is not deleted.'),
    (434, 'facilities_notes', 'Whole-clause facilities dedup can drop confirmed safety or access text. Live value is not deleted.'),
    (449, 'facilities_notes', 'Whole-clause facilities dedup can drop confirmed safety or access text. Live value is not deleted.'),
    (520, 'facilities_notes', 'Whole-clause facilities dedup can drop confirmed safety or access text. Live value is not deleted.'),
    (911, 'facilities_notes', 'Whole-clause facilities dedup can drop confirmed safety or access text. Live value is not deleted.'),
    (1403, 'facilities_notes', 'Whole-clause facilities dedup can drop confirmed safety or access text. Live value is not deleted.'),
    (344, 'key_rules', 'Dog-word dedup also removes other prohibitions in the same bullet. Live value is not deleted.'),
    (1154, 'key_rules', 'The sourced pole and fence rule was not found false. The current 1.6.69.2 renderer drops the whole mixed pet and braid bullet, so this field write is held for software compatibility.'),
]
FROZEN = {
    INP / 'candidate-manifest.guard144.json': '4687a47a62950e69d8d578ffeb8ad049b0a6752290fd6ba0fc5dc17ddcb4140a',
    INP / 'execution-manifest.guard144.json': 'f1c973d080c1f819cf97823b1eea86bfd4915edd59903a40527dc94a7972a86e',
    OUT / 'candidate-manifest.derivative1154.json': '66bbf1b2b8c062a3b0c7e539d54de115b5c66475a5d926798b0b6fe94c4f063b',
    OUT / 'execution-manifest.derivative1154.json': '4b62ba882031584405d3879897775eb267b86ac23d87bf96d0510a56c8795c5c',
    OUT / 'provenance-sidecar.derivative1154.json': 'c8a359ee63e810761b93957117217745290ffc0c8a7eec6644b13039fb0b7324',
    OUT / 'ec-data-review-1154-DISABLED.php': '0a42de9c15fd15b9c698c47552948cbec36b86906dd9d23c59cc403c6778d859',
    INP / 'backup-only-lib.php': '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333',
}

def sha(p):
    return hashlib.sha256(p.read_bytes()).hexdigest()

def kind(old):
    if old is None:
        return 'NULL'
    if old == '':
        return 'EMPTY'
    return 'NONEMPTY'

def main():
    for path, digest in FROZEN.items():
        got = sha(path)
        if got != digest:
            raise SystemExit('frozen hash changed ' + str(path))
    cand = json.loads((OUT / 'candidate-manifest.derivative1154.json').read_text())
    exe = json.loads((OUT / 'execution-manifest.derivative1154.json').read_text())
    new_c = copy.deepcopy(cand)
    new_e = copy.deepcopy(exe)
    by_c = {v['expected_id']: v for v in new_c['venues']}
    by_e = {v['id']: v for v in new_e['venues']}
    held = []
    for vid, field, reason in HOLDS:
        src = by_c[vid]['fields'][field]
        assert by_e[vid]['fields'][field]['old'] == src['old']
        assert type(by_e[vid]['fields'][field]['old']) is type(src['old'])
        assert by_e[vid]['fields'][field]['new'] == src['new']
        held.append({'id': vid, 'field': field, 'old_kind': kind(src['old']), 'live_text_deleted': False, 'reason': reason})
        del by_c[vid]['fields'][field]
        del by_e[vid]['fields'][field]
        assert by_c[vid]['fields'] and by_e[vid]['fields']
    counts = {'EMPTY': 0, 'NULL': 0, 'NONEMPTY': 0}
    seen = 0
    for v in new_c['venues']:
        ev = by_e[v['expected_id']]
        assert set(v['fields']) == set(ev['fields'])
        for name, fld in v['fields'].items():
            seen += 1
            assert fld['old'] == ev['fields'][name]['old']
            assert type(fld['old']) is type(ev['fields'][name]['old'])
            assert fld['new'] == ev['fields'][name]['new']
            counts[kind(fld['old'])] += 1
    assert len(new_c['venues']) == 80 and seen == 499
    assert counts == {'NONEMPTY': 271, 'EMPTY': 133, 'NULL': 95}
    new_c['purpose'] = (
        'DERIVATIVE of frozen 511 candidate 66bbf1b2. NOT DEPLOY APPROVAL. '
        '80 venues, 499 fields. Twelve renderer-incompatible whole-field writes omitted. '
        'Live text is not deleted. Retained old and new values are unchanged. '
        'theme_QA_released is false.'
    )
    new_c['review_status'] = 'DERIVATIVE_499_FOR_INDEPENDENT_REVIEW; NOT APPROVED; THEME_QA_NOT_RELEASED'
    new_c['derivative_of_511_candidate_sha256'] = FROZEN[OUT / 'candidate-manifest.derivative1154.json']
    new_c['renderer_compatibility_holds'] = held
    new_c['old_guard_counts'] = counts
    new_c['theme_QA_released'] = False
    cand_path = OUT / 'candidate-manifest.derivative499.json'
    cand_path.write_text(json.dumps(new_c, indent=2, ensure_ascii=False) + '\n')
    cand_sha = sha(cand_path)
    new_e['candidate_manifest_sha256'] = cand_sha
    new_e['derivative_of_511_payload_sha256'] = FROZEN[OUT / 'execution-manifest.derivative1154.json']
    new_e['review_status'] = new_c['review_status']
    new_e['renderer_compatibility_holds'] = [{'id': x['id'], 'field': x['field']} for x in held]
    new_e['theme_QA_released'] = False
    exe_path = OUT / 'execution-manifest.derivative499.json'
    exe_path.write_text(json.dumps(new_e, indent=2, ensure_ascii=False) + '\n')
    exe_sha = sha(exe_path)
    template = (INP / 'reviewed-template.php').read_text()
    pin = (
        "const EXPECTED_THEME_VERSION = '1.6.69.2';\n"
        "const EXPECTED_MU_PLUGIN_SHA256 = 'f66eed88d70574d2d77462c7f9b8365070f8f77cbee43ab5db7121e726d8d882';\n"
        "const EXPECTED_PRIVACY_897_SHA256 = '4dfcc9dbae18583243656c2039bb2fe7ddd7d9fafb213901136fe8ec354c949b';\n"
        "function version_pins(): void {\n"
        "    if (wp_get_theme()->get('Version') !== EXPECTED_THEME_VERSION) throw new RuntimeException('Theme version is not the reviewed 1.6.69.2.');\n"
        "    $mu = WP_CONTENT_DIR . '/mu-plugins/ukfd-iawp-privacy.php';\n"
        "    if (!is_file($mu) || !hash_equals(EXPECTED_MU_PLUGIN_SHA256, hash_file('sha256', $mu))) throw new RuntimeException('MU plugin is not the reviewed 2.2.1 file.');\n"
        "    global $wpdb; $body = $wpdb->get_var($wpdb->prepare(\"SELECT post_content FROM {$wpdb->posts} WHERE ID=%d\", 897));\n"
        "    if (!is_string($body) || !hash_equals(EXPECTED_PRIVACY_897_SHA256, hash('sha256', $body))) throw new RuntimeException('Privacy 897 content hash does not match the reviewed raw text.');\n"
        "}\n"
    )
    compiled = template.replace('const RELEASE_ENABLED = false;\n', 'const RELEASE_ENABLED = false;\n' + pin, 1)
    compiled = compiled.replace('function capture(bool $lock=false): array {\n', 'function capture(bool $lock=false): array {\n    version_pins();\n', 1)
    payload = exe_path.read_bytes()
    repl = {
        '__TOKEN_SHA__': 'TOKEN_NOT_PROVISIONED',
        '__EXPIRES__': '0',
        '__PAYLOAD_SHA__': exe_sha,
        '__PAYLOAD_B64__': base64.b64encode(payload).decode(),
        '__VENUE_COUNT__': '80',
        '__FIELD_COUNT__': '499',
    }
    for k, v in repl.items():
        if k not in compiled:
            raise SystemExit('template placeholder missing ' + k)
        compiled = compiled.replace(k, v)
    if 'const RELEASE_ENABLED = false;' not in compiled or 'TOKEN_NOT_PROVISIONED' not in compiled:
        raise SystemExit('runner is not disabled')
    compiled = compiled.replace(
        "($r['theme_QA_released']??false)!==true",
        '!ec_display_qa_gate($r)',
        1,
    )
    body = (ROOT / 'owner-display-qa-waiver.php').read_text().split('function ec_display_qa_gate', 1)[1]
    compiled += '\nfunction ec_display_qa_gate' + body
    if compiled.count('function ec_display_qa_gate') != 1:
        raise SystemExit('display QA waiver was not inserted once')
    runner = OUT / 'ec-data-review-499-DISABLED.php'
    runner.write_text(compiled)
    side = {
        'purpose': 'Derivative provenance for 499 fields. Does not approve runtime, backup, review, or theme QA.',
        'derivative_of_511_candidate_sha256': FROZEN[OUT / 'candidate-manifest.derivative1154.json'],
        'derivative_of_511_payload_sha256': FROZEN[OUT / 'execution-manifest.derivative1154.json'],
        'derivative_of_511_sidecar_sha256': FROZEN[OUT / 'provenance-sidecar.derivative1154.json'],
        'frozen_522_candidate_sha256': FROZEN[INP / 'candidate-manifest.guard144.json'],
        'frozen_522_payload_sha256': FROZEN[INP / 'execution-manifest.guard144.json'],
        'derivative_candidate_sha256': cand_sha,
        'derivative_payload_sha256': exe_sha,
        'venues': 80,
        'fields': 499,
        'old_guards': counts,
        'renderer_compatibility_holds': held,
        'hold_1154': 'Sourced pole and fence rule remains in the frozen 511 file. It is omitted here because venue.php drops the whole mixed pet and braid bullet. That is a software hold, not a finding that the rule is false. Live text is not deleted.',
        'theme_QA_released': False,
        'approval': {'runtime': False, 'backup': False, 'review': False, 'theme_QA_released': False, 'reason': 'Renderer QA for the complete 1.6.69.2 page was not run.'},
    }
    (OUT / 'provenance-sidecar.derivative499.json').write_text(json.dumps(side, indent=2, ensure_ascii=False) + '\n')
    plan = {
        'status': '499-FIELD DERIVATIVE FOR REVIEW. NOT APPROVED. NOT DEPLOYED. THEME_QA_RELEASED FALSE.',
        'venues': 80,
        'fields': 499,
        'old_guards': counts,
        'candidate_sha256': cand_sha,
        'payload_sha256': exe_sha,
        'runner': 'ec-data-review-499-DISABLED.php',
        'runner_sha256': sha(runner),
        'release_enabled': False,
        'token': 'TOKEN_NOT_PROVISIONED',
        'expires_unix': 0,
        'theme_QA_released': False,
        'parent_reported_backup': {
            'tables': 61,
            'rows': 23233,
            'clock_note': '13:38',
            'sha256_prefix_reported': '150a1b3b',
            'full_sha256_not_supplied': True,
            'verified_by_this_agent': False,
            'apply_authority': False,
        },
        'renderer_qa': {
            'theme_QA_released': False,
            'complete_wordpress_request': False,
            'note': 'See out/render-16692-results.json. Re-running this builder does not repeat the PHP render.',
        },
    }
    (OUT / 'PLAN-499.json').write_text(json.dumps(plan, indent=2) + '\n')
    for path, digest in FROZEN.items():
        if sha(path) != digest:
            raise SystemExit('write changed a frozen file ' + str(path))
    print(json.dumps({'candidate': cand_sha, 'payload': exe_sha, 'runner': sha(runner), 'counts': counts}, indent=2))

if __name__ == '__main__':
    main()
