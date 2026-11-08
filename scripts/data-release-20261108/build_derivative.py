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
    ev = evidence_index()
    bind_pointers(by_c, ev)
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
    phase0_entry()
    ev = evidence_index()
    evidence = {
        'original_relative_path_root': '/workspace/enrichment-159-2026-11-07',
        'package_relative_path_root': 'evidence',
        'mapping': 'evidence/sources/foo.txt is byte-for-byte sources/foo.txt from that original root',
        'evidence_zip_sha256': 'c043ee2c0b5547638dc36a4bb1375742cc0ac9a6278d8a80c86e66ef639c8c53',
        'files': [{'path': row['path'], 'sha256': row['sha256'], 'url': row['record'].get('final_url') or row['record'].get('url'), 'ledger': row['ledger']} for row in ev.values()],
        'replacement_1154': {
            'official_url': ev['sources/grove-rules-pdf.txt']['record']['url'],
            'saved_evidence': 'sources/grove-rules-pdf.txt',
            'saved_file_sha256': ev['sources/grove-rules-pdf.txt']['sha256'],
            'source_quote': 'Pegs 11, 12 & 13 are pole only. Poles must not be pushed back through the railway demarcation fence.',
            'written_clause': NEW_CLAUSE,
            'context_saved_evidence': 'sources/grove-water.txt',
            'context_sha256': ev['sources/grove-water.txt']['sha256'],
            'context_url': ev['sources/grove-water.txt']['record']['final_url'],
            'electrification_note': 'grove-water.txt line 15 mentions electrification and a Network Rail instruction. Only the causal word hazard was inferred. The written clause does not include that why.',
        },
        'hold_555': {
            'label': 'unconfirmed_not_fully_verified',
            'not_proven_unsupported': True,
            'crt_file': 'sources/crt-stretches-current.txt',
            'crt_sha256': ev['sources/crt-stretches-current.txt']['sha256'],
            'crt_url': ev['sources/crt-stretches-current.txt']['record']['url'],
            'note': 'CRT lines 95-97 name Bridge 200 Hayes. Holding the whole post_content write is conservative. It is not proof the wording is unsupported. Live text is not deleted.',
        },
        'clarify_1332': {
            'values_unchanged': True,
            'quote': 'Pre booked fishing only.',
            'saved_evidence': 'sources/next-1332.txt',
            'saved_file_sha256': ev['sources/next-1332.txt']['sha256'],
            'official_url': ev['sources/next-1332.txt']['record']['url'],
            'final_url': ev['sources/next-1332.txt']['record']['final_url'],
            'not_events_capture': True,
            'note': 'The saved file is a homepage capture. Do not assert https://www.gwerydlakes.co.uk/events/ supplied this quote. That events URL remains only as one item inside the source_urls value.',
        },
        'clarify_539': {
            'values_unchanged': True,
            'rules_pdf_url': ev['sources/lbac-rules-pdf.txt']['record']['url'],
            'rules_saved_evidence': 'sources/lbac-rules-pdf.txt',
            'rules_sha256': ev['sources/lbac-rules-pdf.txt']['sha256'],
            'rules_quotes': ['Anglers under 18 may not night fish at Tiddenfoot.', 'fish for a maximum of four nights in any seven-day period, then they must leave the water, with their tackle, for 72 hours'],
            'night_pass_url': 'https://lbac.co.uk/tiddenfoot-night-pass',
            'night_pass_saved_evidence': 'sources/tidden-night.txt',
            'night_pass_sha256': ev['sources/tidden-night.txt']['sha256'],
            'night_pass_quote': 'Current night pass price - £195',
            'night_pass_receipt': 'Not located. URL recovered from build_batch009.py mapping only. Uncertainty remains. No receipt was invented.',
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
        'coverage_correction': 'The final-coverage note that electrification is absent from the source is obsolete. grove-water.txt line 15 mentions electrification and a Network Rail instruction. Only the word hazard was inferred. The written rule is the PDF pole and fence sentence.',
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
            'message_identified_as': 'SQL console debug render, not the export handler.',
            'site_cause': 'Unknown. Not decided here.',
            'diagnosis': 'The message is the SQL console debug renderer, not the export handler. The reason it appeared on this site is unknown. The worker still stopped before Go, so there was no export.',
            'export_file_exists': False,
            'satisfies_verified_backup': False,
            'guarded_backup_only_prestep_still_required': True,
            'reason': 'There is no native file to hash. Even a later phpMyAdmin download would not satisfy verified_backup(), which requires a private server .sql.gz with the EC backup header and the EC_FULL_BACKUP_COMPLETE trailer, plus a PC hash of that same server file younger than two hours. Those checks were not changed.',
        },
        'logic_delta': 'version_pins() plus three expected constants. No CAS, allowlist, protected-ID, or backup-algorithm change.',
        'local_mariadb_fixture': local_fixture_record(),
        'backup_wrapper_fixture': backup_wrapper_record(),
        'native_preflight_not_runtime_proof': {
            'wp_load_sha256': 'bfdc84087782be7aa13f64deb6fe6762f4c80058d9fa3d27705859716dc5dd11',
            'wp_load_bytes': 3937,
            'wp_load_abspath_source': "Defines ABSPATH as __DIR__.'/' only when ABSPATH is not already defined. Runtime ABSPATH was not read.",
            'panel_public_path': '/home/www/public',
            'panel_slash_path': '/home/www/',
            'panel_private_base_listed': '/home/www/ec-private-recovery-20261107',
            'panel_private_base_mode_listed': '700',
            'panel_private_base_owner': 'unknown',
            'panel_link_marker': 'none shown; not symlink proof',
            'do_not_create_or_chmod_private_base': True,
            'dns_www_same_ip_as_apex': True,
            'dns_same_ip_is_document_root_proof': False,
            'http_redirect_is_document_root_proof': False,
            'www_usage_target_mapping': 'none separate',
            'www_physical_docroot': 'unknown',
            'alias_assessed': False,
            'subdomains_listed': 'none',
            'everythingcarpfishing.co.uk': 'not in use',
            'style_sha256': '06bc1fe175f43f1a59e72fb1db9237a502177d8912fdee8b2c38efd69bc61d29',
            'functions_sha256': '6b7f05456f59c35f4e6e7a79a68808c2cf9cde4f43bd3d416f7a0b8ab84114bd',
            'theme_version': '1.6.69.2',
            'mu_sha256': 'f66eed88d70574d2d77462c7f9b8365070f8f77cbee43ab5db7121e726d8d882',
            'witness_required': 'Authenticated read-only checks of the same uploaded file on everythingcarp.co.uk and www.everythingcarp.co.uk. Compare canonical ABSPATH and DOCUMENT_ROOT.',
        },
        'php_full_page_1_6_76_render': 'Not run. No GeoDirectory row export was available, so ukfd_render_venue() was not executed for desktop or mobile.',
    }
    (OUT / 'PLAN-MANIFEST.json').write_text(json.dumps(manifest, indent=2) + '\n')
    print(json.dumps({'candidate': cand_sha, 'payload': exe_sha, 'counts': counts}, indent=2))

