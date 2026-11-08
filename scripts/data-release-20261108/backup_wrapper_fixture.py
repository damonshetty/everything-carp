"""Disposable MariaDB checks for the backup-only wrapper. Not a live host and not the 81-test harness."""
from pathlib import Path
import gzip, hashlib, json, os, re, shutil, signal, subprocess, time, zlib
ROOT = Path(__file__).resolve().parent
OUT = ROOT / 'out'
LIB = (ROOT / 'inputs' / 'backup-only-lib.php').read_bytes()
SRC = (ROOT / 'backup-only-entry.php').read_text()
FIX = Path('/tmp/fixture-61-wrapper')
TOKEN = 'wrapper-fixture-token'
PRIVACY = b'FIXTURE PRIVACY 897\n'
WEB = FIX / 'public' / 'wp'
PRIV = FIX / 'private-base'
results = []
gaps = []

def record(name, fn):
    try:
        detail = fn()
        if isinstance(detail, tuple) and detail and detail[0] == 'GAP':
            gaps.append({'test': name, 'detail': detail[1]})
            results.append({'test': name, 'PASS': None, 'gap': True, 'detail': detail[1]})
            print('GAP', name, detail[1], flush=True)
        else:
            results.append({'test': name, 'PASS': True, 'detail': detail})
            print('PASS', name, flush=True)
    except Exception as e:
        results.append({'test': name, 'PASS': False, 'detail': str(e)})
        print('FAIL', name, e, flush=True)

def php_set(src, name, literal):
    src2, n = re.subn(rf'^const {name} = .*;$', f'const {name} = {literal};', src, count=1, flags=re.M)
    if n != 1:
        raise RuntimeError('missing constant ' + name)
    return src2

def sql(text, db=True):
    cmd = ['mariadb', '--no-defaults', '--protocol=SOCKET', '--socket=' + str(FIX / 'db.sock'), '--user=root', '--batch', '--raw', '--skip-column-names']
    if db:
        cmd.append('--database=fixture_61')
    p = subprocess.run(cmd, input=text, text=True, capture_output=True)
    if p.returncode != 0:
        raise RuntimeError(p.stderr.strip() or text)
    return p.stdout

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
    sql('CREATE DATABASE fixture_61 CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;', db=False)
    return proc

def catalog_names():
    code = "require " + json.dumps(str(ROOT / 'inputs' / 'backup-only-lib.php')) + "; echo json_encode(ec_expected_base_tables());"
    return json.loads(subprocess.check_output(['php', '-r', code]))

def create_catalog():
    names = catalog_names()
    assert len(names) == 61
    sql('DROP VIEW IF EXISTS wp_fixture_view')
    sql('DROP TABLE IF EXISTS ' + ', '.join('`'+n+'`' for n in names) + ', wp_extra')
    for name in names:
        if name == 'wp_posts':
            sql('CREATE TABLE wp_posts (ID BIGINT PRIMARY KEY, post_content LONGTEXT) ENGINE=InnoDB')
        else:
            sql(f'CREATE TABLE `{name}` (id BIGINT PRIMARY KEY, note LONGTEXT) ENGINE=InnoDB')
    sql("INSERT INTO wp_posts VALUES (1, '" + os.urandom(3000).hex() + "'), (897, '" + PRIVACY.decode().replace("'", "''") + "')")
    return names

