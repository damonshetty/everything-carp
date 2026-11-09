"""Compile the frozen 193 blank additions. No live calls. Does not enable apply."""
from pathlib import Path
import json, hashlib, base64, shutil, re, unicodedata
ROOT = Path(__file__).resolve().parent
OUT = ROOT / 'blank-additions-193-20261109'
UPLOADS = Path('/home/ubuntu/.cursor/projects/workspace/uploads')
SOURCE_NAME = 'pending-blank-null-additions_d5bf.json'
SOURCE_SHA = '60cdd591f99208cd458b1e4859b8f9a55d796d70a234c8b1128fadc0717f8c3f'
PROTECTED = [742, 342, 1721, 1375, 1395, 1360]
EXTRA = ['fish_care_rules', 'tackle_rules']
JOB = 'full-backup-only-20261109-blank193'

def sha(b):
    return hashlib.sha256(b).hexdigest()

def slugify(s):
    s = unicodedata.normalize('NFKD', s).encode('ascii', 'ignore').decode().lower()
    s = s.replace('&', ' ').replace("'", '').replace('’', '')
    return re.sub(r'[^a-z0-9]+', '-', s).strip('-')

def published_pairs():
    found = set()
    for name in ('blank-additions-122-20261108/execution-blank122.json', 'simple-additions-20261108/execution-simple-additions.json'):
        exe = json.loads((ROOT / name).read_text())
        for v in exe['venues']:
            for field in v['fields']:
                found.add((v['id'], field))
    return found

