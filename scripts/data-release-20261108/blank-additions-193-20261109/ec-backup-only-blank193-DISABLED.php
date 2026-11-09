<?php
/**
 * Backup-only entry. RELEASE_ENABLED and APPLY_ENABLED stay false.
 * BACKUP_ENABLED is the only backup switch and is shipped false.
 *
 * step=check loads WordPress. That is not a global read-only claim: plugins,
 * cache, and transients may write. It does not request a backup gzip or data SQL.
 * Use the separate phase-0 probe before the private library is uploaded.
 * A nonempty www path is not a two-host witness. Backup also requires the
 * phase-0 observation ids from an apex response and a www response.
 *
 * The parent fills token, expiry, ABSPATH, document roots, and the private
 * base only in private, after a new static review of that filled file.
 * This shipped file is not that review and is not upload approval.
 *
 * Do not reuse a burned token, a previous backup archive, or job full-backup-only-20261107.
 * Those digests are listed in PREFLIGHT.md, not compiled here.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
@set_time_limit(300);

const RELEASE_ENABLED = false;
const APPLY_ENABLED = false;
const BACKUP_ENABLED = false;
const EXPECTED_ABSPATH = '';
const EXPECTED_DOCROOT = '';
const EXPECTED_WWW_DOCROOT = '';
const EXPECTED_WWW_RUNNER = '';
const EXPECTED_INSTALL_SHA256 = 'bfdc84087782be7aa13f64deb6fe6762f4c80058d9fa3d27705859716dc5dd11';
const EXTERNAL_PRIVATE_BASE = '';
const PRIVATE_JOB_DIRNAME = 'full-backup-only-20261109-blank193';
const TOKEN_SHA = 'TOKEN_NOT_PROVISIONED';
const EXPIRES = 0;
const EXPECTED_LIB_SHA256 = '1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333';
const EXPECTED_THEME_VERSION = '1.6.69.2';
const EXPECTED_MU_PLUGIN_SHA256 = 'f66eed88d70574d2d77462c7f9b8365070f8f77cbee43ab5db7121e726d8d882';
const EXPECTED_PRIVACY_897_SHA256 = '4dfcc9dbae18583243656c2039bb2fe7ddd7d9fafb213901136fe8ec354c949b';
const EXPECTED_STYLE_SHA256 = '06bc1fe175f43f1a59e72fb1db9237a502177d8912fdee8b2c38efd69bc61d29';
const EXPECTED_FUNCTIONS_SHA256 = '6b7f05456f59c35f4e6e7a79a68808c2cf9cde4f43bd3d416f7a0b8ab84114bd';

function ec_backup_out(array $x, int $status): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($x, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

function ec_backup_not_runtime_proof(): array {
    return array(
        'panel_path_slash' => '/home/www/',
        'panel_path_public' => '/home/www/public',
        'panel_private_base_listed' => '/home/www/ec-private-recovery-20261107',
        'panel_private_base_mode_listed' => '700',
        'panel_private_base_link_marker' => 'none shown in the panel; not symlink proof and not owner proof',
        'panel_private_base_owner' => 'unknown',
        'dns_www' => 'A and AAAA match the apex webhosting IP. That is not a document-root witness.',
        'http_redirect_alone' => 'not a document-root witness',
        'www_usage_target_mapping' => 'no separate mapping listed',
        'www_physical_docroot' => 'unknown until an authenticated check of this same file is read on both hosts',
        'subdomains_listed' => 'none',
        'everythingcarpfishing.co.uk' => 'not in use and not accepted',
        'wp_load_ABSPATH_source' => 'The verified wp-load.php defines ABSPATH as __DIR__ plus a slash only when ABSPATH is not already defined. The file hash does not prove the runtime constant.',
        'alias_assessed' => false,
    );
}

function ec_backup_missing(): array {
    $missing = array();
    if (!preg_match('/^[0-9a-f]{64}$/D', TOKEN_SHA)) {
        $missing[] = 'token';
    }
    if (EXPIRES <= 0) {
        $missing[] = 'short_expiry';
    }
    if (EXPECTED_ABSPATH === '') {
        $missing[] = 'runtime_ABSPATH_pin';
    }
    if (EXPECTED_DOCROOT === '') {
        $missing[] = 'document_root_pin';
    }
    if (EXTERNAL_PRIVATE_BASE === '' || PRIVATE_JOB_DIRNAME === '') {
        $missing[] = 'private_base_pin';
    }
    if (!preg_match('/^[0-9a-f]{64}$/D', EXPECTED_INSTALL_SHA256)) {
        $missing[] = 'wp_load_hash';
    }
    return $missing;
}

function ec_backup_inside(string $path, string $root): bool {
    if ($path === '' || $root === '') {
        return false;
    }
    $path = rtrim($path, '/');
    $root = rtrim($root, '/');
    return $path === $root || strpos($path . '/', $root . '/') === 0;
}

function ec_observation_id(string $which, string $docroot, string $runner, string $wpSha): string {
    return hash('sha256', "phase0\n" . $which . "\n" . $docroot . "\n" . $runner . "\n" . $wpSha);
}

function ec_canonical_dir(string $pin) {
    if ($pin === '' || $pin[0] !== '/' || is_link($pin)) {
        return false;
    }
    $real = realpath($pin);
    if ($real === false || $real !== $pin || !is_dir($pin)) {
        return false;
    }
    return $real;
}

function ec_backup_base_gate(string $path): array {
    $out = array(
        'mode_exact_0700' => false,
        'owner_matches_effective_uid' => false,
        'effective_uid_available' => false,
        'effective_uid' => null,
        'owner_uid' => null,
        'mode' => null,
        'error' => null,
    );
    if (!function_exists('posix_geteuid')) {
        $out['error'] = 'Effective UID is unavailable. Owner check failed closed.';
        return $out;
    }
    $euid = posix_geteuid();
    $out['effective_uid'] = $euid;
    $out['effective_uid_available'] = is_int($euid);
    if (is_link($path)) {
        $out['error'] = 'Private base symlink rejected.';
        return $out;
    }
    if (!is_int($euid) || !is_dir($path)) {
        $out['error'] = 'Effective UID is unavailable or the private base is not a real directory. Owner check failed closed.';
        return $out;
    }
    $mode = fileperms($path) & 0777;
    $owner = fileowner($path);
    $out['mode'] = sprintf('%04o', $mode);
    $out['mode_exact_0700'] = $mode === 0700;
    $out['owner_uid'] = $owner;
    $out['owner_matches_effective_uid'] = $owner === $euid;
    if (!$out['mode_exact_0700'] || !$out['owner_matches_effective_uid']) {
        $out['error'] = 'Private base must be mode 0700 and owned by the effective process UID.';
    }
    return $out;
}

function ec_backup_object_visibility(): array {
    global $wpdb;
    $db = (string) $wpdb->get_var('SELECT DATABASE()');
    if ($wpdb->last_error || $db === '') {
        return array('ok' => false, 'error' => 'Current database name is unavailable. Object visibility failed closed.', 'trigger_alone_accepted' => false);
    }
    $all = false;
    $triggerOnly = false;
    foreach (read_rows('SHOW GRANTS FOR CURRENT_USER()') as $grant) {
        foreach ($grant as $sql) {
            if (!is_string($sql) || !preg_match('/^GRANT (.+) ON (.+) TO /i', $sql, $m)) {
                continue;
            }
            if (!in_array($m[2], array('*.*', '`' . $db . '`.*'), true)) {
                continue;
            }
            if (stripos($m[1], 'ALL PRIVILEGES') !== false) {
                $all = true;
            } elseif (preg_match('/(?:^|, )TRIGGER(?:, |$)/', $m[1])) {
                $triggerOnly = true;
            }
        }
    }
    if (!$all) {
        return array(
            'ok' => false,
            'trigger_alone_accepted' => false,
            'error' => $triggerOnly
                ? 'TRIGGER alone does not prove event or routine visibility. ALL PRIVILEGES on *.* or on the current database is required.'
                : 'ALL PRIVILEGES on *.* or on the current database is required before an event or routine inventory can be claimed.',
        );
    }
    $showEvents = read_rows('SHOW EVENTS');
    $showProc = read_rows('SHOW PROCEDURE STATUS WHERE Db=DATABASE()');
    $showFunc = read_rows('SHOW FUNCTION STATUS WHERE Db=DATABASE()');
    $nEvents = $wpdb->get_var('SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA=DATABASE()');
    $nProc = $wpdb->get_var("SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE() AND ROUTINE_TYPE='PROCEDURE'");
    $nFunc = $wpdb->get_var("SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE() AND ROUTINE_TYPE='FUNCTION'");
    if ($wpdb->last_error || !is_numeric($nEvents) || !is_numeric($nProc) || !is_numeric($nFunc) || count($showEvents) !== (int) $nEvents || count($showProc) !== (int) $nProc || count($showFunc) !== (int) $nFunc) {
        return array('ok' => false, 'trigger_alone_accepted' => false, 'error' => 'SHOW and information_schema object counts differ, or the counts could not be read. Event and routine visibility failed closed.');
    }
    if ((int) $nEvents !== 0 || (int) $nProc !== 0 || (int) $nFunc !== 0) {
        return array('ok' => false, 'trigger_alone_accepted' => false, 'error' => 'Events or routines are visible. Use a sanctioned full hosting export.');
    }
    return array('ok' => true, 'trigger_alone_accepted' => false, 'error' => '', 'all_privileges' => true);
}

function ec_backup_file_hash(string $path): array {
    $link = is_link($path);
    $ok = is_file($path) && !$link;
    return array(
        'path' => $path,
        'is_link' => $link,
        'readable' => $ok,
        'sha256' => $ok ? hash_file('sha256', $path) : null,
    );
}

if (RELEASE_ENABLED || APPLY_ENABLED) {
    ec_backup_out(array(
        'status' => 'REFUSED',
        'release_enabled' => RELEASE_ENABLED,
        'apply_enabled' => APPLY_ENABLED,
        'backup_started' => false,
        'error' => 'APPLY and RELEASE stay false on this entry. There is no data apply route.',
    ), 409);
}

$missing = ec_backup_missing();
if ($missing) {
    ec_backup_out(array(
        'status' => 'UNCONFIGURED',
        'release_enabled' => false,
        'apply_enabled' => false,
        'backup_enabled' => false,
        'backup_started' => false,
        'job_directory_created' => false,
        'state_lock_created' => false,
        'alias_assessed' => false,
        'missing' => $missing,
        'not_runtime_proof' => ec_backup_not_runtime_proof(),
        'reason' => 'Token, short expiry, runtime ABSPATH, document root, and private base are not all pinned. Panel paths and DNS are not those pins. This response is not a backup.',
    ), 409);
}

$libPath = rtrim(EXTERNAL_PRIVATE_BASE, '/') . '/backup-only-lib.php';
if (is_link($libPath) || !is_file($libPath) || realpath($libPath) !== $libPath) {
    ec_backup_out(array('status' => 'REFUSED', 'error' => 'Backup library is missing, a symlink, or not canonical.', 'library_path' => $libPath, 'library_realpath' => realpath($libPath) ?: null, 'backup_started' => false, 'alias_assessed' => false), 409);
}
$libReal = realpath($libPath);
$libBlocked = array();
foreach (array(EXPECTED_ABSPATH, EXPECTED_DOCROOT, EXPECTED_WWW_DOCROOT) as $root) {
    if ($root !== '' && ec_backup_inside($libReal, $root)) {
        $libBlocked[] = $root;
    }
}
if (!ec_backup_inside($libReal, EXTERNAL_PRIVATE_BASE) || $libBlocked) {
    ec_backup_out(array('status' => 'REFUSED', 'error' => 'Backup library is outside the private base or inside a web root.', 'backup_started' => false, 'alias_assessed' => false), 409);
}
if (!hash_equals(EXPECTED_LIB_SHA256, hash_file('sha256', $libPath))) {
    ec_backup_out(array('status' => 'REFUSED', 'error' => 'Backup library hash mismatch.', 'backup_started' => false, 'alias_assessed' => false), 409);
}
require $libPath;

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');
$token = (string) ($_SERVER['HTTP_X_EC_TOKEN'] ?? '');
if (!hash_equals(TOKEN_SHA, hash('sha256', $token))) {
    http_response_code(404);
    exit;
}
unset($token);
$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$apex = preg_match('/^everythingcarp\.co\.uk(?::443)?$/D', $host) === 1;
$www = preg_match('/^www\.everythingcarp\.co\.uk(?::443)?$/D', $host) === 1;
if (!$apex && !$www) {
    http_response_code(409);
    exit;
}
$step = (string) ($_POST['step'] ?? $_GET['step'] ?? 'check');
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
if (time() > EXPIRES) {
    http_response_code(404);
    exit;
}
if (array_diff(array_keys($_GET), array('step'))) {
    ec_backup_out(array('error' => 'Extra query parameters are not accepted.', 'backup_started' => false), 400);
}
if (!in_array($step, array('check', 'backup'), true)) {
    ec_backup_out(array(
        'error' => 'Unsupported step; no action.',
        'allowed_steps' => array('check', 'backup'),
        'apply_enabled' => false,
        'release_enabled' => false,
        'backup_started' => false,
    ), 400);
}
if ($step === 'backup' && !$apex) {
    ec_backup_out(array(
        'status' => 'REFUSED',
        'error' => 'Backup is accepted only on the apex host. A www request can only run the read-only check.',
        'request_host' => $host,
        'alias_assessed' => false,
        'backup_started' => false,
        'job_directory_created' => false,
        'state_lock_created' => false,
    ), 409);
}

$docRaw = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
$docReal = $docRaw !== '' ? realpath($docRaw) : false;
$runnerReal = realpath(__DIR__);
$loadPath = __DIR__ . '/wp-load.php';
$load = ec_backup_file_hash($loadPath);
$preface = array(
    'request_host' => $host,
    'request_is_apex' => $apex,
    'request_is_www' => $www,
    'alias_assessed' => false,
    'dns_or_redirect_is_not_root_proof' => true,
    'witness_required' => 'Compare two authenticated read-only checks of this same uploaded file, one Host everythingcarp.co.uk and one Host www.everythingcarp.co.uk. Matching canonical ABSPATH and DOCUMENT_ROOT are the witness. This single response is not that comparison.',
    'document_root_raw' => $docRaw,
    'document_root_realpath' => $docReal,
    'runner_directory_realpath' => $runnerReal,
    'wp_load' => $load,
    'runtime_ABSPATH' => null,
    'runtime_ABSPATH_realpath' => null,
    'runtime_ABSPATH_defined_before_wp_load' => defined('ABSPATH'),
    'backup_started' => false,
    'job_directory_created' => false,
    'state_lock_created' => false,
    'backup_enabled' => BACKUP_ENABLED,
    'release_enabled' => false,
    'apply_enabled' => false,
);
if ($load['sha256'] !== EXPECTED_INSTALL_SHA256) {
    $preface['ok'] = false;
    $preface['error'] = 'wp-load.php hash does not match the verified download. It was not loaded.';
    ec_backup_out($preface, 409);
}
if ($runnerReal !== EXPECTED_ABSPATH) {
    $preface['ok'] = false;
    $preface['error'] = 'Runner directory realpath does not match EXPECTED_ABSPATH. wp-load.php was not loaded, so this is not a runtime ABSPATH reading.';
    ec_backup_out($preface, 409);
}
if ($apex && $docReal !== EXPECTED_DOCROOT) {
    $preface['ok'] = false;
    $preface['error'] = 'Apex document-root realpath does not match EXPECTED_DOCROOT. wp-load.php was not loaded.';
    ec_backup_out($preface, 409);
}
if (defined('ABSPATH')) {
    $preface['runtime_ABSPATH'] = ABSPATH;
    $preface['runtime_ABSPATH_realpath'] = realpath(ABSPATH);
    $preface['ok'] = false;
    $preface['error'] = 'ABSPATH was already defined before wp-load.php. The verified source defines it only when it is missing, so this value was not taken from that file.';
    ec_backup_out($preface, 409);
}
if (!defined('DISABLE_WP_CRON')) {
    define('DISABLE_WP_CRON', true);
}
$_COOKIE['ukfd_own'] = '1';
$_SERVER['HTTP_X_UKFD_CHECK'] = '1';
$_SERVER['HTTP_USER_AGENT'] = 'EverythingCarpOfficialReview/1.0 (automated guarded backup check)';
require $loadPath;
global $wpdb;
$wpdb->suppress_errors(true);
$T = $wpdb->prefix . 'geodir_gd_place_detail';

try {
    $report = $preface;
    $report['runtime_ABSPATH'] = defined('ABSPATH') ? ABSPATH : null;
    $report['runtime_ABSPATH_realpath'] = defined('ABSPATH') ? realpath(ABSPATH) : false;
    $report['runtime_ABSPATH_matches_pin'] = $report['runtime_ABSPATH_realpath'] === EXPECTED_ABSPATH;
    $report['runtime_ABSPATH_matches_runner'] = $report['runtime_ABSPATH_realpath'] === $runnerReal;
    $failures = array();
    if (!$report['runtime_ABSPATH_matches_pin'] || !$report['runtime_ABSPATH_matches_runner']) {
        $failures[] = 'Runtime ABSPATH realpath does not match the pin and the runner directory.';
    }
    if (!in_array(strtolower((string) parse_url(home_url('/'), PHP_URL_HOST)), array('everythingcarp.co.uk'), true)) {
        $failures[] = 'home_url host is not everythingcarp.co.uk.';
    }
    $report['theme_version'] = function_exists('wp_get_theme') ? wp_get_theme()->get('Version') : null;
    if ($report['theme_version'] !== EXPECTED_THEME_VERSION) {
        $failures[] = 'Theme version is not the reviewed 1.6.69.2.';
    }
    if (!function_exists('get_stylesheet_directory')) {
        $failures[] = 'Stylesheet directory function is not available; style and functions hashes were not read.';
        $report['style'] = null;
        $report['functions'] = null;
    } else {
        $themeDir = get_stylesheet_directory();
        $report['style'] = ec_backup_file_hash($themeDir . '/style.css');
        $report['functions'] = ec_backup_file_hash($themeDir . '/functions.php');
        if (($report['style']['sha256'] ?? null) !== EXPECTED_STYLE_SHA256) {
            $failures[] = 'style.css hash does not match the downloaded 1.6.69.2 file.';
        }
        if (($report['functions']['sha256'] ?? null) !== EXPECTED_FUNCTIONS_SHA256) {
            $failures[] = 'functions.php hash does not match the downloaded 1.6.69.2 file.';
        }
    }
    $muPath = (defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR : '') . '/mu-plugins/ukfd-iawp-privacy.php';
    $report['mu'] = ec_backup_file_hash($muPath);
    if (($report['mu']['sha256'] ?? null) !== EXPECTED_MU_PLUGIN_SHA256) {
        $failures[] = 'MU plugin is not the reviewed 2.2.1 file.';
    }
    $body = $wpdb->get_var($wpdb->prepare("SELECT post_content FROM {$wpdb->posts} WHERE ID=%d", 897));
    $report['privacy_897_sha256'] = is_string($body) ? hash('sha256', $body) : null;
    if ($report['privacy_897_sha256'] !== EXPECTED_PRIVACY_897_SHA256) {
        $failures[] = 'Privacy 897 content hash does not match the reviewed raw text.';
    }
    $report['private_base'] = array(
        'pinned' => EXTERNAL_PRIVATE_BASE,
        'canonical' => null,
        'mode' => null,
        'owner_uid' => null,
        'owner_proved' => false,
        'library_check' => null,
        'created_by_this_request' => false,
        'chmod_by_this_request' => false,
    );
    $gate = ec_backup_base_gate(EXTERNAL_PRIVATE_BASE);
    $report['private_base']['mode'] = $gate['mode'];
    $report['private_base']['mode_exact_0700'] = $gate['mode_exact_0700'];
    $report['private_base']['owner_uid'] = $gate['owner_uid'];
    $report['private_base']['effective_uid'] = $gate['effective_uid'];
    $report['private_base']['owner_matches_effective_uid'] = $gate['owner_matches_effective_uid'];
    $report['private_base']['owner_proved'] = $gate['mode_exact_0700'] && $gate['owner_matches_effective_uid'];
    if ($gate['error'] !== null) {
        $failures[] = $gate['error'];
        $report['private_base']['library_check'] = 'not run; exact 0700 and effective-owner gate failed';
    } elseif ($docReal === EXPECTED_DOCROOT) {
        try {
            $base = safe_external_directory(EXTERNAL_PRIVATE_BASE);
            $report['private_base']['canonical'] = $base;
            $report['private_base']['library_check'] = 'passed';
        } catch (Throwable $e) {
            $report['private_base']['library_check'] = $e->getMessage();
            $failures[] = 'Private base failed the reviewed canonical nonsymlink check.';
        }
    } elseif (is_dir(EXTERNAL_PRIVATE_BASE) && !is_link(EXTERNAL_PRIVATE_BASE)) {
        $maybe = realpath(EXTERNAL_PRIVATE_BASE);
        if ($maybe === rtrim(EXTERNAL_PRIVATE_BASE, '/')) {
            $report['private_base']['canonical'] = $maybe;
            $report['private_base']['mode'] = substr(sprintf('%o', fileperms($maybe) & 0777), -4);
            $report['private_base']['owner_uid'] = fileowner($maybe);
        }
        $report['private_base']['library_check'] = 'not run; this request document root is not EXPECTED_DOCROOT';
    } else {
        $report['private_base']['library_check'] = 'not run; this request document root is not EXPECTED_DOCROOT';
    }
    $roots = array(EXPECTED_DOCROOT, EXPECTED_ABSPATH);
    if (ec_canonical_dir(EXPECTED_WWW_DOCROOT) !== false) {
        $roots[] = EXPECTED_WWW_DOCROOT;
    }
    if (ec_canonical_dir(EXPECTED_WWW_RUNNER) !== false) {
        $roots[] = EXPECTED_WWW_RUNNER;
    }
    if (is_string($docReal) && $docReal !== '') {
        $roots[] = $docReal;
    }
    $inside = array();
    $baseReal = $report['private_base']['canonical'];
    if (is_string($baseReal)) {
        foreach (array_unique($roots) as $root) {
            if (ec_backup_inside($baseReal, $root)) {
                $inside[] = $root;
            }
        }
    }
    $report['private_base_inside_webroots'] = $inside;
    $report['www_docroot_pin'] = EXPECTED_WWW_DOCROOT;
    $report['www_docroot_pin_matches_observed'] = EXPECTED_WWW_DOCROOT !== '' && $docReal === EXPECTED_WWW_DOCROOT;
    $report['private_base_outside_every_pinned_webroot'] = is_string($baseReal) && $inside === array() && ec_canonical_dir(EXPECTED_WWW_DOCROOT) !== false && ec_canonical_dir(EXPECTED_WWW_RUNNER) !== false;
    if ($inside) {
        $failures[] = 'Private base is inside a pinned or observed web root.';
    }
    if ($www && EXPECTED_WWW_DOCROOT !== '' && $docReal !== EXPECTED_WWW_DOCROOT) {
        $failures[] = 'Observed www document root does not match EXPECTED_WWW_DOCROOT.';
    }
    $job = rtrim(EXTERNAL_PRIVATE_BASE, '/') . '/' . PRIVATE_JOB_DIRNAME;
    $report['job_directory_exists_before_backup'] = is_dir($job) && !is_link($job);
    $report['marker_exists'] = is_file($job . '/one-invocation.marker') && !is_link($job . '/one-invocation.marker');
    if (is_link($job)) {
        $failures[] = 'Private job path is a symlink.';
    }
    $catalog = array('names' => array(), 'non_base' => array(), 'sha256' => null, 'matches_expected' => false, 'engines_innodb' => null, 'other_objects' => null);
    try {
        $tables = read_rows('SHOW FULL TABLES');
        foreach ($tables as $row) {
            $values = array_values($row);
            if (($values[1] ?? '') !== 'BASE TABLE') {
                $catalog['non_base'][] = $values[0];
            } else {
                $catalog['names'][] = $values[0];
            }
        }
        sort($catalog['names'], SORT_STRING);
        $catalog['sha256'] = hash('sha256', json_encode($catalog['names'], JSON_THROW_ON_ERROR));
        $catalog['matches_expected'] = $catalog['non_base'] === array()
            && $catalog['names'] === ec_expected_base_tables()
            && hash_equals(ec_expected_table_names_sha256(), $catalog['sha256']);
        $engineOk = true;
        foreach ($catalog['names'] as $name) {
            $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $name));
            if ($wpdb->last_error || strtolower((string) $engine) !== 'innodb') {
                $engineOk = false;
            }
        }
        $catalog['engines_innodb'] = $engineOk;
        $others = false;
        foreach (array('SHOW EVENTS', 'SHOW PROCEDURE STATUS WHERE Db=DATABASE()', 'SHOW FUNCTION STATUS WHERE Db=DATABASE()') as $query) {
            if (read_rows($query)) {
                $others = true;
            }
        }
        $catalog['other_objects'] = $others;
        if (!$catalog['matches_expected'] || !$engineOk) {
            $failures[] = 'Live catalog is not the reviewed 61 InnoDB base tables with no views.';
        }
        $visibility = ec_backup_object_visibility();
        $report['object_visibility'] = $visibility;
        $catalog['other_objects_claimed'] = $visibility['ok'] === true;
        if (!$visibility['ok']) {
            $failures[] = $visibility['error'];
        } else {
            target_object_guard();
            $report['grant_guard'] = array('ok' => true, 'error' => '', 'trigger_alone_accepted' => false);
        }
    } catch (Throwable $e) {
        $report['grant_guard'] = array('ok' => false, 'error' => $e->getMessage());
        $failures[] = $e->getMessage();
    }
    $apexId = ec_observation_id('apex', EXPECTED_DOCROOT, EXPECTED_ABSPATH, EXPECTED_INSTALL_SHA256);
    $wwwId = ec_observation_id('www', EXPECTED_WWW_DOCROOT, EXPECTED_WWW_RUNNER, EXPECTED_INSTALL_SHA256);
    $givenApex = (string) ($_POST['apex_observation_id'] ?? '');
    $givenWww = (string) ($_POST['www_observation_id'] ?? '');
    $wwwDir = ec_canonical_dir(EXPECTED_WWW_DOCROOT);
    $wwwRunner = ec_canonical_dir(EXPECTED_WWW_RUNNER);
    $binding = $givenApex !== '' && $givenWww !== '' && hash_equals($apexId, $givenApex) && hash_equals($wwwId, $givenWww) && $wwwDir !== false && $wwwRunner !== false;
    $report['two_host_phase0_binding'] = $binding;
    $report['www_http_observed_by_this_process'] = false;
    $report['nonempty_www_constant_is_not_a_witness'] = true;
    $report['wordpress_loaded'] = true;
    $report['globally_read_only'] = false;
    $report['explicit_backup_or_data_sql_writes'] = false;
    if (!$binding) {
        $failures[] = 'Two-host phase-0 observation binding is missing or does not match the apex and www realpaths. A nonempty www constant is not that witness.';
    }
    if ($www && $docReal !== EXPECTED_WWW_DOCROOT) {
        $failures[] = 'This www request document root does not match the www phase-0 realpath.';
    }
    if ($apex && $docReal !== EXPECTED_DOCROOT) {
        $failures[] = 'This apex request document root does not match the apex phase-0 realpath.';
    }
    $report['catalog'] = $catalog;
    $report['failures'] = $failures;
    $report['ok'] = $failures === array();
    if ($step === 'check') {
        if ($www) {
            $report['status'] = 'WWW_WORDPRESS_CHECK_NOT_ASSESSED';
            $report['ok'] = false;
            $report['note'] = 'WordPress was loaded for this www request. That is not a global read-only claim and it does not assess the alias. Use the phase-0 probe for the metadata witness.';
            ec_backup_out($report, 409);
        }
        $report['status'] = $report['ok'] ? 'CHECK_WORDPRESS_LOADED_NOT_GLOBALLY_READONLY' : 'CHECK_FAILED';
        $report['note'] = 'WordPress was loaded. Plugins, object cache, and transients may write. No backup gzip or data-apply SQL was requested by this step. alias_assessed stays false.';
        ec_backup_out($report, $report['ok'] ? 200 : 409);
    }
    if (!$report['ok'] || $binding !== true || $report['private_base_outside_every_pinned_webroot'] !== true) {
        $report['status'] = 'BACKUP_REFUSED';
        $report['error'] = 'Backup was not started. The WordPress check failed, the two phase-0 observation ids do not match, or the private base is not outside both witnessed roots.';
        ec_backup_out($report, 409);
    }
    if (BACKUP_ENABLED !== true) {
        ec_backup_out(array(
            'status' => 'BACKUP_DISABLED',
            'error' => 'BACKUP_ENABLED is false. A passing check does not start a backup.',
            'backup_started' => false,
            'job_directory_created' => false,
            'state_lock_created' => false,
            'alias_assessed' => false,
            'release_enabled' => false,
            'apply_enabled' => false,
        ), 409);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || (string) ($_POST['backup'] ?? '') !== '1') {
        ec_backup_out(array(
            'status' => 'BACKUP_NOT_STARTED',
            'backup_started' => false,
            'apply_enabled' => false,
            'release_enabled' => false,
            'alias_assessed' => false,
        ), 409);
    }
    $receipt = full_backup_fixture_testable();
    $receipt['alias_assessed'] = false;
    $receipt['release_enabled'] = false;
    $receipt['apply_allowed'] = false;
    ec_backup_out($receipt, 200);
} catch (Throwable $e) {
    if (isset($wpdb) && is_object($wpdb)) {
        $wpdb->query('ROLLBACK');
    }
    ec_backup_out(array(
        'error' => $e->getMessage(),
        'request_step' => $step,
        'request_host' => $host,
        'backup_started' => false,
        'alias_assessed' => false,
        'release_enabled' => false,
        'apply_enabled' => false,
        'no_retry' => true,
    ), 409);
}
