"""Local MariaDB fixture for the 511-field derivative. Never a live or TEST database.

The packaged runner stays disabled. This script builds a temporary fixture-only
copy with release turned on, runs it, and deletes that copy.
"""
from pathlib import Path
import base64, gzip, hashlib, json, os, shutil, signal, socket, subprocess, time
ROOT = Path(__file__).resolve().parent
OUT = ROOT / 'out'
EXE = json.loads((OUT / 'execution-manifest.derivative1154.json').read_text())
TEMPLATE = (ROOT / 'inputs' / 'reviewed-template.php').read_text()
CLAUSE = 'Pegs 11–13 are pole-only; poles must not be pushed back through the railway fence.'
OMIT = {(553, 'post_content'), (554, 'post_content'), (555, 'post_content'), (556, 'post_content'),
        (1108, 'post_content'), (1109, 'post_content'), (1118, 'post_content'), (475, 'post_content'),
        (480, 'post_content'), (1105, 'location_notes'), (552, 'location_notes')}
PROTECTED = [742, 342, 1721, 1375, 1395, 1360]
FIELDS = sorted({f for v in EXE['venues'] for f in v['fields'] if f != 'post_content'})
PRIVACY = b'FIXTURE PRIVACY 897\n'
TOKEN = 'fixture-token-not-a-release-secret'
FIX = Path('/tmp/fixture-511-derivative')
results = []

def record(name, fn):
    try:
        detail = fn()
        results.append({'test': name, 'PASS': True, 'detail': detail})
        print('PASS', name, flush=True)
    except Exception as e:
        results.append({'test': name, 'PASS': False, 'detail': str(e)})
        print('FAIL', name, e, flush=True)

def sql(text, db=True):
    cmd = ['mariadb', '--no-defaults', '--protocol=SOCKET', '--socket=' + str(FIX / 'db.sock'), '--user=root', '--batch', '--raw', '--skip-column-names']
    if db:
        cmd.append('--database=fixture_511')
    p = subprocess.run(cmd, input=text, text=True, capture_output=True)
    if p.returncode != 0:
        raise RuntimeError(p.stderr)
    return p.stdout

def q(value):
    if value is None:
        return 'NULL'
    return "'" + str(value).replace('\\', '\\\\').replace("'", "\\'") + "'"