def layout():
    WEB.mkdir(parents=True, mode=0o700)
    PRIV.mkdir(mode=0o700)
    os.chmod(PRIV, 0o700)
    os.chmod(FIX / 'public', 0o700)
    (WEB / 'mu-plugins').mkdir()
    mu = subprocess.check_output(['git', 'show', '4814eff:mu-plugins/ukfd-iawp-privacy.php'])
    (WEB / 'mu-plugins' / 'ukfd-iawp-privacy.php').write_bytes(mu)
    (WEB / 'theme').mkdir()
    (WEB / 'theme' / 'style.css').write_text('fixture style\n')
    (WEB / 'theme' / 'functions.php').write_text('<?php\n/* fixture functions */\n')
    (WEB / 'theme-version.txt').write_text('1.6.69.2')
    (WEB / 'db-user.txt').write_text('root')
    (WEB / 'db-pass.txt').write_text('')
    (PRIV / 'backup-only-lib.php').write_bytes(LIB)
    os.chmod(PRIV / 'backup-only-lib.php', 0o600)
    stub = r'''<?php
file_put_contents(__DIR__.'/loaded.txt','1');
if (!defined('ABSPATH')) define('ABSPATH', __DIR__.'/');
define('WP_CONTENT_DIR', __DIR__);
define('ARRAY_A', 'ARRAY_A');
mysqli_report(MYSQLI_REPORT_OFF);
class FixtureWPDB {
 public $dbh,$posts='wp_posts',$prefix='wp_',$last_error='';
 function __construct(){ $u=trim(file_get_contents(__DIR__.'/db-user.txt')); $p=trim(file_get_contents(__DIR__.'/db-pass.txt')); $this->dbh=new mysqli('localhost',$u,$p,'fixture_61',0,__SOCKET__); if($this->dbh->connect_error) throw new RuntimeException('fixture connection failed'); $this->dbh->set_charset('utf8mb4'); }
 function suppress_errors($x){}
 function prepare($s,...$args){ $i=0; return preg_replace_callback('/%[sd]/', function($m) use (&$i,$args){ $x=$args[$i++]; return $m[0]==='%d'?(string)(int)$x:"'".$this->dbh->real_escape_string((string)$x)."'"; }, $s); }
 function query($s){ file_put_contents(__DIR__.'/query.log',$s."\n",FILE_APPEND); $this->last_error=''; $r=$this->dbh->query($s); if($r===false) $this->last_error=$this->dbh->error; return $r===false?false:($r instanceof mysqli_result?$r->num_rows:$this->dbh->affected_rows); }
 function get_results($s,$mode=ARRAY_A){ $this->last_error=''; $r=$this->dbh->query($s); if($r===false){$this->last_error=$this->dbh->error; return [];} return $r instanceof mysqli_result ? $r->fetch_all(MYSQLI_ASSOC) : []; }
 function get_row($s,$mode=ARRAY_A){ $a=$this->get_results($s); return $a[0]??null; }
 function get_var($s){ $this->last_error=''; $r=$this->dbh->query($s); if($r===false){$this->last_error=$this->dbh->error; return null;} if(!$r instanceof mysqli_result) return null; $a=$r->fetch_row(); return $a[0]??null; }
}
$wpdb=new FixtureWPDB();
function home_url($x='/'){ return 'https://everythingcarp.co.uk'.$x; }
function wp_get_theme(){ return new class { function get($k){ return trim(file_get_contents(__DIR__.'/theme-version.txt')); } }; }
function get_stylesheet_directory(){ return __DIR__.'/theme'; }
'''
    (WEB / 'wp-load.php').write_text(stub.replace('__SOCKET__', json.dumps(str(FIX / 'db.sock'))))
    (WEB / 'invoke.php').write_text(r'''<?php
$r=json_decode(file_get_contents('php://stdin'),true)??[];
if(!empty($r['define_abspath'])) define('ABSPATH',$r['define_abspath']);
$_POST=$r; $_GET=$r['get']??[];
$_SERVER['REQUEST_METHOD']=$r['method']??'POST';
$_SERVER['HTTP_X_EC_TOKEN']=$r['token']??'';
$_SERVER['HTTP_HOST']=$r['host']??'everythingcarp.co.uk';
$_SERVER['DOCUMENT_ROOT']=$r['docroot']??__DOCROOT__;
register_shutdown_function(function(){file_put_contents(__DIR__.'/status.json',json_encode(['http'=>http_response_code()?:200]));});
require __DIR__.'/runner.php';
'''.replace('__DOCROOT__', json.dumps(str(FIX / 'public'))))

def base_src(backup=False, www=False, job='job-check'):
    src = SRC
    src = php_set(src, 'BACKUP_ENABLED', 'true' if backup else 'false')
    src = php_set(src, 'EXPECTED_ABSPATH', json.dumps(str(WEB)))
    src = php_set(src, 'EXPECTED_DOCROOT', json.dumps(str(FIX / 'public')))
    src = php_set(src, 'EXPECTED_WWW_DOCROOT', json.dumps(str(FIX / 'public')) if www else "''")
    src = php_set(src, 'EXPECTED_WWW_RUNNER', json.dumps(str(WEB)) if www else "''")
    src = php_set(src, 'EXPECTED_INSTALL_SHA256', json.dumps(hashlib.sha256((WEB / 'wp-load.php').read_bytes()).hexdigest()))
    src = php_set(src, 'EXTERNAL_PRIVATE_BASE', json.dumps(str(PRIV)))
    src = php_set(src, 'PRIVATE_JOB_DIRNAME', json.dumps(job))
    src = php_set(src, 'TOKEN_SHA', json.dumps(hashlib.sha256(TOKEN.encode()).hexdigest()))
    src = php_set(src, 'EXPIRES', str(int(time.time()) + 3600))
    src = php_set(src, 'EXPECTED_PRIVACY_897_SHA256', json.dumps(hashlib.sha256(PRIVACY).hexdigest()))
    src = php_set(src, 'EXPECTED_STYLE_SHA256', json.dumps(hashlib.sha256((WEB / 'theme' / 'style.css').read_bytes()).hexdigest()))
    src = php_set(src, 'EXPECTED_FUNCTIONS_SHA256', json.dumps(hashlib.sha256((WEB / 'theme' / 'functions.php').read_bytes()).hexdigest()))
    return src

