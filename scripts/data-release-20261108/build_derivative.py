"""Build the 1154 derivative from the immutable guard144 inputs. Does not edit those inputs."""
from pathlib import Path
import json, hashlib, copy, base64, datetime
ROOT = Path(__file__).resolve().parent
INP = ROOT / 'inputs'
OUT = ROOT / 'out'
OLD_CLAUSE = 'Pegs 11–13 are pole-only because of the railway electrification hazard; never push poles through the railway fence.'
NEW_CLAUSE = 'Pegs 11–13 are pole-only; poles must not be pushed back through the railway fence.'
OMIT = {
    553: 'post_content', 554: 'post_content', 555: 'post_content', 556: 'post_content',
    1108: 'post_content', 1109: 'post_content', 1118: 'post_content', 475: 'post_content', 480: 'post_content',
    1105: 'location_notes', 552: 'location_notes',
}
PROTECTED = {742, 342, 1721, 1375, 1395, 1360}
HELD = {433, 476, 477, 478, 479, 512, 523}
EXPIRES = int(datetime.datetime(2026, 11, 10, 18, tzinfo=datetime.timezone.utc).timestamp())
MU_SHA = 'f66eed88d70574d2d77462c7f9b8365070f8f77cbee43ab5db7121e726d8d882'
PRIVACY_SHA = '4dfcc9dbae18583243656c2039bb2fe7ddd7d9fafb213901136fe8ec354c949b'
STALE_BACKUP_SHA256 = [
    '246f8108cd693b5532a322f507b98b33f85a945bc7af526dfbfd6d17877cc3d6',
    '700f2c6ddd94b72ce37aee77cffaa381371004f8fddf67ee6eb69a95b328b1d0',
]

def sha_bytes(b):
    return hashlib.sha256(b).hexdigest()

def kind(old):
    if old is None:
        return 'NULL'
    if old == '':
        return 'EMPTY'
    return 'NONEMPTY'