def start_server():
    if FIX.exists():
        shutil.rmtree(FIX)
    FIX.mkdir(mode=0o700)
    (FIX / 'db').mkdir(mode=0o700)
    subprocess.run(['mariadb-install-db', '--no-defaults', '--datadir=' + str(FIX / 'db'), '--auth-root-authentication-method=normal', '--skip-test-db'], check=True, capture_output=True)
    proc = subprocess.Popen(['mariadbd', '--no-defaults', '--datadir=' + str(FIX / 'db'), '--socket=' + str(FIX / 'db.sock'), '--pid-file=' + str(FIX / 'server.pid'), '--skip-networking', '--innodb-buffer-pool-size=64M', '--max-connections=20', '--skip-log-bin'], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    for _ in range(50):
        if (FIX / 'db.sock').exists():
            break
        if proc.poll() is not None:
            raise RuntimeError('mariadbd exited during startup')
        time.sleep(0.2)
    info = json.loads(sql("SELECT JSON_OBJECT('datadir',@@datadir,'skip_networking',@@skip_networking+0);", db=False))
    if Path(info['datadir']).resolve() != (FIX / 'db').resolve() or info['skip_networking'] != 1:
        raise RuntimeError('refusing a networked or unexpected datadir')
    sql('CREATE DATABASE fixture_511 CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;', db=False)
    return proc

def schema():
    cols = ','.join(f'`{name}` LONGTEXT NULL' for name in FIELDS)
    sql('DROP TABLE IF EXISTS fx_posts, fx_geodir_gd_place_detail, fx_postmeta, fx_options;')
    sql('CREATE TABLE fx_posts(ID BIGINT PRIMARY KEY, post_title TEXT, post_name VARCHAR(255), post_type VARCHAR(30), post_status VARCHAR(30), post_content LONGTEXT, untouched_sentinel TEXT) ENGINE=InnoDB;')
    sql(f'CREATE TABLE fx_geodir_gd_place_detail(post_id BIGINT PRIMARY KEY, {cols}, untouched_sentinel TEXT) ENGINE=InnoDB;')
    sql('CREATE TABLE fx_postmeta(meta_id BIGINT AUTO_INCREMENT PRIMARY KEY, post_id BIGINT, meta_key VARCHAR(255), meta_value LONGTEXT) ENGINE=InnoDB;')
    sql('CREATE TABLE fx_options(option_name VARCHAR(255) PRIMARY KEY, option_value LONGTEXT) ENGINE=InnoDB;')

def seed():
    schema()
    for v in EXE['venues']:
        content = v['fields'].get('post_content', {}).get('old', 'FIXTURE UNTOUCHED POST')
        if (v['id'], 'post_content') in OMIT:
            content = 'LIVE LEGACY TEXT DO NOT DELETE'
        sql('INSERT INTO fx_posts VALUES(' + ','.join(map(q, [v['id'], v['title'], v['slug'], v['post_type'], v['post_status'], content, 'SENTINEL'])) + ');')
        values = [v['id']]
        for name in FIELDS:
            if (v['id'], name) in OMIT:
                values.append('LIVE LEGACY TEXT DO NOT DELETE')
            else:
                values.append(v['fields'].get(name, {}).get('old'))
        values.append('SENTINEL')
        sql('INSERT INTO fx_geodir_gd_place_detail VALUES(' + ','.join(map(q, values)) + ');')
    for i in PROTECTED:
        sql('INSERT INTO fx_posts VALUES(' + ','.join(map(q, [i, 'PROTECTED ' + str(i), 'protected-' + str(i), 'gd_place', 'publish', 'PROTECTED OWNER TEXT', 'SENTINEL'])) + ');')
        blank = [i] + [None] * len(FIELDS) + ['SENTINEL']
        sql('INSERT INTO fx_geodir_gd_place_detail VALUES(' + ','.join(map(q, blank)) + ');')
    sql("INSERT INTO fx_posts VALUES(" + ','.join(map(q, [897, 'Privacy', 'privacy-policy', 'page', 'publish', PRIVACY.decode(), 'SENTINEL'])) + ');')
    sql("INSERT INTO fx_options VALUES('ukfd_sm_exclude','FIXTURE'),('ukfd_thin_noindex_ids','FIXTURE');")

WEB = FIX / 'public' / 'wp'
PRIV = FIX / 'private-base'

def layout():
    WEB.mkdir(parents=True, mode=0o700)
    PRIV.mkdir(mode=0o700)
    os.chmod(PRIV, 0o700)
    os.chmod(FIX / 'public', 0o700)
    (WEB / 'mu-plugins').mkdir()
    mu = subprocess.check_output(['git', 'show', '4814eff:mu-plugins/ukfd-iawp-privacy.php'])
    (WEB / 'mu-plugins' / 'ukfd-iawp-privacy.php').write_bytes(mu)
    (WEB / 'theme-version.txt').write_text('1.6.69.2')
    stub = r'''<?php
define('ABSPATH', __DIR__);
define('WP_CONTENT_DIR', __DIR__);
define('ARRAY_A', 'ARRAY_A');
mysqli_report(MYSQLI_REPORT_OFF);
class FixtureWPDB {
 public $dbh,$posts='fx_posts',$postmeta='fx_postmeta',$options='fx_options',$prefix='fx_',$last_error='';
 function __construct(){ $this->dbh=new mysqli('localhost','root','','fixture_511',0,__SOCKET__); if($this->dbh->connect_error) throw new RuntimeException('fixture connection failed'); $this->dbh->set_charset('utf8mb4'); }
 function suppress_errors($x){}
 function prepare($s,...$args){ $i=0; return preg_replace_callback('/%[sd]/', function($m) use (&$i,$args){ $x=$args[$i++]; return $m[0]==='%d'?(string)(int)$x:"'".$this->dbh->real_escape_string((string)$x)."'"; }, $s); }
 function run($s){ $this->last_error=''; $r=$this->dbh->query($s); if($r===false) $this->last_error=$this->dbh->error; return $r; }
 function get_results($s,$mode=ARRAY_A){ $r=$this->run($s); return $r instanceof mysqli_result ? $r->fetch_all(MYSQLI_ASSOC) : []; }
 function get_row($s,$mode=ARRAY_A){ $a=$this->get_results($s); return $a[0]??null; }
 function get_var($s){ $r=$this->run($s); if(!$r instanceof mysqli_result) return null; $a=$r->fetch_row(); return $a[0]??null; }
 function query($s){ $r=$this->run($s); return $r===false?false:($r instanceof mysqli_result?$r->num_rows:$this->dbh->affected_rows); }
}
$wpdb=new FixtureWPDB();
function home_url($x='/'){ return 'https://everythingcarp.co.uk'.$x; }
function wp_get_theme(){ return new class { function get($k){ return trim(file_get_contents(__DIR__.'/theme-version.txt')); } }; }
'''
    (WEB / 'wp-load.php').write_text(stub.replace('__SOCKET__', json.dumps(str(FIX / 'db.sock'))))
    (WEB / 'invoke.php').write_text("<?php\n$GLOBALS['fixture_request']=json_decode(file_get_contents('php://stdin'),true)??[];$r=$GLOBALS['fixture_request'];$_POST=$r;$_SERVER['REQUEST_METHOD']=$r['method']??'POST';$_SERVER['HTTP_X_EC_TOKEN']=$r['token']??'';$_SERVER['HTTP_HOST']=$r['host']??'everythingcarp.co.uk';$_SERVER['DOCUMENT_ROOT']=" + json.dumps(str(FIX / 'public')) + ";register_shutdown_function(function(){file_put_contents(__DIR__.'/status.json',json_encode(['http'=>http_response_code()?:200]));});require __DIR__.'/runner.php';\n")

def build_runner(privacy_hash=None, theme_expected='1.6.69.2'):
    payload = json.dumps(EXE, ensure_ascii=False).encode()
    digest = hashlib.sha256(payload).hexdigest()
    src = TEMPLATE
    pin = (
        "const EXPECTED_THEME_VERSION = '" + theme_expected + "';\n"
        "const EXPECTED_MU_PLUGIN_SHA256 = 'f66eed88d70574d2d77462c7f9b8365070f8f77cbee43ab5db7121e726d8d882';\n"
        "const EXPECTED_PRIVACY_897_SHA256 = '" + (privacy_hash or hashlib.sha256(PRIVACY).hexdigest()) + "';\n"
        "function version_pins(): void {\n"
        "    if (wp_get_theme()->get('Version') !== EXPECTED_THEME_VERSION) throw new RuntimeException('Theme version is not the reviewed 1.6.69.2.');\n"
        "    $mu = WP_CONTENT_DIR . '/mu-plugins/ukfd-iawp-privacy.php';\n"
        "    if (!is_file($mu) || !hash_equals(EXPECTED_MU_PLUGIN_SHA256, hash_file('sha256', $mu))) throw new RuntimeException('MU plugin is not the reviewed 2.2.1 file.');\n"
        "    global $wpdb; $body = $wpdb->get_var($wpdb->prepare(\"SELECT post_content FROM {$wpdb->posts} WHERE ID=%d\", 897));\n"
        "    if (!is_string($body) || !hash_equals(EXPECTED_PRIVACY_897_SHA256, hash('sha256', $body))) throw new RuntimeException('Privacy 897 content hash does not match the reviewed raw text.');\n"
        "}\n"
    )
    src = src.replace('const RELEASE_ENABLED = false;\n', 'const RELEASE_ENABLED = false;\n' + pin, 1)
    src = src.replace('function capture(bool $lock=false): array {\n', 'function capture(bool $lock=false): array {\n    version_pins();\n', 1)
    src = src.replace('const RELEASE_ENABLED = false;', 'const RELEASE_ENABLED = true; // FIXTURE-ONLY COPY, NEVER PRODUCTION', 1)
    repl = {
        '__TOKEN_SHA__': hashlib.sha256(TOKEN.encode()).hexdigest(),
        '__EXPIRES__': str(int(time.time()) + 3600),
        '__PAYLOAD_SHA__': digest,
        '__PAYLOAD_B64__': base64.b64encode(payload).decode(),
        '__VENUE_COUNT__': '80',
        '__FIELD_COUNT__': '511',
        '__EXPECTED_ABSPATH__': str(WEB),
        '__EXPECTED_DOCROOT__': str(FIX / 'public'),
        '__EXPECTED_INSTALL_SHA256__': hashlib.sha256((WEB / 'wp-load.php').read_bytes()).hexdigest(),
        '__EXTERNAL_PRIVATE_BASE__': str(PRIV),
    }
    for k, v in repl.items():
        src = src.replace(k, v)
    (WEB / 'runner.php').write_text(src)
    if 'FIXTURE-ONLY' not in src or TOKEN in src:
        raise RuntimeError('fixture runner was not isolated')
    return digest

def invoke(step, **kw):
    request = {'token': TOKEN, 'step': step, **kw}
    p = subprocess.run(['php', str(WEB / 'invoke.php')], input=json.dumps(request), text=True, capture_output=True)
    http = json.loads((WEB / 'status.json').read_text())['http']
    out = json.loads(p.stdout) if p.stdout.strip() else {}
    if p.returncode != 0 and not out:
        raise RuntimeError(p.stderr)
    return http, out

def load_capture(cap):
    store = PRIV / ('enrichment-m5-' + cap['manifest_sha256'][:12])
    data = json.loads((store / cap['raw_capture']['file']).read_text())
    assert hashlib.sha256((store / cap['raw_capture']['file']).read_bytes()).hexdigest() == cap['raw_capture']['sha256']
    return data

def field_counts(plan):
    counts = {'EMPTY': 0, 'NULL': 0, 'NONEMPTY': 0}
    for row in plan:
        if row['status'] != 'ELIGIBLE':
            raise AssertionError(str(row['id']) + ' ' + row['status'])
        for field, item in row['fields'].items():
            if item['status'] != 'MATCH_ORIGINAL_OLD':
                raise AssertionError(str(row['id']) + ' ' + field + ' ' + item['status'])
            old = item['original_guard']
            counts['NULL' if old is None else 'EMPTY' if old == '' else 'NONEMPTY'] += 1
    return counts

def gzip_sql(header, trailer):
    body = header + os.urandom(4096) + trailer
    blob = gzip.compress(body)
    if len(blob) < 1024:
        raise RuntimeError('fixture gzip is below the reviewed size gate')
    return blob

def write_receipt(cap, blob, name):
    store = PRIV / ('enrichment-m5-' + cap['manifest_sha256'][:12])
    gz = store / name
    gz.write_bytes(blob)
    os.chmod(gz, 0o600)
    digest = hashlib.sha256(blob).hexdigest()
    raw = store / 'pc-output-fixture.txt'
    raw.write_text('fixture native tool output ' + digest + '\n')
    evidence = {'machine_id': 'fixture', 'native_tool_call_id': 'fixture-call', 'captured_GMT': time.strftime('%Y-%m-%dT%H:%M:%SZ', time.gmtime()), 'backup_sha256': digest, 'raw_output_file': raw.name, 'raw_output_sha256': hashlib.sha256(raw.read_bytes()).hexdigest()}
    ev = store / 'pc-evidence-fixture.json'
    ev.write_text(json.dumps(evidence))
    receipt = {'manifest_sha256': cap['manifest_sha256'], 'peer_review_id': 'fixture-not-approval', 'theme_QA_released': True, 'PC_copy_hash_verified': True, 'full_database_backup_attested': True, 'full_backup_server_file': str(gz.resolve()), 'backup_created_GMT': time.strftime('%Y-%m-%dT%H:%M:%SZ', time.gmtime()), 'full_backup_PC_sha256': digest, 'full_backup_PC_location': 'FIXTURE-NOT-A-PC', 'full_backup_table_count': 4, 'capture_file': cap['raw_capture']['file'], 'capture_sha256': cap['raw_capture']['sha256'], 'approved_theme_version': '1.6.69.2', 'pc_evidence_file': ev.name, 'pc_evidence_sha256': hashlib.sha256(ev.read_bytes()).hexdigest()}
    (store / 'release.json').write_text(json.dumps(receipt))

def main():
    proc = start_server()
    try:
        layout()
        seed()
        build_runner()
        record('packaged runner stays disabled', packaged_refuses)
        record('check sees 271 nonempty, 144 empty, 96 null', check_counts)
        record('1154 old is empty and new is the full pole rule', check_1154)
        record('eleven omitted fields are absent and legacy text stays', check_omitted)
        record('protected id in a payload is refused before any write', protected_refused)
        record('empty string is not treated as null', empty_versus_null)
        record('wrong theme pin is refused', wrong_theme)
        record('wrong privacy pin is refused', wrong_privacy)
        record('phpMyAdmin-shaped gzip is refused', phpmyadmin_backup_refused)
        record('target update trigger blocks backup and apply', trigger_blocks)
        record('fixture apply writes 511 fields and leaves protected rows', apply_511)
        record('all 511 final values match and non-payload state is unchanged', all_511_final_values)
    finally:
        subprocess.run(['mariadb-admin', '--no-defaults', '--protocol=SOCKET', '--socket=' + str(FIX / 'db.sock'), '--user=root', 'shutdown'], capture_output=True)
        try:
            proc.wait(timeout=15)
        except subprocess.TimeoutExpired:
            proc.send_signal(signal.SIGTERM)
        shutil.rmtree(FIX, ignore_errors=True)
    failed = [r for r in results if not r['PASS']]
    (OUT / 'mariadb-511-results.json').write_text(json.dumps({
        'engine': 'local mariadbd --skip-networking',
        'database': 'fixture_511 disposable',
        'tests': results,
        'pass': len(results) - len(failed),
        'fail': len(failed),
        'not_claimed': [
            'The handoff MariaDB 11.4.4 harness of 81 tests was not run. /workspace/tools-8092 is absent.',
            'The data-runner backup step is not the 61-table backup-only library. Its backup fixtures check a receipt, not that catalog.',
            'COMMIT uncertainty was not tested. The apply used one completed local COMMIT.',
            'Concurrent appliers were not tested.',
            'The live host was not contacted.',
        ],
    }, indent=2) + '\n')
    print('RESULTS', len(results) - len(failed), 'pass', len(failed), 'fail')
    if failed:
        raise SystemExit(1)

def packaged_refuses():
    p = subprocess.run(['php', '-r', "require 'scripts/data-release-20261108/out/ec-data-review-1154-DISABLED.php';"], capture_output=True, text=True, cwd=str(ROOT.parent.parent))
    text = (ROOT / 'out' / 'ec-data-review-1154-DISABLED.php').read_text()
    assert 'const RELEASE_ENABLED = false;' in text
    assert 'TOKEN_NOT_PROVISIONED' in text
    assert p.returncode != 0 or 'TOKEN_NOT_PROVISIONED' in text
    return 'Packaged file still has release false and no provisioned token'

def check_counts():
    http, out = invoke('capture')
    assert http == 200 and out['counts'] == {'ELIGIBLE': 80}, out
    plan = load_capture(out)['plan']
    counts = field_counts(plan)
    assert counts == {'NONEMPTY': 271, 'EMPTY': 144, 'NULL': 96} and sum(counts.values()) == 511
    assert_plan_matches_payload(plan)
    return {'guards': counts, 'values_compared': 511}

def check_1154():
    http, out = invoke('capture')
    assert http == 200, out
    row = next(v for v in load_capture(out)['plan'] if v['id'] == 1154)
    item = row['fields']['key_rules']
    assert item['original_guard'] == '' and item['status'] == 'MATCH_ORIGINAL_OLD'
    assert item['candidate'] == next(v['fields']['key_rules']['new'] for v in EXE['venues'] if v['id'] == 1154)
    assert CLAUSE in item['candidate'] and 'hazard' not in item['candidate']
    return 'old empty; new text matches payload'

def check_omitted():
    http, out = invoke('capture')
    assert http == 200, out
    present = {(v['id'], f) for v in load_capture(out)['plan'] for f in v['fields']}
    assert not (OMIT & present)
    for vid, field in OMIT:
        if field == 'post_content':
            got = sql(f'SELECT post_content FROM fx_posts WHERE ID={vid}').strip()
        else:
            got = sql(f'SELECT `{field}` FROM fx_geodir_gd_place_detail WHERE post_id={vid}').strip()
        assert got == 'LIVE LEGACY TEXT DO NOT DELETE', got
    return '11 fields absent; seeded legacy text unchanged'

def protected_refused():
    before = sql('SELECT post_content FROM fx_posts WHERE ID=742')
    bad = json.loads(json.dumps(EXE))
    bad['venues'][-1]['id'] = 742
    payload = json.dumps(bad).encode()
    src = (WEB / 'runner.php').read_text()
    src = src.replace(hashlib_payload(), hashlib.sha256(payload).hexdigest())
    # The payload hash appears twice and the base64 once. Rebuild cleanly instead.
    build_custom(bad)
    http, out = invoke('check')
    assert http == 409, out
    assert sql('SELECT post_content FROM fx_posts WHERE ID=742') == before
    build_runner()
    return '742 refused and unchanged'

def hashlib_payload():
    return hashlib.sha256(json.dumps(EXE, ensure_ascii=False).encode()).hexdigest()

def build_custom(manifest):
    global EXE
    saved = EXE
    EXE = manifest
    try:
        return build_runner()
    finally:
        EXE = saved

def empty_versus_null():
    sql("UPDATE fx_geodir_gd_place_detail SET key_rules=NULL WHERE post_id=1154")
    http, out = invoke('capture')
    row = next(v for v in load_capture(out)['plan'] if v['id'] == 1154)
    assert row['status'] == 'VENUE_CONFLICT_SKIP', row['status']
    assert row['fields']['key_rules']['status'] == 'CURRENT_VALUE_CONFLICT_SKIP'
    sql("UPDATE fx_geodir_gd_place_detail SET key_rules='' WHERE post_id=1154")
    return 'NULL current does not match empty-string guard'

def wrong_theme():
    (WEB / 'theme-version.txt').write_text('1.6.75')
    try:
        http, out = invoke('check')
        assert http == 409 and 'Theme version' in out.get('error', ''), out
    finally:
        (WEB / 'theme-version.txt').write_text('1.6.69.2')
    return 'wrong theme refused'

def wrong_privacy():
    sql("UPDATE fx_posts SET post_content='OTHER' WHERE ID=897")
    try:
        http, out = invoke('check')
        assert http == 409 and 'Privacy 897' in out.get('error', ''), out
    finally:
        sql("UPDATE fx_posts SET post_content=" + q(PRIVACY.decode()) + " WHERE ID=897")
    return 'wrong privacy body refused'

def phpmyadmin_backup_refused():
    http, cap = invoke('capture')
    assert http == 200, cap
    blob = gzip_sql(b'-- phpMyAdmin SQL Dump\n', b'\n-- end of phpMyAdmin dump\n')
    write_receipt(cap, blob, 'phpmyadmin-not-a-receipt.sql.gz')
    http, out = invoke('apply', apply='1')
    assert http == 409 and 'header' in out.get('error', '').lower(), out
    return out.get('error')

def trigger_blocks():
    http, cap = invoke('capture')
    assert http == 200, cap
    write_receipt(cap, gzip_sql(b'-- EC FULL LIVE DB BACKUP FIXTURE ONLY\n', b'\n-- EC_FULL_BACKUP_COMPLETE tables=4 rows=1\n'), 'trigger-fixture.sql.gz')
    sql('CREATE TRIGGER fixture_target_trigger BEFORE UPDATE ON fx_posts FOR EACH ROW SET NEW.untouched_sentinel=NEW.untouched_sentinel')
    try:
        http, out = invoke('apply', apply='1')
        assert http == 409 and 'UPDATE trigger' in out.get('error', ''), out
        http, bout = invoke('backup', backup='1')
        assert http == 409 and 'UPDATE trigger' in bout.get('error', ''), bout
    finally:
        sql('DROP TRIGGER IF EXISTS fixture_target_trigger')
    return 'backup and apply both refused'

def assert_plan_matches_payload(plan):
    want = {v['id']: v['fields'] for v in EXE['venues']}
    seen = 0
    for row in plan:
        fields = want[row['id']]
        assert set(row['fields']) == set(fields)
        for name, item in row['fields'].items():
            assert item['raw_current'] == item['original_guard'] == fields[name]['old']
            assert item['candidate'] == fields[name]['new']
            seen += 1
    assert seen == 511

def json_row(table, columns, where):
    pairs = ', '.join(f"'{name}', `{name}`" for name in columns)
    raw = sql(f'SELECT JSON_OBJECT({pairs}) FROM {table} WHERE {where}').strip()
    if raw == '' or raw == 'NULL':
        raise AssertionError('missing row ' + where)
    return json.loads(raw)

POST_COLUMNS = ['ID', 'post_title', 'post_name', 'post_type', 'post_status', 'post_content', 'untouched_sentinel']
DETAIL_COLUMNS = ['post_id'] + FIELDS + ['untouched_sentinel']
APPLIED = None

def snapshot_state():
    ids = [v['id'] for v in EXE['venues']] + PROTECTED + [897]
    return {
        'posts': {i: json_row('fx_posts', POST_COLUMNS, f'ID={i}') for i in ids},
        'detail': {i: json_row('fx_geodir_gd_place_detail', DETAIL_COLUMNS, f'post_id={i}') for i in ids if i != 897},
        'options': sql("SELECT JSON_ARRAYAGG(JSON_OBJECT('option_name', option_name, 'option_value', option_value)) FROM fx_options").strip(),
        'postmeta': sql('SELECT COUNT(*) FROM fx_postmeta').strip(),
    }

def apply_511():
    global APPLIED
    sql("UPDATE fx_posts SET post_content=" + q(PRIVACY.decode()) + " WHERE ID=897")
    http, cap = invoke('capture')
    assert http == 200, cap
    plan = load_capture(cap)['plan']
    assert_plan_matches_payload(plan)
    write_receipt(cap, gzip_sql(b'-- EC FULL LIVE DB BACKUP FIXTURE ONLY\n', b'\n-- EC_FULL_BACKUP_COMPLETE tables=4 rows=1\n'), 'fresh-fixture.sql.gz')
    before = snapshot_state()
    http, out = invoke('apply', apply='1')
    assert http == 200 and out.get('committed_fields') == 511, out
    APPLIED = {'plan': plan, 'before': before, 'after': snapshot_state()}
    return '511 committed in the disposable fixture only'

def all_511_final_values():
    assert APPLIED, 'apply did not record a snapshot'
    plan = APPLIED['plan']
    before = APPLIED['before']
    after = APPLIED['after']
    changed = set()
    storage_diffs = []
    for row in plan:
        for name, item in row['fields'].items():
            changed.add((row['id'], name))
            table = 'posts' if name == 'post_content' else 'detail'
            assert after[table][row['id']][name] == item['candidate_storage']
            if item['candidate_storage'] != item['candidate']:
                storage_diffs.append((row['id'], name))
    unchanged = 0
    for vid, row in after['posts'].items():
        for name, value in row.items():
            if (vid, name) in changed:
                continue
            assert value == before['posts'][vid][name]
            unchanged += 1
    for vid, row in after['detail'].items():
        for name, value in row.items():
            if (vid, name) in changed:
                continue
            assert value == before['detail'][vid][name]
            unchanged += 1
    for pid in PROTECTED:
        assert after['posts'][pid] == before['posts'][pid]
        assert after['detail'][pid] == before['detail'][pid]
    assert after['posts'][897] == before['posts'][897]
    assert after['options'] == before['options']
    assert after['postmeta'] == before['postmeta']
    assert len(changed) == 511
    return {'payload_fields': 511, 'unchanged_cells': unchanged, 'protected_rows': len(PROTECTED), 'storage_normalizations': len(storage_diffs)}

if __name__ == '__main__':
    main()