def observation_id(which, doc, runner):
    wp = hashlib.sha256((WEB / 'wp-load.php').read_bytes()).hexdigest()
    return hashlib.sha256(f'phase0\n{which}\n{doc}\n{runner}\n{wp}'.encode()).hexdigest()

def witness(doc=None, runner=None):
    doc = doc or str(FIX / 'public')
    runner = runner or str(WEB)
    return {'apex_observation_id': observation_id('apex', doc, runner), 'www_observation_id': observation_id('www', doc, runner)}

def invoke(src, **request):
    (WEB / 'runner.php').write_text(src)
    (WEB / 'loaded.txt').unlink(missing_ok=True)
    (WEB / 'query.log').write_text('')
    p = subprocess.run(['php', str(WEB / 'invoke.php')], input=json.dumps(request), text=True, capture_output=True)
    status = WEB / 'status.json'
    http = json.loads(status.read_text())['http'] if status.exists() else 0
    out = json.loads(p.stdout) if p.stdout.strip() else {}
    if p.returncode != 0 and not out and http == 0:
        raise RuntimeError(p.stderr[-500:])
    return http, out, (WEB / 'loaded.txt').exists(), (WEB / 'query.log').read_text()

def marker(job):
    return PRIV / job / 'one-invocation.marker'

def gz_files(job):
    folder = PRIV / job
    return list(folder.glob('*.sql.gz')) if folder.exists() else []

def writes(log):
    bad = []
    for line in log.splitlines():
        if re.match(r'(?i)^(insert|update|delete|alter|drop|create|replace|truncate)\b', line.strip()):
            bad.append(line)
    return bad

def sentinel():
    return sql('SELECT SHA2(post_content,256) FROM wp_posts WHERE ID=1').strip()

def shipped_file():
    assert "const EXPECTED_ABSPATH = '';" in SRC
    assert "const EXPECTED_DOCROOT = '';" in SRC
    assert "const EXPECTED_WWW_DOCROOT = '';" in SRC
    assert "const EXTERNAL_PRIVATE_BASE = '';" in SRC
    assert "const BACKUP_ENABLED = false;" in SRC and 'const EXPIRES = 0;' in SRC
    assert "const EXPECTED_ABSPATH = '/home/www" not in SRC
    assert "const EXTERNAL_PRIVATE_BASE = '/home/www" not in SRC
    assert 'bfdc84087782be7aa13f64deb6fe6762f4c80058d9fa3d27705859716dc5dd11' in SRC
    http, out, loaded, log = invoke(SRC, step='backup', backup='1', token='x')
    assert http == 409 and out.get('status') == 'UNCONFIGURED' and out.get('backup_started') is False
    assert out.get('alias_assessed') is False and loaded is False and 'runtime_ABSPATH_pin' in out.get('missing', [])
    assert not (PRIV / 'job-check').exists()
    return 'shipped file stays unconfigured and creates nothing'

def noauth():
    http, out, loaded, log = invoke(base_src(), step='check', token='wrong')
    assert http == 404 and out == {} and loaded is False
    return 'wrong token is a 404 before wp-load'

def expired():
    src = php_set(base_src(), 'EXPIRES', '1')
    http, out, loaded, log = invoke(src, step='check', token=TOKEN)
    assert http == 404 and loaded is False
    return 'past expiry is a 404 before wp-load'

def bad_root():
    src = php_set(base_src(), 'EXPECTED_ABSPATH', json.dumps('/no-such-runner'))
    http, out, loaded, log = invoke(src, step='check', token=TOKEN)
    assert http == 409 and loaded is False and out.get('runtime_ABSPATH') is None, (http, loaded, out.get('error'))
    assert 'not a runtime ABSPATH' in out.get('error', ''), out.get('error')
    return 'wrong runner pin refuses to load wp-load'

def predefined_abspath():
    http, out, loaded, log = invoke(base_src(), step='check', token=TOKEN, define_abspath=str(WEB) + '/')
    assert http == 409 and loaded is False and out.get('runtime_ABSPATH_defined_before_wp_load') is True
    return 'an ABSPATH defined before wp-load is reported and not treated as the source default'

