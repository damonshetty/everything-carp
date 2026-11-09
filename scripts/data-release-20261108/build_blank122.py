"""Compile the frozen 122-addition handoff into a disabled runner. No live calls."""
from pathlib import Path
import json, hashlib, base64, shutil
ROOT = Path(__file__).resolve().parent
OUT = ROOT / 'blank-additions-122-20261108'
UPLOADS = Path('/home/ubuntu/.cursor/projects/workspace/uploads')
SOURCE_SHA = '78b841c6a8efbdff139465b24f72927a85f869157463fc668baa4d5a1313bd09'
EVIDENCE_SHA = '52a8283758e096d6e55c927086009b56b2ba6c014d458fe2453f83b7e735a237'
PROTECTED = [742, 342, 1721, 1375, 1395, 1360]
PUBLISHED21 = {55, 62, 72, 253, 254, 255, 1346, 1347, 1348}
EXTRA_COLUMNS = ['fish_care_rules', 'max_stay', 'tackle_rules']

def sha(b):
    return hashlib.sha256(b).hexdigest()

def main():
    raw = (UPLOADS / 'release-payload_3bab.json').read_bytes()
    ev_raw = (UPLOADS / 'release-candidates-with-evidence_80bb.json').read_bytes()
    if sha(raw) != SOURCE_SHA or sha(ev_raw) != EVIDENCE_SHA:
        raise SystemExit('attached handoff hash mismatch')
    src = json.loads(raw)
    evidence = json.loads(ev_raw)
    updates = src['updates']
    if len(updates) != 122 or len(evidence) != 122:
        raise SystemExit('count')
    if src['protected_ids'] != [342, 742, 1360, 1375, 1395, 1721]:
        raise SystemExit('protected list')
    if set(src['published21_venue_exclusions']) != PUBLISHED21:
        raise SystemExit('published21 list')
    by = {}
    nulls = empties = 0
    for i, u in enumerate(updates):
        ev = evidence[i]
        if u['evidence_record_index'] != i or ev['venue_id'] != u['venue_id'] or ev['field'] != u['field'] or ev['new_value'] != u['new_value'] or ev['old_snapshot_value'] != u['old_snapshot']['value']:
            raise SystemExit('evidence row mismatch')
        vid = u['venue_id']
        if vid in PROTECTED or vid in PUBLISHED21 or u['identity_snapshot']['id'] != vid:
            raise SystemExit('excluded id')
        old = u['old_snapshot']['value']
        if old is None:
            nulls += 1
        elif old == '':
            empties += 1
        else:
            raise SystemExit('nonblank old')
        if not isinstance(u['new_value'], str) or u['new_value'] == '':
            raise SystemExit('empty new')
        title = u['identity_snapshot']['post_title']
        slug = u['identity_snapshot']['post_name']
        venue = by.setdefault(vid, {'id': vid, 'title': title, 'slug': slug, 'post_type': 'gd_place', 'post_status': 'publish', 'fields': {}})
        if venue['title'] != title or venue['slug'] != slug:
            raise SystemExit('identity drift')
        if u['field'] in venue['fields']:
            raise SystemExit('duplicate field')
        venue['fields'][u['field']] = {'old': old, 'new': u['new_value']}
    venues = [by[i] for i in sorted(by)]
    fields = sum(len(v['fields']) for v in venues)
    if len(venues) != 67 or fields != 122 or nulls != 7 or empties != 115:
        raise SystemExit('totals')
    allow = set(json.loads((ROOT / 'inputs' / 'reviewed-field-allowlist.json').read_text())) | set(EXTRA_COLUMNS)
    used = {f for v in venues for f in v['fields']}
    if not used <= allow or not set(EXTRA_COLUMNS) <= used:
        raise SystemExit('unexpected field')
    OUT.mkdir(exist_ok=True)
    shutil.copyfile(UPLOADS / 'release-payload_3bab.json', OUT / 'release-payload.json')
    if sha((OUT / 'release-payload.json').read_bytes()) != SOURCE_SHA:
        raise SystemExit('copied payload drifted')
    cand = {
        'purpose': '122 blank additions. Snapshot olds are not current CAS. theme_QA_released is false. The 32 nonblank changes are not in this file.',
        'source_payload_sha256': SOURCE_SHA,
        'venues': [{'expected_id': v['id'], 'title': v['title'], 'slug': v['slug'], 'fields': v['fields']} for v in venues],
        'theme_QA_released': False,
    }
    cand_path = OUT / 'candidate-blank122.json'
    cand_path.write_text(json.dumps(cand, indent=2, ensure_ascii=False) + '\n')
    payload = {
        'candidate_manifest_sha256': sha(cand_path.read_bytes()),
        'source_payload_sha256': SOURCE_SHA,
        'evidence_sha256': EVIDENCE_SHA,
        'excluded_ids': PROTECTED,
        'venues': venues,
        'review_status': 'BLANK_ADDITIONS_t2532u; THEME_QA_NOT_RELEASED; NOT_DEPLOYED',
        'theme_QA_released': False,
        'snapshot_not_live_CAS': True,
        'snapshot_old_values_GMT': '2026-11-08T13:38:13Z',
        'live_conflict_policy': 'Fresh capture compares these snapshot old values with live rows. A difference skips the venue. The snapshot is not current CAS.',
    }
    exe = OUT / 'execution-blank122.json'
    exe.write_text(json.dumps(payload, indent=2, ensure_ascii=False) + '\n')
    exe_sha = sha(exe.read_bytes())
    again = json.loads(exe.read_text())
    for v, back in zip(venues, again['venues']):
        if v['title'] != back['title'] or v['slug'] != back['slug'] or v['fields'] != back['fields']:
            raise SystemExit('round trip')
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
    compiled = compiled.replace('"website"]', '"website", "fish_care_rules", "max_stay", "tackle_rules"]', 1)
    compiled = compiled.replace('function capture(bool $lock=false): array {\n', 'function capture(bool $lock=false): array {\n    version_pins();\n', 1)
    compiled = compiled.replace(
        "|| (!is_scalar($x['old']) && $x['old']!==null) || (!is_scalar($x['new']) && $x['new']!==null)) { http_response_code(409); exit; }",
        "|| (!is_scalar($x['old']) && $x['old']!==null) || (!is_scalar($x['new']) && $x['new']!==null) || ($x['old']!==null && $x['old']!=='') || !is_string($x['new']) || $x['new']==='') { http_response_code(409); exit; }",
        1,
    )
    compiled = compiled.replace(
        "empty($r['peer_review_id'])||($r['theme_QA_released']??false)!==true",
        '!ec_t2532_gate($r)',
        1,
    )
    custody = compiled.replace(
        "||!ec_t2532_gate($r)||($r['PC_copy_hash_verified']??false)!==true||($r['full_database_backup_attested']??false)!==true)throw new RuntimeException('Peer review/theme/off-box gates not released.');\n        verified_backup($r);operator_pc_evidence($r);",
        "||!ec_t2532_gate($r)||($r['full_database_backup_attested']??false)!==true)throw new RuntimeException('Owner authorization or fresh backup attestation missing.');\n        ec_backup_custody($r);",
        1,
    )
    if custody == compiled:
        raise SystemExit('custody replace missed')
    compiled = custody
    compiled = compiled.replace(
        "if($step==='backup') { if($_SERVER['REQUEST_METHOD']!=='POST'||($_POST['backup']??'')!=='1')out(['status'=>'BACKUP_NOT_STARTED','action'=>'After code/security review only: authenticated POST backup=1; supported complete InnoDB backup or stop for sanctioned hosting export. No DB mutation, no PC verification asserted.']);out(full_backup_fixture_testable()); }",
        "if($step==='backup') throw new RuntimeException('This data helper does not create a backup. Use the t2532 backup helper once.');",
        1,
    )
    repl = {
        '__TOKEN_SHA__': 'TOKEN_NOT_PROVISIONED',
        '__EXPIRES__': '0',
        '__PAYLOAD_SHA__': exe_sha,
        '__PAYLOAD_B64__': base64.b64encode(exe.read_bytes()).decode(),
        '__VENUE_COUNT__': '67',
        '__FIELD_COUNT__': '122',
    }
    for k, v in repl.items():
        if k not in compiled:
            raise SystemExit('missing ' + k)
        compiled = compiled.replace(k, v)
    fn = (ROOT / 'owner-t2532.php').read_text().split('function ec_t2532_gate', 1)[1]
    compiled += '\nfunction ec_t2532_gate' + fn
    fn9 = (ROOT / 'owner-t2539.php').read_text().split('function ec_t2539_gate', 1)[1]
    compiled += '\nfunction ec_t2539_gate' + fn9
    (OUT / 'ec-blank122-DISABLED.php').write_text(compiled)
    (OUT / 'ec-blank122-ENABLED-DIFFONLY.php').write_text(compiled.replace('const RELEASE_ENABLED = false;', 'const RELEASE_ENABLED = true;', 1))
    backup = (ROOT / 'backup-only-entry.php').read_text()
    backup = backup.replace("const PRIVATE_JOB_DIRNAME = '';", "const PRIVATE_JOB_DIRNAME = 'full-backup-only-20261108-t2532';", 1)
    cleanup = """$step = (string) ($_POST['step'] ?? $_GET['step'] ?? 'check');
if ($step === 'cleanup') {
    header('Content-Type: application/json; charset=utf-8');
    $op = function_exists('opcache_invalidate') ? opcache_invalidate(__FILE__, true) : null;
    $ok = unlink(__FILE__);
    clearstatcache(true, __FILE__);
    echo json_encode(array(
        'runner_deleted' => $ok,
        'file_absent' => !file_exists(__FILE__),
        'opcache_invalidation' => $op,
        'deleted_path_scope' => 'this helper file only',
        'private_backups_and_journals_retained' => true,
        'must_verify_http404_and_host_file_absence' => true,
    ), JSON_THROW_ON_ERROR);
    exit;
}
if (time() > EXPIRES) {"""
    old = """if (time() > EXPIRES) {"""
    if backup.count(old) != 1:
        raise SystemExit('backup expiry anchor')
    backup = backup.replace(old, cleanup, 1)
    # The original step assignment remains below and overwrites the cleanup read. Keep one assignment.
    second = "$step = (string) ($_POST['step'] ?? $_GET['step'] ?? 'check');\nif (array_diff(array_keys($_GET), array('step'))) {"
    backup = backup.replace(second, "if (array_diff(array_keys($_GET), array('step'))) {", 1)
    (OUT / 'ec-backup-only-t2532-DISABLED.php').write_text(backup)
    (OUT / 'ec-backup-only-t2532-ENABLED-DIFFONLY.php').write_text(backup.replace('const BACKUP_ENABLED = false;', 'const BACKUP_ENABLED = true;', 1))
    contract = {
        'status': 'DISABLED. NOT UPLOADED. NOT APPLIED. No token, expiry, or live path is provisioned.',
        'source_payload_sha256': SOURCE_SHA,
        'evidence_sha256': EVIDENCE_SHA,
        'execution_payload_sha256': exe_sha,
        'candidate_sha256': payload['candidate_manifest_sha256'],
        'counts': {'venues': 67, 'fields': 122, 'null_olds': 7, 'empty_olds': 115},
        'do_not_reuse': ['full-backup-only-20261108-t2527', 'the 15:52:03 21-field helpers'],
        'backup_job_dirname': 'full-backup-only-20261108-t2532',
        'theme': {'required_live': '1.6.69.2', 'mu': '2.2.1', 'not_approved': '1.6.76'},
        'parent_fills_privately': ['TOKEN_SHA', 'EXPIRES', 'EXPECTED_ABSPATH', 'EXPECTED_DOCROOT', 'EXPECTED_INSTALL_SHA256', 'EXPECTED_WWW_DOCROOT', 'EXPECTED_WWW_RUNNER', 'EXTERNAL_PRIVATE_BASE'],
        'backup_helper_unchanged_sha256': '48dfd551cba9d9053a3533a551a3246c5ca2e11c29f2f1ae2eb2a216837a4349',
        'upload_files': ['ec-blank122-DISABLED.php'],
        'not_for_upload': ['ec-blank122-ENABLED-DIFFONLY.php', 'ec-backup-only-t2532-DISABLED.php', 'ec-backup-only-t2532-ENABLED-DIFFONLY.php'],
        'order': [
            'Use the already uploaded unchanged t2532 backup helper once. Native-download that archive to the box.',
            'If the owner PC is online, prove the PC copy with the normal PC evidence. If it is offline, record the box download with PC_copy_hash_verified false and the deferred obligation.',
            'Configure the disabled data helper. Capture. The capture, not the 13:38 snapshot, authorizes eligible rows.',
            'Apply only after the receipt matches that capture and the fresh backup.',
            'Cleanup deletes only the helper file that receives step=cleanup. Then confirm HTTP 404.',
        ],
        'release_json_keys': {
            'manifest_sha256': 'string, equal to the data helper PAYLOAD_SHA, which is the execution file hash, not the source payload hash',
            'approved_theme_version': 'string, exactly 1.6.69.2',
            'theme_QA_released': 'bool false',
            'peer_review_id': 'absent or empty; do not invent one',
            'PC_copy_hash_verified': 'bool. true only on the normal path after the actual PC hash matches. false on the t2539u deferred path. Do not invent true.',
            'full_database_backup_attested': 'bool true only after the fresh backup exists and its archive was checked',
            'full_backup_server_file': 'string absolute private .sql.gz path',
            'backup_created_GMT': 'string parseable GMT time of that fresh file',
            'full_backup_table_count': 'int equal to the backup trailer table count',
            'full_backup_row_count': 'int equal to the backup trailer row count. Required on the deferred path.',
            'pc_copy_deferred': 'bool. false or absent on the PC path. true on the deferred path.',
            'normal_pc_path': {
                'full_backup_PC_sha256': 'string sha256 of the archive, matching the PC tool output',
                'full_backup_PC_location': 'nonempty string, the actual PC destination',
                'pc_evidence_file': 'string matching pc-evidence-[A-Za-z0-9-]+.json',
                'pc_evidence_sha256': 'string sha256 of that evidence file',
            },
            'deferred_box_path': {
                'when': 'Owner PC is offline. t2539u only. PC_copy_hash_verified stays false.',
                'box_download_sha256': 'string sha256 of the server archive and of the native box download',
                'box_download_file': 'string matching box-download-[A-Za-z0-9-]+.json in the private store',
                'box_download_file_sha256': 'string sha256 of that receipt file',
                'owner_pc_offline': {
                    'reference': 'string t2539u',
                    'date': 'string 2026-11-09T00:06:00Z',
                    'scope': 'string pc-copy-deferred',
                },
                'absent': ['full_backup_PC_location', 'full_backup_PC_sha256', 'pc_evidence_file', 'pc_evidence_sha256', 'machine_id', 'native_tool_call_id'],
            },
            'capture_file': 'string matching capture-[A-Za-z0-9-]+.json from this helper',
            'capture_sha256': 'string sha256 of that capture file',
            'owner_blank_additions': {
                'reference': 'string t2532u',
                'date': 'string 2026-11-08T16:27:00Z',
                'payload_sha256': 'string equal to PAYLOAD_SHA',
                'source_payload_sha256': 'string 78b841c6a8efbdff139465b24f72927a85f869157463fc668baa4d5a1313bd09',
                'scope': 'string blank-additions-122',
            },
        },
        'pc_evidence_inner_keys': ['machine_id', 'native_tool_call_id', 'captured_GMT', 'backup_sha256', 'raw_output_file', 'raw_output_sha256'],
        'box_download_inner_keys': {
            'method': 'string native-download',
            'downloaded_GMT': 'string GMT time of the box download',
            'server_archive_path': 'string equal to full_backup_server_file',
            'sha256': 'string equal to box_download_sha256 and the archive hash',
            'bytes': 'int equal to the archive size',
            'gzip_crc32': 'string 8 hex chars equal to the gzip CRC of the uncompressed SQL',
            'tables': 'int equal to the completion trailer',
            'rows': 'int equal to the completion trailer',
            'box_path': 'nonempty string, the actual path of the native download on the box',
            'raw_output_file': 'string matching box-hash-[A-Za-z0-9-]+.txt',
            'raw_output_sha256': 'string sha256 of that hash output',
            'pc_copy': 'string deferred',
            'owner_reference': 'string t2539u',
            'obligation': 'string Copy this same archive to the owner machine later. PC hash is not verified.',
        },
    }
    (OUT / 'CONFIG-CONTRACT.json').write_text(json.dumps(contract, indent=2) + '\n')
    print(json.dumps({'venues': 67, 'fields': 122, 'nulls': nulls, 'empties': empties, 'execution': exe_sha}, indent=2))

if __name__ == '__main__':
    main()