def main():
    OUT.mkdir(exist_ok=True)
    cand = json.loads((INP / 'candidate-manifest.guard144.json').read_text())
    exe = json.loads((INP / 'execution-manifest.guard144.json').read_text())
    allow = json.loads((INP / 'reviewed-field-allowlist.json').read_text())
    assert len(allow) == 46
    new_c = copy.deepcopy(cand)
    new_e = copy.deepcopy(exe)
    by_c = {v['expected_id']: v for v in new_c['venues']}
    by_e = {v['id']: v for v in new_e['venues']}
    assert set(by_c) == set(by_e)
    clause_old = by_c[1154]['fields']['key_rules']['new']
    assert OLD_CLAUSE in clause_old and clause_old.count(OLD_CLAUSE) == 1
    assert by_c[1154]['fields']['key_rules']['old'] == ''
    assert by_e[1154]['fields']['key_rules']['old'] == ''
    replaced = clause_old.replace(OLD_CLAUSE, NEW_CLAUSE)
    assert 'electrification' not in replaced and 'hazard' not in replaced
    assert NEW_CLAUSE in replaced
    by_c[1154]['fields']['key_rules']['new'] = replaced
    by_e[1154]['fields']['key_rules']['new'] = replaced
    omitted = []
    for vid, field in sorted(OMIT.items()):
        assert field in by_c[vid]['fields'] and field in by_e[vid]['fields']
        assert by_c[vid]['fields'][field]['old'] == by_e[vid]['fields'][field]['old']
        label = 'unconfirmed_not_fully_verified' if vid == 555 else 'unsourced_legacy_place_wording_hold'
        omitted.append({
            'id': vid,
            'field': field,
            'title': by_c[vid]['title'],
            'label': label,
            'live_text_deleted': False,
            'location_rewritten': False,
            'old_guard_kind': kind(by_c[vid]['fields'][field]['old']),
            'source_url_already_on_candidate': by_c[vid]['fields'][field].get('source_url'),
            'saved_evidence_already_on_candidate': by_c[vid]['fields'][field].get('saved_evidence'),
        })
        del by_c[vid]['fields'][field]
        del by_e[vid]['fields'][field]
        assert by_c[vid]['fields']
    fields = [(v['expected_id'], n, f) for v in new_c['venues'] for n, f in v['fields'].items()]
    counts = {'EMPTY': 0, 'NULL': 0, 'NONEMPTY': 0}
    for vid, name, fld in fields:
        assert (vid, name) not in OMIT.items()
        assert fld['old'] == by_e[vid]['fields'][name]['old']
        assert type(fld['old']) is type(by_e[vid]['fields'][name]['old'])
        counts[kind(fld['old'])] += 1
    assert len(new_c['venues']) == 80 and len(fields) == 511
    assert counts == {'NONEMPTY': 271, 'EMPTY': 144, 'NULL': 96}
    assert not PROTECTED & set(by_c)
    assert all('post_content' not in by_c[i]['fields'] for i in HELD if i in by_c)
    new_c['purpose'] = (
        'DERIVATIVE of frozen guard144 candidate 4687a47a. NOT DEPLOY APPROVAL. '
        '80 venues, 511 fields. 1154 key_rules new text narrowed to the PDF pole/fence rule. '
        '11 place-wording field writes omitted, not deleted on the live site. '
        'Old guards of retained fields are unchanged. Source-only review does not approve runtime, backup, or release.'
    )
    new_c['review_status'] = 'DERIVATIVE_BYTES_FOR_INDEPENDENT_REVIEW; NOT APPROVED'
    new_c['derivative_of_candidate_sha256'] = '4687a47a62950e69d8d578ffeb8ad049b0a6752290fd6ba0fc5dc17ddcb4140a'
    new_c['omitted_unsourced_place_wording'] = omitted
    new_c['old_guard_counts'] = counts
    cand_path = OUT / 'candidate-manifest.derivative1154.json'
    cand_path.write_text(json.dumps(new_c, indent=2, ensure_ascii=False) + '\n')
    cand_sha = sha_bytes(cand_path.read_bytes())
    new_e['candidate_manifest_sha256'] = cand_sha
    new_e['derivative_of_payload_sha256'] = 'f1c973d080c1f819cf97823b1eea86bfd4915edd59903a40527dc94a7972a86e'
    new_e['review_status'] = new_c['review_status']
    new_e['omitted_unsourced_place_wording'] = [{'id': x['id'], 'field': x['field'], 'label': x['label']} for x in omitted]
    exe_path = OUT / 'execution-manifest.derivative1154.json'
    exe_path.write_text(json.dumps(new_e, indent=2, ensure_ascii=False) + '\n')
    exe_sha = sha_bytes(exe_path.read_bytes())
    template = (INP / 'reviewed-template.php').read_text()
    pin = (
        "const EXPECTED_THEME_VERSION = '1.6.69.2';\n"
        "const EXPECTED_MU_PLUGIN_SHA256 = '" + MU_SHA + "';\n"
        "const EXPECTED_PRIVACY_897_SHA256 = '" + PRIVACY_SHA + "';\n"
        "function version_pins(): void {\n"
        "    if (wp_get_theme()->get('Version') !== EXPECTED_THEME_VERSION) throw new RuntimeException('Theme version is not the reviewed 1.6.69.2.');\n"
        "    $mu = WP_CONTENT_DIR . '/mu-plugins/ukfd-iawp-privacy.php';\n"
        "    if (!is_file($mu) || !hash_equals(EXPECTED_MU_PLUGIN_SHA256, hash_file('sha256', $mu))) throw new RuntimeException('MU plugin is not the reviewed 2.2.1 file.');\n"
        "    global $wpdb; $body = $wpdb->get_var($wpdb->prepare(\"SELECT post_content FROM {$wpdb->posts} WHERE ID=%d\", 897));\n"
        "    if (!is_string($body) || !hash_equals(EXPECTED_PRIVACY_897_SHA256, hash('sha256', $body))) throw new RuntimeException('Privacy 897 content hash does not match the reviewed raw text.');\n"
        "}\n"
    )
    logic = template.replace('const RELEASE_ENABLED = false;\n', 'const RELEASE_ENABLED = false;\n' + pin, 1)
    logic = logic.replace('function capture(bool $lock=false): array {\n', 'function capture(bool $lock=false): array {\n    version_pins();\n', 1)
    (OUT / 'LOGIC-DELTA-version-pins.diff').write_text(
        'Only these additions sit on the reviewed template. CAS, allowlist, protected IDs, backup checks and apply refusal are otherwise the template text.\n'
        'EXPECTED_ABSPATH, EXPECTED_DOCROOT, EXPECTED_INSTALL_SHA256 and EXTERNAL_PRIVATE_BASE stay the template placeholders and fail closed.\n'
        'TOKEN_SHA is the literal TOKEN_NOT_PROVISIONED. No token was generated.\n'
    )
    payload = exe_path.read_bytes()
    compiled = logic
    repl = {
        '__TOKEN_SHA__': 'TOKEN_NOT_PROVISIONED',
        '__EXPIRES__': str(EXPIRES),
        '__PAYLOAD_SHA__': exe_sha,
        '__PAYLOAD_B64__': base64.b64encode(payload).decode(),
        '__VENUE_COUNT__': '80',
        '__FIELD_COUNT__': '511',
    }
    for k, v in repl.items():
        assert k in compiled
        compiled = compiled.replace(k, v)
    assert 'const RELEASE_ENABLED = false;' in compiled
    assert 'TOKEN_NOT_PROVISIONED' in compiled and '10019d90d2b220f72f2f45b6361bab26e259dc4050788fea8cca28c0b8eb04c7' not in compiled
    assert '1794117600' not in compiled
    runner = OUT / 'ec-data-review-1154-DISABLED.php'
    runner.write_text(compiled)
    backup = OUT / 'ec-backup-only-DISABLED.php'
    backup.write_text(backup_entry())
    evidence = {
        'evidence_path_root': 'sources/',
        'saved_file_bytes': 'not in this handoff or repository; SHA256 not computed and not invented',
        'replacement_1154': {
            'official_url_already_on_candidate': 'https://www.wantageandgroveac.co.uk/_files/ugd/28a837_5173767b11db4f29b1ee6f46d2d5e609.pdf',
            'saved_evidence': 'sources/grove-rules-pdf.txt',
            'saved_file_sha256': None,
            'source_quote_already_on_candidate': '        3     Pegs 11, 12 & 13 are pole only. Poles must not be pushed back through the railway',
            'written_clause': NEW_CLAUSE,
            'electrification_note': 'Parent review of grove-water.txt lines 14-15, which is not in this cloud, says that file mentions electrification and a Network Rail instruction. The word hazard was inferred. This package does not claim electrification is absent from every official source. The written clause does not include that why.',
        },
        'hold_555': {
            'label': 'unconfirmed_not_fully_verified',
            'not_proven_false': True,
            'note': 'Parent review says the Hayes location may already be supported by CRT text at review-venue-delta lines 95-97. That file is not in this cloud. The whole post_content write stays omitted. Live text is not deleted.',
        },
        'clarify_1332': {
            'values_unchanged': True,
            'frozen_source_url': 'https://www.gwerydlakes.co.uk/events/',
            'events_url_is_also_inside_source_urls_value': True,
            'old_saved_evidence': 'sources/gweryd-prices.txt',
            'sidecar_saved_evidence': 'sources/next-1332.txt',
            'quote_unchanged': 'Pre booked fishing only.',
            'saved_file_sha256': None,
            'note': 'The events URL is the frozen source_url. The sidecar only moves the saved-file pointer. This package does not decide whether the quote is the events page or a homepage title, and it adds no URL.',
        },
        'clarify_539': {
            'values_unchanged': True,
            'night_pass_url_already_on_candidate': 'https://lbac.co.uk/tiddenfoot-night-pass',
            'night_pass_saved_evidence': 'sources/tidden-night.txt',
            'night_pass_quote': 'Current night pass price - £195',
            'rules_pdf_url_already_on_key_rules': 'https://img1.wsimg.com/blobby/go/75e478da-004e-48dd-a02d-e05abbc73ff6/LBAC%20-%202025-26%20club%20rules-903ae18.pdf',
            'supplementary_saved_evidence': 'sources/lbac-rules-pdf.txt',
            'supplementary_quote': 'Anglers under 18 may not night fish at Tiddenfoot.',
            'saved_file_sha256': None,
            'note': 'The night-pass price stays on the night-pass page evidence. The age and nights rules are the sidecar supplementary pointer to the rules PDF already named. No URL was added.',
        },
    }
    (OUT / 'evidence-pointers.json').write_text(json.dumps(evidence, indent=2, ensure_ascii=False) + '\n')
    side = {
        'purpose': 'Derivative provenance. Binds the new candidate and payload. Does not approve runtime, backup, or release.',
        'replaces_sidecar_sha256': '80ffdc751123d02c4a03a1d6d53f65200217ae91bb175ccb20da294bbdf862e6',
        'old_sidecar_bound_candidate_sha256': '4687a47a62950e69d8d578ffeb8ad049b0a6752290fd6ba0fc5dc17ddcb4140a',
        'old_sidecar_bound_payload_sha256': 'f1c973d080c1f819cf97823b1eea86bfd4915edd59903a40527dc94a7972a86e',
        'old_sidecar_field_count': 522,
        'derivative_candidate_sha256': cand_sha,
        'derivative_payload_sha256': exe_sha,
        'venues': 80,
        'fields': 511,
        'old_guards': counts,
        'key_rules_1154_old': '',
        'coverage_correction': 'The final-coverage note that the electrification wording is simply not in the source is obsolete. grove-water.txt lines 14-15, on the parent box and not in this cloud, do mention electrification and a Network Rail instruction. Hazard was inferred. The written rule is still only the PDF pole and fence sentence.',
        'approval': {
            'runtime': False,
            'backup': False,
            'review': False,
            'reason': 'Source-only review does not fill these gates.',
        },
        'evidence': evidence,
    }
    (OUT / 'provenance-sidecar.derivative1154.json').write_text(json.dumps(side, indent=2, ensure_ascii=False) + '\n')
    annotate_coverage(OUT / 'final-coverage-annotated.csv')
    manifest = {
        'status': 'DERIVATIVE BYTES FOR INDEPENDENT REVIEW. NOT APPROVED. NOT DEPLOYED. NO BACKUP DONE.',
        'input_handoff_zip_sha256': '134c02da0e29583c11877593526c7bb0519cb7d3ade6e6b95bf6d7fa05bca89a',
        'frozen_candidate_sha256': '4687a47a62950e69d8d578ffeb8ad049b0a6752290fd6ba0fc5dc17ddcb4140a',
        'frozen_payload_sha256': 'f1c973d080c1f819cf97823b1eea86bfd4915edd59903a40527dc94a7972a86e',
        'reviewed_template_sha256': '9ff9fd4dea77cb5a5459980d80b9f06a1271dce3c7a3b792fc9765a62f2c4bd4',
        'backup_library_sha256': '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333',
        'derivative_candidate_sha256': cand_sha,
        'derivative_payload_sha256': exe_sha,
        'venues': 80,
        'fields': 511,
        'old_guards': counts,
        'key_rules_1154_old': '',
        'apply_enabled': False,
        'release_enabled': False,
        'token': 'TOKEN_NOT_PROVISIONED',
        'expires_unix': EXPIRES,
        'expires_utc': '2026-11-10T18:00:00Z',
        'expiry_is_not_execution_authority': True,
        'host_layout_pins': 'left as template placeholders; fail closed',
        'expected_theme_version': '1.6.69.2',
        'expected_mu_plugin_sha256': MU_SHA,
        'expected_privacy_897_sha256': PRIVACY_SHA,
        'stale_backup_sha256_do_not_reuse': STALE_BACKUP_SHA256,
        'stale_backup_prefix_do_not_reuse': 'dcd46701',
        'native_phpmyadmin_export': {
            'form_database_name_reported': 'dbs16213252',
            'form_label_reported': 'Everything Carp',
            'status_1228_utc': 'Worker stopped before Go. No export was attempted. No file and no backup exist from this step.',
            'form_message_reported': 'Some error occurred while getting SQL debug info.',
            'diagnosis': 'Read-only diagnosis is still open. This package does not decide whether that message is a JavaScript debug warning or an export failure.',
            'export_file_exists': False,
            'satisfies_verified_backup': False,
            'guarded_backup_only_prestep_still_required': True,
            'reason': 'There is no native file to hash. Even a later phpMyAdmin download would not satisfy verified_backup(), which requires a private server .sql.gz with the EC backup header and the EC_FULL_BACKUP_COMPLETE trailer, plus a PC hash of that same server file younger than two hours. Those checks were not changed.',
        },
        'logic_delta': 'version_pins() plus three expected constants. No CAS, allowlist, protected-ID, or backup-algorithm change.',
    }
    (OUT / 'PLAN-MANIFEST.json').write_text(json.dumps(manifest, indent=2) + '\n')
    print(json.dumps({'candidate': cand_sha, 'payload': exe_sha, 'counts': counts}, indent=2))