def bad_library():
    original = (PRIV / 'backup-only-lib.php').read_bytes()
    try:
        (PRIV / 'backup-only-lib.php').write_bytes(original + b'\n')
        http, out, loaded, log = invoke(base_src(), step='check', token=TOKEN)
        assert http == 409 and 'hash mismatch' in out.get('error', '') and loaded is False
    finally:
        (PRIV / 'backup-only-lib.php').write_bytes(original)
    return 'changed library is refused before wp-load'

def wrong_pins():
    (WEB / 'theme-version.txt').write_text('1.6.76')
    http, out, loaded, log = invoke(base_src(), step='check', token=TOKEN)
    assert http == 409 and any('Theme version' in item for item in out.get('failures', [])), out
    (WEB / 'theme-version.txt').write_text('1.6.69.2')
    src = php_set(base_src(), 'EXPECTED_STYLE_SHA256', json.dumps('0' * 64))
    http, out, loaded, log = invoke(src, step='check', token=TOKEN)
    assert http == 409 and any('style.css' in item for item in out.get('failures', [])), out
    (WEB / 'mu-plugins' / 'ukfd-iawp-privacy.php').write_text('<?php\n')
    http, out, loaded, log = invoke(base_src(), step='check', token=TOKEN)
    assert http == 409 and any('MU plugin' in item for item in out.get('failures', [])), out
    subprocess.check_output(['git', 'show', '4814eff:mu-plugins/ukfd-iawp-privacy.php'])
    (WEB / 'mu-plugins' / 'ukfd-iawp-privacy.php').write_bytes(subprocess.check_output(['git', 'show', '4814eff:mu-plugins/ukfd-iawp-privacy.php']))
    src = php_set(base_src(), 'EXPECTED_PRIVACY_897_SHA256', json.dumps('0' * 64))
    http, out, loaded, log = invoke(src, step='check', token=TOKEN)
    assert http == 409 and any('Privacy 897' in item for item in out.get('failures', [])), out
    return 'theme, style, MU, and privacy mismatches stop the check'

def www_observation():
    other = FIX / 'www-root'
    other.mkdir(mode=0o755, exist_ok=True)
    before = sentinel()
    http, out, loaded, log = invoke(base_src(), step='check', token=TOKEN, host='www.everythingcarp.co.uk', docroot=str(other))
    assert http == 409 and out.get('status') == 'WWW_WORDPRESS_CHECK_NOT_ASSESSED', out
    assert out.get('globally_read_only') is False and out.get('wordpress_loaded') is True
    assert out.get('alias_assessed') is False
    assert out.get('document_root_realpath') == str(other)
    assert out.get('runtime_ABSPATH', '').endswith('/')
    assert out.get('runtime_ABSPATH_realpath') == str(WEB)
    assert out.get('backup_started') is False and not marker('job-check').exists() and writes(log) == []
    assert sentinel() == before
    http, bout, loaded, log = invoke(base_src(backup=True, www=True), step='backup', backup='1', token=TOKEN, host='www.everythingcarp.co.uk')
    assert http == 409 and loaded is False and 'apex' in bout.get('error', '') and not marker('job-check').exists()
    http, fishing, loaded, log = invoke(base_src(), step='check', token=TOKEN, host='everythingcarpfishing.co.uk')
    assert http == 409 and fishing == {} and loaded is False
    return 'www check reports paths without assessing the alias; www cannot start backup'

def apex_check_is_readonly():
    before = sentinel()
    existing = set(os.listdir(PRIV))
    http, out, loaded, log = invoke(base_src(www=True), step='check', token=TOKEN, **witness())
    assert http == 200 and out.get('status') == 'CHECK_WORDPRESS_LOADED_NOT_GLOBALLY_READONLY', out.get('failures') or out
    assert out.get('globally_read_only') is False and out.get('wordpress_loaded') is True
    assert out.get('alias_assessed') is False and out.get('www_http_observed_by_this_process') is False
    assert out.get('two_host_phase0_binding') is True
    assert out.get('private_base_outside_every_pinned_webroot') is True
    assert out.get('job_directory_created') is False and out.get('state_lock_created') is False
    assert out.get('runtime_ABSPATH', '').endswith('/') and out.get('runtime_ABSPATH_realpath') == str(WEB)
    assert out.get('catalog', {}).get('matches_expected') is True
    assert out.get('private_base', {}).get('library_check') == 'passed'
    assert out.get('private_base', {}).get('owner_proved') is True
    assert out.get('private_base', {}).get('mode_exact_0700') is True
    assert out.get('private_base', {}).get('chmod_by_this_request') is False
    assert not (PRIV / 'job-check').exists()
    assert set(os.listdir(PRIV)) == existing
    assert writes(log) == [] and sentinel() == before
    http, denied, loaded, log = invoke(base_src(), step='apply', token=TOKEN)
    assert http == 400 and denied.get('backup_started') is False
    return 'apex check reports runtime paths and the 61-table catalog without creating a job'

