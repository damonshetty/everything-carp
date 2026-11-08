"""Frozen 26-proposal batch. Executable payload is blank-target fields on the reviewed allowlist only."""
from pathlib import Path
import json, hashlib, base64
ROOT = Path(__file__).resolve().parent
OUT = ROOT / 'simple-additions-20261108'
UPLOADS = Path('/home/ubuntu/.cursor/projects/workspace/uploads')
ALLOW = set(json.loads((ROOT / 'inputs' / 'reviewed-field-allowlist.json').read_text()))
PROTECTED = [742, 342, 1721, 1375, 1395, 1360]

def sha(b):
    return hashlib.sha256(b).hexdigest()

def main():
    first = json.loads((UPLOADS / 'candidate-proposals_8f97.json').read_text())
    second = json.loads((UPLOADS / 'incremental-proposals_0935.json').read_text())
    proposals = first['proposals'] + second['proposals']
    assert len(proposals) == 26
    titles = {}
    slugs = {}
    urls = {}
    for row in first['summary']['individual_public_checks']:
        titles[row['id']] = row['h1']
        urls[row['id']] = row['canonical']
        slugs[row['id']] = row['canonical'].rstrip('/').split('/')[-1]
    for row in second['dispositions']:
        titles[row['id']] = row['h1']
        urls[row['id']] = row['canonical']
        slugs[row['id']] = row['canonical'].rstrip('/').split('/')[-1]
    # 1346 public H1 uses U+2013. The 13:38 snapshot name, and the proposal venue string, use ASCII " - ".
    batch = json.loads((UPLOADS / 'first-batch10_041f.json').read_text())
    assert batch['snapshot_time_GMT'] == '2026-11-08T13:38:13+00:00'
    snap = {c['id']: c for c in batch['candidates']}
    row1346 = snap[1346]
    assert row1346['slug'] == slugs[1346] == 'lower-lliw-reservoir-south-wales-fishing-society'
    assert row1346['status'] == 'publish'
    assert row1346['name'] == 'Lower Lliw Reservoir - South Wales Fishing Society'
    assert titles[1346] == 'Lower Lliw Reservoir \u2013 South Wales Fishing Society'
    assert all(p['venue'] == row1346['name'] for p in proposals if p['venue_id'] == 1346)
    public_h1_1346 = titles[1346]
    titles[1346] = row1346['name']
    held = []
    by = {}
    for p in proposals:
        vid = p['venue_id']
        old = p['old_snapshot_value']
        blank = old is None or old == ''
        reason = None
        if not blank:
            reason = 'Snapshot old value is not blank. This is not a straightforward addition and is not rebased.'
        elif p['field'] not in ALLOW and p['field'] != 'fish_care_rules':
            reason = 'Field is outside the reviewed allowlist and is not the blank fish_care_rules addition.'
        if reason:
            held.append({'id': vid, 'venue': p['venue'], 'field': p['field'], 'old_snapshot_type': p['old_snapshot_type'], 'live_text_deleted': False, 'reason': reason})
            continue
        venue = by.setdefault(vid, {'id': vid, 'title': titles[vid], 'slug': slugs[vid], 'post_type': 'gd_place', 'post_status': 'publish', 'url': urls[vid], 'fields': {}})
        assert p['field'] not in venue['fields']
        venue['fields'][p['field']] = {'old': old, 'new': p['new_value']}
        assert isinstance(p['new_value'], str) and p['new_value'] != ''
    venues = [by[i] for i in sorted(by)]
    fields = sum(len(v['fields']) for v in venues)
    assert fields == 21 and len(venues) == 9 and len(held) == 5
    assert not any(v['id'] in PROTECTED for v in venues)
    nulls = sum(1 for v in venues for f in v['fields'].values() if f['old'] is None)
    empties = sum(1 for v in venues for f in v['fields'].values() if f['old'] == '')
    assert nulls == 14 and empties == 7
    v1346 = by[1346]
    assert v1346['title'] == row1346['name'] and v1346['slug'] == row1346['slug']
    assert set(v1346['fields']) == {'parking', 'location_notes'}
    assert v1346['fields']['parking']['old'] is None and v1346['fields']['location_notes']['old'] is None
    for vid, venue in by.items():
        if vid in snap and vid != 1346:
            assert venue['title'] == snap[vid]['name'] and venue['slug'] == snap[vid]['slug']
    payload = {
        'candidate_manifest_sha256': '',
        'excluded_ids': PROTECTED,
        'venues': venues,
        'review_status': 'SIMPLE_ADDITIONS_t2527u; THEME_QA_NOT_RELEASED; NOT_DEPLOYED',
        'theme_QA_released': False,
        'snapshot_old_values_GMT': '2026-11-08T13:38:00Z',
        'live_conflict_policy': 'Capture compares these snapshot old values to live rows. A difference skips the venue. Old values are not rebased.',
    }
    cand = {
        'purpose': 'Straightforward blank additions only. theme_QA_released is false. Five nonblank snapshot targets from the frozen 26 are held and not written.',
        'venues': [{'expected_id': v['id'], 'title': v['title'], 'fields': v['fields']} for v in venues],
        'held_not_written': held,
        'theme_QA_released': False,
    }
    OUT.mkdir(exist_ok=True)
    cand_path = OUT / 'candidate-simple-additions.json'
    cand_path.write_text(json.dumps(cand, indent=2, ensure_ascii=False) + '\n')
    payload['candidate_manifest_sha256'] = sha(cand_path.read_bytes())
    exe_path = OUT / 'execution-simple-additions.json'
    exe_path.write_text(json.dumps(payload, indent=2, ensure_ascii=False) + '\n')
    exe_sha = sha(exe_path.read_bytes())
    template = (ROOT / 'inputs' / 'reviewed-template.php').read_text()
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
    compiled = compiled.replace('"website"]', '"website", "fish_care_rules"]', 1)
    compiled = compiled.replace('function capture(bool $lock=false): array {\n', 'function capture(bool $lock=false): array {\n    version_pins();\n', 1)
    compiled = compiled.replace(
        "|| (!is_scalar($x['old']) && $x['old']!==null) || (!is_scalar($x['new']) && $x['new']!==null)) { http_response_code(409); exit; }",
        "|| (!is_scalar($x['old']) && $x['old']!==null) || (!is_scalar($x['new']) && $x['new']!==null) || ($x['old']!==null && $x['old']!=='') || !is_string($x['new']) || $x['new']==='') { http_response_code(409); exit; }",
        1,
    )
    compiled = compiled.replace(
        "empty($r['peer_review_id'])||($r['theme_QA_released']??false)!==true",
        '!ec_simple_additions_gate($r)',
        1,
    )
    repl = {
        '__TOKEN_SHA__': 'TOKEN_NOT_PROVISIONED',
        '__EXPIRES__': '0',
        '__PAYLOAD_SHA__': exe_sha,
        '__PAYLOAD_B64__': base64.b64encode(exe_path.read_bytes()).decode(),
        '__VENUE_COUNT__': str(len(venues)),
        '__FIELD_COUNT__': str(fields),
    }
    for k, v in repl.items():
        if k not in compiled:
            raise SystemExit('missing ' + k)
        compiled = compiled.replace(k, v)
    fn = (ROOT / 'owner-simple-additions.php').read_text().split('function ec_simple_additions_gate', 1)[1]
    compiled += '\nfunction ec_simple_additions_gate' + fn
    disabled = OUT / 'ec-simple-additions-DISABLED.php'
    disabled.write_text(compiled)
    enabled = OUT / 'ec-simple-additions-ENABLED-DIFFONLY.php'
    enabled.write_text(compiled.replace('const RELEASE_ENABLED = false;', 'const RELEASE_ENABLED = true;', 1))
    backup = (ROOT / 'backup-only-entry.php').read_text()
    backup = backup.replace("const PRIVATE_JOB_DIRNAME = '';", "const PRIVATE_JOB_DIRNAME = 'full-backup-only-20261108-t2527';", 1)
    (OUT / 'ec-backup-only-t2527-DISABLED.php').write_text(backup)
    (OUT / 'ec-backup-only-t2527-ENABLED-DIFFONLY.php').write_text(backup.replace('const BACKUP_ENABLED = false;', 'const BACKUP_ENABLED = true;', 1))
    manifest = {
        'status': 'DISABLED ARTIFACTS. NOT UPLOADED. NOT APPLIED. theme_QA_released false.',
        'owner_reference': 't2527u',
        'research_references': ['t2525u', 't2526u'],
        'frozen_proposal_count': 26,
        'frozen_venue_count': 13,
        'executable_venues': 9,
        'executable_fields': 21,
        'held_not_written': held,
        'candidate_sha256': payload['candidate_manifest_sha256'],
        'payload_sha256': exe_sha,
        'release_enabled_in_disabled_artifact': False,
        'token': 'TOKEN_NOT_PROVISIONED',
        'expires_unix': 0,
        'theme_QA_released': False,
        'backup_job_dirname': 'full-backup-only-20261108-t2527',
        'backup_already_created_do_not_rerun': {
            'created_GMT': '2026-11-08T15:36:39Z',
            'path': '/home/www/ec-private-recovery-20261107/full-backup-only-20261108-t2527/full-live-20261108-153639-94a600b3389d.sql.gz',
            'sha256': 'f242394844aa4cb92ceb93531575893354bd9f57e9c5c371e6e568a54d99c20f',
            'bytes': 2062931,
            'tables': 61,
            'rows': 24729,
        },
        'identity_1346': {
            'changed': 'expected post_title only',
            'previous_payload_title': public_h1_1346,
            'title': row1346['name'],
            'slug': row1346['slug'],
            'source': 'first-batch10 snapshot_time_GMT 2026-11-08T13:38:13+00:00 name, same id and slug; proposal venue string matches. Public H1 en dash is not the database title.',
            'field_olds_unchanged': True,
        },
        'backup_library_sha256': '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333',
        'simple_additions_receipt': {
            'reference': 't2527u',
            'date': '2026-11-08T15:28:00Z',
            'payload_sha256': exe_sha,
            'scope': 'simple-additions-only',
            'research_references': ['t2525u', 't2526u'],
            'theme_QA_released_must_remain': False,
        },
        'still_required': ['RELEASE_ENABLED set only in a privately configured copy', 'fresh token', 'short expiry', 'fresh full backup and PC hash', 'CAS on these snapshot old values', 'protected and noindex hashes', 'journal and verify'],
    }
    (OUT / 'MANIFEST.json').write_text(json.dumps(manifest, indent=2) + '\n')
    migration = {
        'change': '1346 expected post_title only. Identity guards stay exact. Field old and new values are unchanged.',
        'previous_payload_sha256': 'e87b91704dafc990bcd5171f529e05e352c982791a5b5c48245d127d45f5f537',
        'payload_sha256': exe_sha,
        'candidate_sha256': payload['candidate_manifest_sha256'],
        'title_before': public_h1_1346,
        'title_after': row1346['name'],
        'title_before_codepoints': [ord(ch) for ch in public_h1_1346],
        'title_after_codepoints': [ord(ch) for ch in row1346['name']],
        'id': 1346,
        'slug': row1346['slug'],
        'counts': {'venues': 9, 'fields': 21, 'null_olds': 14, 'empty_olds': 7, 'held': 5},
        'repo_artifact_constants': {
            'RELEASE_ENABLED': False,
            'TOKEN_SHA': 'TOKEN_NOT_PROVISIONED',
            'EXPIRES': 0,
            'PAYLOAD_SHA': exe_sha,
        },
        'private_reconfigure_from_existing_17:00_files': [
            'Copy TOKEN_SHA, EXPIRES, EXPECTED_ABSPATH, EXPECTED_DOCROOT, EXPECTED_INSTALL_SHA256, and EXTERNAL_PRIVATE_BASE from the existing private configured disabled helper. Do not put those values in the repository.',
            'Replace PAYLOAD_SHA and PAYLOAD_B64 with the values from the new disabled helper. The owner receipt payload_sha256 must equal the new PAYLOAD_SHA.',
            'Leave RELEASE_ENABLED false for capture. Do not rerun the 15:36:39 backup.',
        ],
    }
    (OUT / 'CONFIG-MIGRATION-1346.json').write_text(json.dumps(migration, indent=2) + '\n')
    print(json.dumps({'venues': len(venues), 'fields': fields, 'held': len(held), 'nulls': nulls, 'empties': empties, 'payload': exe_sha}, indent=2))

if __name__ == '__main__':
    main()