def local_fixture_record():
    path = OUT / 'mariadb-511-results.json'
    data = json.loads(path.read_text())
    if data.get('fail') != 0:
        raise SystemExit('local MariaDB fixture has failures')
    names = [t['test'] for t in data.get('tests', []) if t.get('PASS')]
    if not any('final values' in name for name in names):
        raise SystemExit('511 final-value comparison is missing')
    return {
        'engine': 'system mariadbd invoked with --skip-networking',
        'not_the_handoff_mariadb_11_4_4_harness': True,
        'handoff_binary_path_absent': '/workspace/tools-8092',
        'database': 'disposable fixture_511, deleted after the run',
        'result_sha256': hashlib.sha256(path.read_bytes()).hexdigest(),
        'pass': data['pass'],
        'fail': data['fail'],
        'not_claimed': data.get('not_claimed', []),
        'not_host_verification': True,
        'not_release_approval': True,
    }

def backup_wrapper_record():
    path = OUT / 'backup-wrapper-results.json'
    data = json.loads(path.read_text())
    if data.get('fail') != 0:
        raise SystemExit('backup wrapper fixture has failures')
    return {
        'result_sha256': hashlib.sha256(path.read_bytes()).hexdigest(),
        'pass': data['pass'],
        'fail': data['fail'],
        'gaps': data.get('gaps', []),
        'not_claimed': data.get('not_claimed', []),
        'library_sha256': '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333',
        'not_live_execution': True,
        'not_release_approval': True,
    }

def evidence_index():
    manifest = json.loads((ROOT / 'evidence' / 'manifest.json').read_text())
    out = {}
    for row in manifest['files']:
        raw = (ROOT / 'evidence' / row['path']).read_bytes()
        digest = hashlib.sha256(raw).hexdigest()
        if digest != row['sha256']:
            raise SystemExit('evidence hash mismatch ' + row['path'])
        out[row['path']] = row
    return out

def bind_pointers(by_c, ev):
    home = ev['sources/next-1332.txt']
    for field in ('booking_type', 'last_checked', 'source_urls'):
        fld = by_c[1332]['fields'][field]
        assert fld['source_quote'] == 'Pre booked fishing only.'
        fld['source_url'] = home['record']['final_url']
        fld['saved_evidence'] = 'sources/next-1332.txt'
        fld['evidence_note'] = 'Homepage capture, not /events/. The events URL remains only inside the source_urls value.'
    fld = by_c[520]['fields']['booking_type']
    fld['saved_evidence'] = 'sources/520.txt'
    fld['source_quote'] = 'licence required'
    fld['source_url'] = ev['sources/520.txt']['record']['final_url']
    night = by_c[539]['fields']['night_fishing_notes']
    night['evidence_note'] = 'Night-pass URL is from the existing build mapping. No separate fetch receipt was located. Do not treat it as a fetched-page receipt.'
    rules = by_c[539]['fields']['key_rules']
    rules['saved_evidence'] = 'sources/lbac-rules-pdf.txt'
    rules['source_url'] = ev['sources/lbac-rules-pdf.txt']['record']['url']
    close = by_c[1506]['fields']['close_season']
    close['saved_evidence'] = 'sources/ea-southeast-byelaws.txt'
    close['source_url'] = ev['sources/ea-southeast-byelaws.txt']['record']['final_url']
    grove = by_c[1154]['fields']['key_rules']
    grove['saved_evidence'] = 'sources/grove-rules-pdf.txt'
    grove['context_evidence'] = {
        'saved_evidence': 'sources/grove-water.txt',
        'source_url': ev['sources/grove-water.txt']['record']['final_url'],
        'role': 'Mentions electrification and a Network Rail instruction. Not the written rule. Hazard was inferred.',
    }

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
    return (ROOT / 'backup-only-entry.php').read_text()

def phase0_entry():
    text = (ROOT / 'phase0-metadata-probe.php').read_text()
    (OUT / 'phase0-metadata-probe-DISABLED.php').write_text(text)
    return text

if __name__ == '__main__':
    main()