def backup_stays_disabled():
    http, out, loaded, log = invoke(base_src(backup=False, www=True), step='backup', backup='1', token=TOKEN, **witness())
    assert http == 409 and out.get('status') == 'BACKUP_DISABLED', out
    assert not marker('job-check').exists() and gz_files('job-check') == []
    assert 'START TRANSACTION' not in log
    return 'a passing configuration with BACKUP_ENABLED false does not write'

def www_pin_required():
    http, out, loaded, log = invoke(base_src(backup=True, www=False, job='job-once'), step='backup', backup='1', token=TOKEN)
    http, bogus, loaded, log = invoke(base_src(backup=True, www=False), step='backup', backup='1', token=TOKEN, apex_observation_id='abc', www_observation_id='def')
    src = php_set(base_src(backup=True, www=False), 'EXPECTED_WWW_DOCROOT', json.dumps('/not-a-real-www-root'))
    http, garbage, loaded, log = invoke(src, step='backup', backup='1', token=TOKEN, **witness())
    assert http == 409 and garbage.get('two_host_phase0_binding') is False and not marker('job-once').exists()
    assert http == 409 and 'not that witness' in json.dumps(out), out
    assert bogus.get('two_host_phase0_binding') is False
    assert not marker('job-once').exists() and gz_files('job-once') == []
    return 'backup refuses while the www document root pin is empty'

def mode_and_path_guards():
    os.chmod(PRIV, 0o755)
    try:
        http, out, loaded, log = invoke(base_src(), step='check', token=TOKEN)
        assert http == 409 and any('Private base' in item for item in out.get('failures', [])), out
        assert oct(os.stat(PRIV).st_mode & 0o777) == '0o755'
    finally:
        os.chmod(PRIV, 0o700)
    os.chmod(PRIV, 0o600)
    try:
        http, out, loaded, log = invoke(base_src(www=True), step='check', token=TOKEN, **witness())
        assert http == 409, out
        assert oct(os.stat(PRIV).st_mode & 0o777) == '0o600'
    finally:
        os.chmod(PRIV, 0o700)
    missing = FIX / 'missing-private'
    src = php_set(base_src(), 'EXTERNAL_PRIVATE_BASE', json.dumps(str(missing)))
    http, out, loaded, log = invoke(src, step='check', token=TOKEN)
    assert http == 409 and not missing.exists()
    link = FIX / 'private-link'
    if link.exists() or link.is_symlink():
        link.unlink()
    link.symlink_to(PRIV)
    src = php_set(base_src(), 'EXTERNAL_PRIVATE_BASE', json.dumps(str(link)))
    http, out, loaded, log = invoke(src, step='check', token=TOKEN)
    assert http == 409 and 'symlink' in json.dumps(out).lower(), out
    inside = Path(os.path.realpath(WEB / 'inside-private'))
    inside.mkdir(mode=0o700)
    os.chmod(inside, 0o700)
    (inside / 'backup-only-lib.php').write_bytes(LIB)
    os.chmod(inside / 'backup-only-lib.php', 0o644)
    src = php_set(base_src(), 'EXTERNAL_PRIVATE_BASE', json.dumps(str(inside)))
    http, out, loaded, log = invoke(src, step='check', token=TOKEN)
    assert http == 409 and ('web root' in out.get('error', '') or any('web root' in item for item in out.get('failures', []))), out
    return 'mode, missing path, symlink, and web-root base are refused and the mode is not changed'