def annotate_coverage(path):
    rows = (INP / 'final-coverage-522.csv').read_text().splitlines()
    out = [rows[0] + ',derivative_note']
    omit = {(str(i), f) for i, f in OMIT.items()}
    for line in rows[1:]:
        parts = line.split(',', 4)
        vid, field = parts[0], parts[1]
        note = ''
        if vid == '1154' and field == 'key_rules':
            note = 'OBSOLETE to say electrification is absent from every official source. Parent review of grove-water.txt L14-15 mentions electrification and a Network Rail instruction; hazard was inferred. Written clause is the PDF pole/fence rule only.'
        elif (vid, field) in omit:
            if vid == '555':
                note = 'HOLD whole field. Unconfirmed, not fully verified, not proven false. Hayes may already be CRT-supported. Live text not deleted.'
            else:
                note = 'HOLD whole field pending official location confirmation. Live text not deleted and location not rewritten.'
        out.append(line + ',' + json.dumps(note))
    path.write_text('\n'.join(out) + '\n')

def backup_entry():
    return '''<?php
/**
 * Backup-only entry. APPLY and data release stay false.
 * Token and host paths are not provisioned. This file cannot run a backup until
 * the parent replaces TOKEN_NOT_PROVISIONED and the empty path pins in private,
 * after review. No backup has been taken by this build.
 * Do not reuse job full-backup-only-20261107, expiry 1794117600, or token digest
 * 10019d90d2b220f72f2f45b6361bab26e259dc4050788fea8cca28c0b8eb04c7.
 * Do not reuse backup sha256 246f8108cd693b5532a322f507b98b33f85a945bc7af526dfbfd6d17877cc3d6
 * or 700f2c6ddd94b72ce37aee77cffaa381371004f8fddf67ee6eb69a95b328b1d0
 * or any archive whose hash begins dcd46701.
 */
declare(strict_types=1);
const RELEASE_ENABLED = false;
const APPLY_ENABLED = false;
const TOKEN_SHA = 'TOKEN_NOT_PROVISIONED';
const EXPIRES = 1794333600;
const EXPECTED_LIB_SHA256 = '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333';
const EXPECTED_ABSPATH = '';
const EXPECTED_DOCROOT = '';
const EXTERNAL_PRIVATE_BASE = '';
const PRIVATE_JOB_DIRNAME = '';
header('Content-Type: application/json; charset=utf-8');
http_response_code(409);
echo json_encode(array(
    'status' => 'UNCONFIGURED',
    'release_enabled' => false,
    'apply_enabled' => false,
    'backup_started' => false,
    'data_flags_enabled' => false,
    'reason' => 'Token, expiry authority, and host paths are not provisioned. No phpMyAdmin export was started: the worker stopped before Go, so there is no export file. A later phpMyAdmin download would still not be the guarded server backup. Fill the pins in private after review. This response is not a backup.',
), JSON_UNESCAPED_SLASHES);
exit;
'''

if __name__ == '__main__':
    main()