def main():
    raw = (UPLOADS / SOURCE_NAME).read_bytes()
    if sha(raw) != SOURCE_SHA:
        raise SystemExit('source hash mismatch')
    rows = json.loads(raw)
    if len(rows) != 193:
        raise SystemExit('count')
    index = json.loads((ROOT.parent.parent / 'scripts/nearby-towns/nearby-towns-1600.json').read_text())['venues']
    by_id = {}
    for slug, rec in index.items():
        by_id.setdefault(rec['id'], []).append(slug)
    published = published_pairs()
    if len(published) != 143:
        raise SystemExit('published count')
    by = {}
    nulls = empties = 0
    for row in rows:
        if row['classification'] != 'blank_null_addition' or row['publish_ready_blank'] is not True:
            raise SystemExit('not a blank addition')
        vid = row['venue_id']
        if vid in PROTECTED or (vid, row['field']) in published:
            raise SystemExit('excluded')
        old = row['old_value_snapshot_NOT_live_CAS']
        if old is None:
            nulls += 1
        elif old == '':
            empties += 1
        else:
            raise SystemExit('nonblank')
        if not isinstance(row['new_value'], str) or row['new_value'] == '':
            raise SystemExit('empty new')
        if any(ord(ch) > 127 for ch in row['title']):
            raise SystemExit('non-ascii title')
        slugs = by_id.get(vid)
        if slugs != [slugify(row['title'])]:
            raise SystemExit('slug mismatch ' + str(vid))
        venue = by.setdefault(vid, {'id': vid, 'title': row['title'], 'slug': slugs[0], 'post_type': 'gd_place', 'post_status': 'publish', 'fields': {}})
        if venue['title'] != row['title'] or row['field'] in venue['fields']:
            raise SystemExit('identity or duplicate')
        venue['fields'][row['field']] = {'old': old, 'new': row['new_value']}
    venues = [by[i] for i in sorted(by)]
    fields = sum(len(v['fields']) for v in venues)
    if len(venues) != 54 or fields != 193 or nulls != 8 or empties != 185:
        raise SystemExit('totals')
    allow = set(json.loads((ROOT / 'inputs' / 'reviewed-field-allowlist.json').read_text())) | set(EXTRA)
    used = {f for v in venues for f in v['fields']}
    if not used <= allow or not set(EXTRA) <= used:
        raise SystemExit('field')
    OUT.mkdir(exist_ok=True)
    shutil.copyfile(UPLOADS / SOURCE_NAME, OUT / 'pending-blank-null-additions.json')
    cand = {
        'purpose': '193 blank additions. Snapshot olds are not current CAS. theme_QA_released is false.',
        'source_payload_sha256': SOURCE_SHA,
        'venues': [{'expected_id': v['id'], 'title': v['title'], 'slug': v['slug'], 'fields': v['fields']} for v in venues],
        'theme_QA_released': False,
    }
    cand_path = OUT / 'candidate-blank193.json'
    cand_path.write_text(json.dumps(cand, indent=2, ensure_ascii=False) + '\n')
    payload = {
        'candidate_manifest_sha256': sha(cand_path.read_bytes()),
        'source_payload_sha256': SOURCE_SHA,
        'excluded_ids': PROTECTED,
        'venues': venues,
        'review_status': 'BLANK_ADDITIONS_t2532u; RECONFIRMED_t2537u; THEME_QA_NOT_RELEASED; NOT_DEPLOYED',
        'theme_QA_released': False,
        'snapshot_not_live_CAS': True,
        'snapshot_old_values_GMT': '2026-11-08T13:38:00Z',
        'identity_provenance': 'post_title is the attached proposal title. post_name is the same-id slug in scripts/nearby-towns/nearby-towns-1600.json. Capture compares both to the live row and skips a mismatch.',
        'live_conflict_policy': 'Fresh capture compares these snapshot old values with live rows. A difference skips the venue. The snapshot is not current CAS.',
    }
    exe = OUT / 'execution-blank193.json'
    exe.write_text(json.dumps(payload, indent=2, ensure_ascii=False) + '\n')
    exe_sha = sha(exe.read_bytes())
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
    compiled = compiled.replace('"website"]', '"website", "fish_care_rules", "tackle_rules"]', 1)
    compiled = compiled.replace('function capture(bool $lock=false): array {\n', 'function capture(bool $lock=false): array {\n    version_pins();\n', 1)
    compiled = compiled.replace(
        "|| (!is_scalar($x['old']) && $x['old']!==null) || (!is_scalar($x['new']) && $x['new']!==null)) { http_response_code(409); exit; }",
        "|| (!is_scalar($x['old']) && $x['old']!==null) || (!is_scalar($x['new']) && $x['new']!==null) || ($x['old']!==null && $x['old']!=='') || !is_string($x['new']) || $x['new']==='') { http_response_code(409); exit; }",
        1,
    )
    compiled = compiled.replace(
        "empty($r['peer_review_id'])||($r['theme_QA_released']??false)!==true",
        '!ec_blank193_gate($r)',
        1,
    )
    custody = compiled.replace(
        "||!ec_blank193_gate($r)||($r['PC_copy_hash_verified']??false)!==true||($r['full_database_backup_attested']??false)!==true)throw new RuntimeException('Peer review/theme/off-box gates not released.');\n        verified_backup($r);operator_pc_evidence($r);",
        "||!ec_blank193_gate($r)||($r['full_database_backup_attested']??false)!==true)throw new RuntimeException('Owner authorization or fresh backup attestation missing.');\n        ec_blank193_custody($r);",
        1,
    )
    if custody == compiled:
        raise SystemExit('custody replace missed')
    compiled = custody.replace(
        "if($step==='backup') { if($_SERVER['REQUEST_METHOD']!=='POST'||($_POST['backup']??'')!=='1')out(['status'=>'BACKUP_NOT_STARTED','action'=>'After code/security review only: authenticated POST backup=1; supported complete InnoDB backup or stop for sanctioned hosting export. No DB mutation, no PC verification asserted.']);out(full_backup_fixture_testable()); }",
        "if($step==='backup') throw new RuntimeException('This data helper does not create a backup. Upload the phpMyAdmin gzip to the private store.');",
        1,
    )
    repl = {
        '__TOKEN_SHA__': 'TOKEN_NOT_PROVISIONED',
        '__EXPIRES__': '0',
        '__PAYLOAD_SHA__': exe_sha,
        '__PAYLOAD_B64__': base64.b64encode(exe.read_bytes()).decode(),
        '__VENUE_COUNT__': '54',
        '__FIELD_COUNT__': '193',
    }
    for k, v in repl.items():
        if k not in compiled:
            raise SystemExit('missing ' + k)
        compiled = compiled.replace(k, v)
    compiled += '\nfunction ec_blank193_gate' + (ROOT / 'owner-blank193.php').read_text().split('function ec_blank193_gate', 1)[1]
    compiled += '\nfunction ec_t2539_gate' + (ROOT / 'owner-t2539.php').read_text().split('function ec_t2539_gate', 1)[1]
    compiled += "\n" + (ROOT / 'owner-phpmyadmin-193.php').read_text().split('<?php', 1)[1]
    (OUT / 'ec-blank193-DISABLED.php').write_text(compiled)
    (OUT / 'ec-blank193-ENABLED-DIFFONLY.php').write_text(compiled.replace('const RELEASE_ENABLED = false;', 'const RELEASE_ENABLED = true;', 1))
    backup = (ROOT / 'backup-only-entry.php').read_text().replace("const PRIVATE_JOB_DIRNAME = '';", "const PRIVATE_JOB_DIRNAME = '%s';" % JOB, 1)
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
    if backup.count('if (time() > EXPIRES) {') != 1:
        raise SystemExit('backup anchor')
    backup = backup.replace('if (time() > EXPIRES) {', cleanup, 1)
    backup = backup.replace("$step = (string) ($_POST['step'] ?? $_GET['step'] ?? 'check');\nif (array_diff(array_keys($_GET), array('step'))) {", "if (array_diff(array_keys($_GET), array('step'))) {", 1)
    (OUT / 'ec-backup-only-blank193-DISABLED.php').write_text(backup)
    (OUT / 'ec-backup-only-blank193-ENABLED-DIFFONLY.php').write_text(backup.replace('const BACKUP_ENABLED = false;', 'const BACKUP_ENABLED = true;', 1))
    contract = {
        'status': 'DISABLED. NOT UPLOADED. NOT APPLIED. Owner enables a private copy. This package does not.',
        'source_payload_sha256': SOURCE_SHA,
        'execution_payload_sha256': exe_sha,
        'candidate_sha256': payload['candidate_manifest_sha256'],
        'counts': {'venues': 54, 'fields': 193, 'null_olds': 8, 'empty_olds': 185, 'published_pairs_excluded': 143, 'overlap': 0},
        'excluded_not_in_payload': ['63 nonblank proposals and additive extensions', '418 and 493 night conflicts', '370 and 490 water-scope holds'],
        'do_not_reuse_jobs': ['full-backup-only-20261108-t2527', 'full-backup-only-20261108-t2532'],
        'backup_job_dirname': JOB,
        'theme': {'required_live': '1.6.69.2', 'mu': '2.2.1', 'not_approved': '1.6.76', 'theme_QA_released': False},
        'parent_fills_privately': ['TOKEN_SHA', 'EXPIRES', 'EXPECTED_ABSPATH', 'EXPECTED_DOCROOT', 'EXPECTED_INSTALL_SHA256', 'EXPECTED_WWW_DOCROOT', 'EXPECTED_WWW_RUNNER', 'EXTERNAL_PRIVATE_BASE'],
        'upload_files': ['ec-blank193-DISABLED.php'],
        'not_for_upload': ['ec-blank193-ENABLED-DIFFONLY.php', 'ec-backup-only-blank193-DISABLED.php', 'ec-backup-only-blank193-ENABLED-DIFFONLY.php'],
        'backup_helper': 'Not used for this export. Its bytes stay unchanged and it is not a public upload.',
        'release_json_keys': {
            'manifest_sha256': 'string equal to PAYLOAD_SHA',
            'approved_theme_version': 'string 1.6.69.2',
            'theme_QA_released': 'bool false',
            'peer_review_id': 'absent or empty',
            'PC_copy_hash_verified': 'bool true only after a real PC hash. false when the PC copy is deferred.',
            'full_database_backup_attested': 'bool true',
            'full_backup_server_file': 'string absolute private .sql.gz path',
            'backup_created_GMT': 'string',
            'full_backup_table_count': 'int',
            'full_backup_row_count': 'int, required on the deferred path',
            'pc_copy_deferred': 'bool true only on the deferred path',
            'capture_file': 'string matching capture-[A-Za-z0-9-]+.json',
            'capture_sha256': 'string',
            'owner_blank_additions': {
                'reference': 'string t2532u',
                'date': 'string 2026-11-08T16:27:00Z',
                'reconfirmed_reference': 'string t2537u. No minute was supplied, so no date is bound to it.',
                'payload_sha256': 'string equal to PAYLOAD_SHA',
                'source_payload_sha256': 'string ' + SOURCE_SHA,
                'scope': 'string blank-additions-193',
            },
            'normal_pc_path': ['full_backup_PC_sha256', 'full_backup_PC_location', 'pc_evidence_file', 'pc_evidence_sha256'],
            'deferred_box_path': {
                'owner_pc_offline': {'reference': 't2539u', 'date': '2026-11-09T00:06:00Z', 'scope': 'pc-copy-deferred'},
                'box_download_sha256': 'string',
                'box_download_file': 'string matching box-download-[A-Za-z0-9-]+.json',
                'box_download_file_sha256': 'string',
                'absent': ['full_backup_PC_location', 'full_backup_PC_sha256', 'pc_evidence_file', 'pc_evidence_sha256'],
            },
            'phpmyadmin_provider': {
                'backup_provenance': 'string phpmyadmin_provider',
                'full_backup_server_file': 'string, private .sql.gz outside the public helper directory',
                'backup_created_GMT': 'string equal to export_gmt, within two hours',
                'phpmyadmin_export': {
                    'provider': 'string IONOS',
                    'server_host': 'string db5021613923.hosting-data.io',
                    'database': 'string dbs16213252',
                    'export_gmt': 'string, actual export time',
                    'downloaded_gmt': 'string, actual browser download time, not before export_gmt',
                    'native_file_name': 'string, basename of the private archive',
                    'sha256': 'string sha256 of the unchanged gzip bytes',
                    'bytes': 'int gzip size',
                    'gzip_crc32': 'string 8e3689b7, CRC32 of the whole uncompressed SQL, not the last gzip member',
                    'table_count': 'int 61',
                    'row_count': 'int 30430, the parsed tuple count for this export',
                    'table_names_sha256': 'string fa5b8869df0b6d84078a6a66f40712547752342ca9b2bdc87e5862ab68e51122',
                },
                'verified_export': {
                    'sha256': '4a01318bd0c84f218c35d3dcee2095df194e58268e92374de99b0cf82efc6999',
                    'bytes': 2314055,
                    'sql_crc32': '8e3689b7',
                    'tables': 61,
                    'rows': 30430,
                    'table_names_sha256': 'fa5b8869df0b6d84078a6a66f40712547752342ca9b2bdc87e5862ab68e51122',
                    'header': 'phpMyAdmin SQL Dump, host db5021613923.hosting-data.io, generation 02:18 AM 9 Nov 2026',
                    'private_path': '/home/www/ec-private-recovery-20261107/full-backup-only-20261109-blank193/dbs16213252.sql.gz',
                    'path_note': 'Storage directory name only. backup_provenance is phpmyadmin_provider. The backup helper did not create this file.',
                },
                'copy': 'Either the normal PC evidence, or the t2539u deferred box receipt. The provenance string alone is not enough.',
                'not_required': ['EC backup header', 'EC_FULL_BACKUP_COMPLETE trailer', 'backup-helper receipt', 'native PC tool id on the deferred path'],
            },
        },
        'parser_assumptions': [
            'A phpMyAdmin gzip may contain many members. Each member CRC and isize is checked. gzip_crc32 is the CRC32 of the whole uncompressed SQL.',
            'The gzip bytes are not recompressed.',
            'VALUES is a keyword with an identifier boundary. option_values is not that keyword.',
            'Statements end at semicolons. A DELIMITER change is not accepted.',
            'CREATE TABLE and INSERT INTO names are backtick-quoted.',
            'One row is one top-level parenthesized VALUES tuple. A created table with no INSERT counts as zero rows.',
            'Generation 02:18 AM on 9 Nov 2026 is recorded as 2026-11-09T02:18:00Z. This assumes the phpMyAdmin clock is GMT.',
            'If a -- Database or -- Host comment is present, it must name dbs16213252 and db5021613923.hosting-data.io.',
            'The SQL must contain phpMyAdmin SQL Dump.',
            'The private archive filename is the native download filename.',
        ],
    }
    (OUT / 'CONFIG-CONTRACT.json').write_text(json.dumps(contract, indent=2) + '\n')
    print(json.dumps({'venues': 54, 'fields': 193, 'nulls': nulls, 'empties': empties, 'execution': exe_sha}, indent=2))

if __name__ == '__main__':
    main()