def negative_objects():
    sql('CREATE TABLE wp_extra (id INT PRIMARY KEY) ENGINE=InnoDB')
    try:
        http, out, loaded, log = invoke(base_src(backup=True, www=True), step='backup', backup='1', token=TOKEN)
        assert http == 409 and not marker('job-check').exists(), out
    finally:
        sql('DROP TABLE wp_extra')
    sql('CREATE VIEW wp_fixture_view AS SELECT 1 AS id')
    try:
        http, out, loaded, log = invoke(base_src(backup=True, www=True), step='check', token=TOKEN)
        assert http == 409 and out.get('catalog', {}).get('non_base'), out
    finally:
        sql('DROP VIEW wp_fixture_view')
    sql('CREATE TRIGGER fixture_tr BEFORE UPDATE ON wp_posts FOR EACH ROW SET NEW.post_content = NEW.post_content')
    try:
        http, out, loaded, log = invoke(base_src(backup=True, www=True), step='backup', backup='1', token=TOKEN)
        assert http == 409 and 'trigger' in json.dumps(out).lower() and not marker('job-check').exists(), out
    finally:
        sql('DROP TRIGGER fixture_tr')
    notes = []
    try:
        sql('ALTER TABLE wp_links ENGINE=MyISAM')
        try:
            http, out, loaded, log = invoke(base_src(backup=True, www=True), step='check', token=TOKEN)
            assert http == 409 and out.get('catalog', {}).get('engines_innodb') is False, out
        finally:
            sql('ALTER TABLE wp_links ENGINE=InnoDB')
    except RuntimeError as e:
        notes.append('MyISAM was not available: ' + str(e))
        gaps.append({'test': 'non-InnoDB engine', 'detail': str(e)})
    try:
        sql('CREATE PROCEDURE fixture_p() BEGIN END')
        try:
            http, out, loaded, log = invoke(base_src(backup=True, www=True), step='check', token=TOKEN)
            assert http == 409 and out.get('catalog', {}).get('other_objects') is True, out
        finally:
            sql('DROP PROCEDURE IF EXISTS fixture_p')
    except RuntimeError as e:
        notes.append('Stored procedure was not created: ' + str(e))
        gaps.append({'test': 'stored procedure', 'detail': str(e)})
    return 'extra table, view, and trigger stop backup before the marker' + (('; ' + '; '.join(notes)) if notes else '; non-InnoDB and procedure also refused')

def grants():
    sql("CREATE USER 'bkpro'@'localhost' IDENTIFIED BY 'fixture-only'", db=False)
    sql("GRANT SELECT, EVENT ON fixture_61.* TO 'bkpro'@'localhost'", db=False)
    (WEB / 'db-user.txt').write_text('bkpro')
    (WEB / 'db-pass.txt').write_text('fixture-only')
    try:
        http, out, loaded, log = invoke(base_src(backup=True, www=True), step='backup', backup='1', token=TOKEN)
        assert http == 409 and 'ALL PRIVILEGES' in json.dumps(out), out
        assert not marker('job-check').exists()
    finally:
        (WEB / 'db-user.txt').write_text('root')
        (WEB / 'db-pass.txt').write_text('')
        sql("DROP USER 'bkpro'@'localhost'", db=False)
    sql("CREATE USER 'bktrig'@'localhost' IDENTIFIED BY 'fixture-only'", db=False)
    sql("GRANT SELECT, EVENT, TRIGGER ON fixture_61.* TO 'bktrig'@'localhost'", db=False)
    (WEB / 'db-user.txt').write_text('bktrig')
    (WEB / 'db-pass.txt').write_text('fixture-only')
    try:
        http, out, loaded, log = invoke(base_src(backup=True, www=True), step='backup', backup='1', token=TOKEN, **witness())
        text = json.dumps(out)
        assert http == 409 and 'TRIGGER alone does not prove' in text, out
        assert out.get('status') != 'CHECK_WORDPRESS_LOADED_NOT_GLOBALLY_READONLY'
        assert not marker('job-check').exists()
    finally:
        (WEB / 'db-user.txt').write_text('root')
        (WEB / 'db-pass.txt').write_text('')
        sql("DROP USER 'bktrig'@'localhost'", db=False)
    return 'TRIGGER alone is refused; ALL PRIVILEGES is required for object visibility'

def backup_once():
    before = sentinel()
    mode = oct(os.stat(PRIV).st_mode & 0o777)
    http, out, loaded, log = invoke(base_src(backup=True, www=True, job='job-once'), step='backup', backup='1', token=TOKEN, **witness())
    assert http == 200 and out.get('apply_allowed') is False and out.get('release_enabled') is False, out
    assert out.get('alias_assessed') is False and out.get('tables') == 61
    assert marker('job-once').is_file()
    files = gz_files('job-once')
    assert len(files) == 1 and files[0].stat().st_size >= 1024
    blob = files[0].read_bytes()
    body = gzip.decompress(blob)
    assert blob[:3] == b'\x1f\x8b\x08'
    assert int.from_bytes(blob[-8:-4], 'little') == (zlib.crc32(body) & 0xffffffff)
    assert body.startswith(b'-- EC FULL LIVE DB BACKUP ')
    assert b'\n-- EC_FULL_BACKUP_COMPLETE tables=61 ' in body
    assert out.get('host_gzip_fsync', {}).get('final', {}).get('file_fsync') is True
    assert 'START TRANSACTION WITH CONSISTENT SNAPSHOT' in log and 'ROLLBACK' in log and writes(log) == []
    assert sentinel() == before and mode == '0o700'
    http, again, loaded, log = invoke(base_src(backup=True, www=True, job='job-once'), step='backup', backup='1', token=TOKEN, **witness())
    assert http == 409 and 'already invoked' in again.get('error', '').lower(), again
    assert len(gz_files('job-once')) == 1 and sentinel() == before
    return 'one 61-table backup, independent CRC, file fsync, rollback, and a second call refused'

PHASE0 = (ROOT / 'phase0-metadata-probe.php').read_text()

def phase0_configured(base=''):
    src = PHASE0
    src = php_set(src, 'TOKEN_SHA', json.dumps(hashlib.sha256(TOKEN.encode()).hexdigest()))
    src = php_set(src, 'EXPIRES', str(int(time.time()) + 3600))
    src = php_set(src, 'EXPECTED_INSTALL_SHA256', json.dumps(hashlib.sha256((WEB / 'wp-load.php').read_bytes()).hexdigest()))
    if base != '':
        src = php_set(src, 'CANDIDATE_PRIVATE_BASE', json.dumps(base))
    return src

def invoke_phase0(src, **request):
    (WEB / 'phase0.php').write_text(src)
    (WEB / 'loaded.txt').unlink(missing_ok=True)
    (WEB / 'query.log').write_text('')
    driver = r'''<?php
$r=json_decode(stream_get_contents(STDIN),true)?:[];
$_SERVER['HTTP_X_EC_TOKEN']=$r['token']??'';
$_SERVER['HTTP_HOST']=$r['host']??'everythingcarp.co.uk';
$_SERVER['DOCUMENT_ROOT']=$r['docroot']??__DOC__;
$_SERVER['REQUEST_METHOD']='GET';
register_shutdown_function(function(){file_put_contents(__DIR__.'/phase0-status.json', json_encode(['http'=>http_response_code()?:200]));});
require __DIR__.'/phase0.php';
'''.replace('__DOC__', json.dumps(request.get('docroot') or str(FIX / 'public')))
    (WEB / 'drive-phase0.php').write_text(driver)
    before = sorted(p.relative_to(PRIV).as_posix() for p in PRIV.rglob('*'))
    p = subprocess.run(['php', str(WEB / 'drive-phase0.php')], input=json.dumps(request), text=True, capture_output=True)
    after = sorted(p.relative_to(PRIV).as_posix() for p in PRIV.rglob('*'))
    http = json.loads((WEB / 'phase0-status.json').read_text())['http']
    out = json.loads(p.stdout) if p.stdout.strip() else {}
    return http, out, p.stdout, before == after, (WEB / 'loaded.txt').exists(), (WEB / 'query.log').read_text()

def phase0_probe():
    assert 'require' not in PHASE0 and 'mysqli' not in PHASE0 and 'file_put_contents' not in PHASE0 and 'chmod(' not in PHASE0 and 'mkdir(' not in PHASE0
    http, out, body, unchanged, loaded, log = invoke_phase0(PHASE0, token='nope')
    assert http == 404 and body.strip() == '' and unchanged and loaded is False
    src = php_set(phase0_configured(), 'EXPIRES', '1')
    http, out, body, unchanged, loaded, log = invoke_phase0(src, token=TOKEN)
    assert http == 404 and body.strip() == ''
    http, out, body, unchanged, loaded, log = invoke_phase0(phase0_configured(), token=TOKEN, host='everythingcarpfishing.co.uk')
    assert http == 409 and body.strip() == ''
    secret = 'SECRET_SENTINEL_DO_NOT_LEAK'
    (PRIV / 'secret.txt').write_text(secret)
    http, out, body, unchanged, loaded, log = invoke_phase0(phase0_configured(str(PRIV)), token=TOKEN)
    assert http == 200 and out.get('runtime_ABSPATH') == 'UNPROVEN', out
    assert out.get('wordpress_loaded') is False and out.get('database_accessed') is False and out.get('backup_library_loaded') is False
    assert out.get('other_host_observed_by_this_request') is False and out.get('alias_assessed') is False
    assert out.get('runner_realpath') == str(WEB)
    assert out.get('document_root_realpath') == str(FIX / 'public')
    assert out.get('wp_load_sha256') == hashlib.sha256((WEB / 'wp-load.php').read_bytes()).hexdigest()
    assert out.get('observation_id') == observation_id('apex', str(FIX / 'public'), str(WEB))
    assert out['private_base']['mode_exact_0700'] is True
    assert out['private_base']['owner_matches_effective_uid'] is True
    assert out['private_base']['contents_read'] is False
    assert secret not in body and 'secret.txt' not in body
    assert loaded is False and log.strip() == '' and unchanged
    other = FIX / 'www-root'
    other.mkdir(exist_ok=True)
    http, www, body, unchanged, loaded, log = invoke_phase0(phase0_configured(), token=TOKEN, host='www.everythingcarp.co.uk', docroot=str(other))
    assert http == 200 and www.get('request_label') == 'www' and www.get('runtime_ABSPATH') == 'UNPROVEN'
    assert www.get('document_root_realpath') == str(other) and www.get('alias_assessed') is False
    assert www.get('observation_id') == observation_id('www', str(other), str(WEB))
    assert www.get('observation_id') != out.get('observation_id')
    os.chmod(PRIV, 0o600)
    try:
        http, bad, body, unchanged, loaded, log = invoke_phase0(phase0_configured(str(PRIV)), token=TOKEN)
        assert bad['private_base']['mode_exact_0700'] is False
        assert '0700' in (bad['private_base']['error'] or '')
        assert oct(os.stat(PRIV).st_mode & 0o777) == '0o600'
    finally:
        os.chmod(PRIV, 0o700)
    mode_before = os.stat('/usr').st_mode
    http, foreign, body, unchanged, loaded, log = invoke_phase0(phase0_configured('/usr'), token=TOKEN)
    assert foreign['private_base']['owner_matches_effective_uid'] is False
    assert foreign['private_base']['error']
    assert os.stat('/usr').st_mode == mode_before
    lib = PRIV / 'backup-only-lib.php'
    moved = FIX / 'lib-aside.php'
    lib.replace(moved)
    try:
        http, bare, body, unchanged, loaded, log = invoke_phase0(phase0_configured(), token=TOKEN)
        assert http == 200 and bare.get('runner_realpath') == str(WEB) and bare.get('backup_library_loaded') is False
    finally:
        moved.replace(lib)
    return 'phase-0 reports both hosts without WordPress, the library, the database, or private contents'

def main():
    if hashlib.sha256(LIB).hexdigest() != '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333':
        raise SystemExit('backup library bytes changed')
    proc = start_server()
    try:
        layout()
        create_catalog()
        record('phase-0 probe is metadata only', phase0_probe)
        record('shipped wrapper is unconfigured', shipped_file)
        record('wrong token is refused', noauth)
        record('expired window is refused', expired)
        record('wrong ABSPATH pin does not load wp-load', bad_root)
        record('predefined ABSPATH is not the wp-load value', predefined_abspath)
        record('library hash mismatch is refused', bad_library)
        record('version, style, MU, and privacy pins are enforced', wrong_pins)
        record('www observation is not an alias assessment', www_observation)
        record('WordPress check is labeled and reports the catalog', apex_check_is_readonly)
        record('BACKUP_ENABLED false cannot write', backup_stays_disabled)
        record('empty www pin blocks backup', www_pin_required)
        record('private base guards do not create or chmod', mode_and_path_guards)
        record('catalog and object mismatches are refused', negative_objects)
        record('grant visibility is required', grants)
        record('backup runs once and a replay is refused', backup_once)
    finally:
        subprocess.run(['mariadb-admin', '--no-defaults', '--protocol=SOCKET', '--socket=' + str(FIX / 'db.sock'), '--user=root', 'shutdown'], capture_output=True)
        try:
            proc.wait(timeout=15)
        except subprocess.TimeoutExpired:
            proc.send_signal(signal.SIGTERM)
        shutil.rmtree(FIX, ignore_errors=True)
    failed = [r for r in results if r.get('PASS') is False]
    passed = [r for r in results if r.get('PASS') is True]
    (OUT / 'backup-wrapper-results.json').write_text(json.dumps({
        'engine': 'local mariadbd --skip-networking',
        'database': 'fixture_61 disposable',
        'tests': results,
        'pass': len(passed),
        'fail': len(failed),
        'gaps': gaps,
        'not_claimed': [
            'The handoff MariaDB 11.4.4 harness of 81 tests was not run. /workspace/tools-8092 is absent.',
            'No test killed the connection during COMMIT. Uncertain-commit recovery is not covered.',
            'Concurrent backup requests were not run.',
            'The live host was not contacted. Runtime ABSPATH, DOCUMENT_ROOT, and the www alias were not read from production.',
            'Panel paths and the listed private base were not compiled as pins. DNS equality was not treated as root proof.',
            'Directory fsync is only the value returned by the reviewed library.',
            'The effective-UID-unavailable branch was not executed because posix_geteuid exists in this PHP.',
            'A phase-0 binding is not proof that the other host request happened inside this process.',
        ],
    }, indent=2) + '\n')
    print('RESULTS', len(passed), 'pass', len(failed), 'fail', len(gaps), 'gap')
    if failed:
        raise SystemExit(1)

if __name__ == '__main__':
    main()
