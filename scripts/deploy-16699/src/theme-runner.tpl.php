<?php
/**
 * ONE-TIME THEME RUNNER: ukfd-child 1.6.69.8 -> 1.6.69.9 (mobile speed pass; location prune made report-only) + restore of 4
 * wp_geodir_post_locations rows (3472, 3517, 3518, 3519) exactly as in the 13 Nov 12:14 backup.
 * Theme files, plus one guarded data step: locrestore inserts each of the 4 rows only if neither its id nor the same town exists.
 * The mu-plugin is checked, never written.
 * Auth: header X-EC-Deploy-Token (sha256 pinned). Wrong/missing token = 404. Expires {{EXPIRES_GMT}}.
 * Steps: check (GET) | deploy, verify, locrestore (dry run), locrestore&apply=1 (after deploy), locundo, rollback (POST)
 *        | cleanup (POST: deletes this file and the private zip).
 * Build: {{BUILD_LABEL}}
 */
declare(strict_types=1);
ini_set('display_errors', '0');
@set_time_limit(300);

const DEPLOY_ENABLED = {{ENABLED}};
const TOKEN_SHA = '{{TOKEN_SHA}}';
const EXPIRES = {{EXPIRES}};
const EXPECTED_REQUEST_HOST = '{{HOST}}';
const EXPECTED_ABSPATH = '{{ABSPATH}}';
const EXPECTED_DOCROOT = '{{DOCROOT}}';
const EXPECTED_INSTALL_SHA256 = '{{WPLOAD_SHA}}';
const EXTERNAL_PRIVATE_BASE = '{{PRIVATE_BASE}}';
const JOB_DIR = '{{JOB_DIR}}';
const ZIP_FILE = '{{ZIP_FILE}}';
const ZIP_SHA256 = '{{ZIP_SHA}}';
const THEME = 'ukfd-child';
const EXPECTED_LIVE_THEME = '1.6.69.8';
const TARGET_THEME = '1.6.69.9';
const MU_PLUGIN = 'ukfd-iawp-privacy.php';
const MU_PLUGIN_SHA256 = 'f66eed88d70574d2d77462c7f9b8365070f8f77cbee43ab5db7121e726d8d882';
const BACKUP_FILE = '{{BACKUP_FILE}}';
const BACKUP_SHA256 = '{{BACKUP_SHA}}';
const BACKUP_BYTES = {{BACKUP_BYTES}};
const BACKUP_TABLES = {{BACKUP_TABLES}};
const BACKUP_ROWS = {{BACKUP_ROWS}};
const BACKUP_NAMES_SHA256 = '{{BACKUP_NAMES_SHA}}';
const BACKUP_EXPORT_GMT = '{{BACKUP_EXPORT_GMT}}';
const BACKUP_DATABASE = 'dbs16213252';
const BACKUP_MAX_AGE_S = {{BACKUP_MAX_AGE_S}};
const MANIFEST_OLD_SHA = '{{MANIFEST_OLD_SHA}}';
const MANIFEST_OLD_B64 = '{{MANIFEST_OLD_B64}}';
const MANIFEST_NEW_SHA = '{{MANIFEST_NEW_SHA}}';
const MANIFEST_NEW_B64 = '{{MANIFEST_NEW_B64}}';

$tok = $_SERVER['HTTP_X_EC_DEPLOY_TOKEN'] ?? '';
if (!is_string($tok) || $tok === '' || !hash_equals(TOKEN_SHA, hash('sha256', $tok))) { http_response_code(404); exit; }
unset($tok);
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

/*@@COMMON@@*/
/*@@PMA@@*/

ec_install_guard();
$method = (string) ($_SERVER['REQUEST_METHOD'] ?? '');
$step = (string) ($_GET['step'] ?? '');
$apply = (string) ($_GET['apply'] ?? '') === '1';
if (array_diff(array_keys($_GET), array('step', 'apply')) || !in_array($step, array('check', 'deploy', 'verify', 'locrestore', 'locundo', 'rollback', 'cleanup'), true)
    || (isset($_GET['apply']) && ($step !== 'locrestore' || !$apply))) { ec_fail('BAD_REQUEST', 400); }
if (($step === 'check') !== ($method === 'GET')) { ec_fail('METHOD_NOT_ALLOWED', 405); }


function rn_manifest(string $b64, string $sha): array {
    $raw = base64_decode($b64, true);
    if ($raw === false || !hash_equals($sha, hash('sha256', $raw))) { throw new RuntimeException('Embedded manifest hash mismatch.'); }
    $m = json_decode($raw, true);
    if (!is_array($m) || count($m) < 50) { throw new RuntimeException('Embedded manifest invalid.'); }
    return $m;
}
function rn_themes(): string { return EXPECTED_ABSPATH . '/wp-content/themes'; }
function rn_version(string $dir): string {
    $h = @file_get_contents($dir . '/style.css', false, null, 0, 4096);
    return ($h !== false && preg_match('/^[ \t\/*#@]*Version:\s*(\S+)/mi', $h, $m)) ? $m[1] : '';
}
/* Compare a directory to a manifest {relpath: sha256}. */
function rn_compare(string $dir, array $man): array {
    $seen = array(); $bad = array(); $extra = array();
    if (!is_dir($dir) || is_link($dir)) { return array('ok' => false, 'missing' => array_keys($man), 'modified' => array(), 'extra' => array(), 'symlinks' => array()); }
    $links = array();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $f) {
        $rel = substr($f->getPathname(), strlen($dir) + 1);
        if ($f->isLink()) { $links[] = $rel; continue; }
        if (!$f->isFile()) { continue; }
        if (!isset($man[$rel])) { $extra[] = $rel; continue; }
        $seen[$rel] = true;
        if (!hash_equals($man[$rel], (string) hash_file('sha256', $f->getPathname()))) { $bad[] = $rel; }
    }
    $missing = array_values(array_diff(array_keys($man), array_keys($seen)));
    sort($extra);
    return array('ok' => !$missing && !$bad && !$links, 'files' => count($seen), 'missing' => $missing, 'modified' => $bad, 'extra' => $extra, 'symlinks' => $links);
}
function rn_mu_ok(): bool {
    $f = EXPECTED_ABSPATH . '/wp-content/mu-plugins/' . MU_PLUGIN;
    return is_file($f) && !is_link($f) && hash_equals(MU_PLUGIN_SHA256, (string) hash_file('sha256', $f));
}
function rn_zip(): string {
    $z = ec_private_path(ZIP_FILE, false);
    if (!hash_equals(ZIP_SHA256, (string) hash_file('sha256', $z))) { throw new RuntimeException('Zip sha256 mismatch.'); }
    return $z;
}
function rn_opcache(string $dir): int {
    if (!function_exists('opcache_invalidate')) { return -1; }
    $n = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) { if ($f->isFile() && substr($f->getFilename(), -4) === '.php' && @opcache_invalidate($f->getPathname(), true)) { $n++; } }
    return $n;
}
/* Extract only ukfd-child/* from the pinned zip into $dest and prove it equals the target manifest. */
function rn_extract(string $zipPath, string $dest, array $man): array {
    if (!class_exists('ZipArchive')) { throw new RuntimeException('ZipArchive unavailable.'); }
    $z = new ZipArchive();
    if ($z->open($zipPath) !== true) { throw new RuntimeException('Zip open failed.'); }
    if (file_exists($dest) || !mkdir($dest, 0755)) { $z->close(); throw new RuntimeException('Staging dir exists or mkdir failed.'); }
    $files = 0; $muSeen = false;
    for ($i = 0; $i < $z->numFiles; $i++) {
        $name = (string) $z->getNameIndex($i);
        if ($z->getExternalAttributesIndex($i, $os, $attr) && $os === ZipArchive::OPSYS_UNIX && ((($attr >> 16) & 0170000) === 0120000)) {
            throw new RuntimeException('Zip contains a symlink: ' . $name);
        }
        if ($name === 'mu-plugins/' . MU_PLUGIN) {
            if (!hash_equals(MU_PLUGIN_SHA256, hash('sha256', (string) $z->getFromIndex($i)))) { throw new RuntimeException('Zip mu-plugin differs from the live-pinned 2.2.1 file.'); }
            $muSeen = true; continue;
        }
        if ($name === 'mu-plugins/') { continue; }
        if (strpos($name, THEME . '/') !== 0 || strpos($name, "\0") !== false || preg_match('#(?:^|/)\.\.?(?:/|$)|\\\\#', $name) || !preg_match('#^[A-Za-z0-9._/ -]+$#', $name)) {
            throw new RuntimeException('Unexpected zip entry: ' . $name);
        }
        $rel = substr($name, strlen(THEME) + 1);
        if ($rel === '' ) { continue; }
        $target = $dest . '/' . rtrim($rel, '/');
        if (substr($name, -1) === '/') { if (!is_dir($target) && !mkdir($target, 0755, true)) { throw new RuntimeException('mkdir failed'); } continue; }
        if (!isset($man[$rel])) { throw new RuntimeException('Zip file not in target manifest: ' . $rel); }
        $data = $z->getFromIndex($i);
        if ($data === false || !hash_equals($man[$rel], hash('sha256', $data))) { throw new RuntimeException('Zip file hash differs from manifest: ' . $rel); }
        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0755, true)) { throw new RuntimeException('mkdir failed'); }
        if (file_put_contents($target, $data) !== strlen($data)) { throw new RuntimeException('write failed: ' . $rel); }
        chmod($target, 0644);
        $files++;
    }
    $z->close();
    if (!$muSeen) { throw new RuntimeException('Zip mu-plugin entry missing.'); }
    $cmp = rn_compare($dest, $man);
    if (!$cmp['ok'] || $cmp['extra']) { throw new RuntimeException('Staged theme does not equal the target manifest.'); }
    return array('files' => $files);
}
function rn_rmtree(string $d): void {
    if (!is_dir($d) || is_link($d) || strpos($d, rn_themes() . '/.ukfd-child-stage-') !== 0) { return; }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) { $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname()); }
    rmdir($d);
}
function rn_state(array $old, array $new): array {
    $live = rn_themes() . '/' . THEME;
    $v = rn_version($live);
    $s = array('live_version' => $v, 'mu_plugin_2_2_1_unchanged' => rn_mu_ok(), 'live_is_symlink' => is_link($live));
    if ($v === EXPECTED_LIVE_THEME) { $s['compare_vs_expected'] = rn_compare($live, $old); }
    if ($v === TARGET_THEME) { $s['compare_vs_target'] = rn_compare($live, $new); }
    return $s;
}

/* 13 Nov 2026: the 4 town rows exactly as in dbs16213252-20261113-121423.sql.gz (sha c5d668fd...). */
const LOC_ROWS = array(
    array('location_id' => 3472, 'country' => 'Wales', 'region' => 'Denbighshire', 'city' => 'Denbigh', 'country_slug' => 'wales', 'region_slug' => 'denbighshire', 'city_slug' => 'denbigh', 'latitude' => '53.154539', 'longitude' => '-3.408318', 'is_default' => 0),
    array('location_id' => 3517, 'country' => 'Wales', 'region' => 'Merthyr Tydfil', 'city' => 'Merthyr Tydfil', 'country_slug' => 'wales', 'region_slug' => 'merthyr-tydfil', 'city_slug' => 'merthyr-tydfil-1', 'latitude' => '51.799227', 'longitude' => '-3.442369', 'is_default' => 0),
    array('location_id' => 3518, 'country' => 'Wales', 'region' => 'Newport', 'city' => 'Risca', 'country_slug' => 'wales', 'region_slug' => 'newport-1', 'city_slug' => 'risca', 'latitude' => '51.617880', 'longitude' => '-3.075650', 'is_default' => 0),
    array('location_id' => 3519, 'country' => 'Wales', 'region' => 'Newport', 'city' => 'Newport', 'country_slug' => 'wales', 'region_slug' => 'newport-1', 'city_slug' => 'newport-2', 'latitude' => '51.596246', 'longitude' => '-3.036006', 'is_default' => 0),
);
const LOC_EXPECT_BEFORE = 826;
const LOC_EXPECT_AFTER = 830;
const LOC_PURGE_PATHS = array('/location/wales/denbighshire/denbigh/', '/location/wales/merthyr-tydfil/merthyr-tydfil-1/', '/location/wales/newport-1/risca/',
    '/location/wales/newport-1/newport-2/', '/location/wales/denbighshire/', '/location/wales/merthyr-tydfil/', '/location/wales/newport-1/', '/location/wales/',
    '/places/llwyn-on-reservoir/', '/places/pant-yr-eos-reservoir/', '/places/llyn-crud-y-gwynt/', '/places/llyn-clywedog-saron/', '/places/newport-reservoirs-fly-fishing-association-ynys-y-fro-reservoirs/');
function rn_wp(): void {
    if (!defined('DISABLE_WP_CRON')) { define('DISABLE_WP_CRON', true); }
    require_once EXPECTED_ABSPATH . '/wp-load.php';
}
function rn_loc_table(): string { global $wpdb; return $wpdb->prefix . 'geodir_post_locations'; }
function rn_loc_row(int $id): ?array {
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT location_id, country, region, city, country_slug, region_slug, city_slug, latitude, longitude, is_default FROM `' . rn_loc_table() . '` WHERE location_id = %d', $id), ARRAY_A);
    return $r ?: null;
}
function rn_loc_same(array $a, array $b): bool {
    foreach ($b as $k => $v) { if ((string) ($a[$k] ?? "\0") !== (string) $v) { return false; } }
    return true;
}
function rn_loc_plan(): array {
    global $wpdb;
    $t = rn_loc_table();
    $plan = array('table' => $t, 'count' => (int) $wpdb->get_var("SELECT COUNT(*) FROM `$t`"), 'rows' => array());
    foreach (LOC_ROWS as $row) {
        $byId = rn_loc_row((int) $row['location_id']);
        $town = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `$t` WHERE country = %s AND region = %s AND city = %s", $row['country'], $row['region'], $row['city']));
        $venues = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM `{$wpdb->prefix}geodir_gd_place_detail` d WHERE d.country = %s AND d.region = %s AND d.city = %s AND d.post_id IN (SELECT ID FROM `{$wpdb->posts}` WHERE post_type = 'gd_place' AND post_status = 'publish')", $row['country'], $row['region'], $row['city']));
        $plan['rows'][] = array('location_id' => $row['location_id'], 'town' => $row['city'] . ', ' . $row['region'], 'id_exists' => $byId !== null,
            'id_row_equal' => $byId !== null && rn_loc_same($byId, $row), 'same_town_rows' => $town, 'published_venues' => $venues,
            'action' => ($byId === null && $town === 0) ? ($venues > 0 ? 'insert' : 'hold: no published venue') : ($byId !== null && rn_loc_same($byId, $row) ? 'already present (equal)' : 'hold: conflict'));
    }
    return $plan;
}
function rn_purge(): array {
    $out = array();
    if (function_exists('wpsc_delete_url_cache')) {
        foreach (LOC_PURGE_PATHS as $p) { $out[$p] = (bool) wpsc_delete_url_cache(home_url($p)); }
    }
    if (function_exists('wp_cache_clear_cache')) { wp_cache_clear_cache(); $out['_all'] = 'wp_cache_clear_cache called'; }
    return $out;
}

if ($step === 'cleanup') {
    $zipGone = 'kept (only the enabled build deletes it, after a journaled deploy to ' . TARGET_THEME . ')';
    try {
        $deployed = DEPLOY_ENABLED && is_file(ec_job_dir() . '/theme-deploy-journal.json') && rn_version(EXPECTED_ABSPATH . '/wp-content/themes/' . THEME) === TARGET_THEME;
        if ($deployed) {
            $z = ec_private_path(ZIP_FILE, false);
            $zipGone = hash_equals(ZIP_SHA256, (string) hash_file('sha256', $z)) ? unlink($z) : 'zip hash differs: left in place';
        }
    } catch (Throwable $e) { $zipGone = 'not deleted: ' . $e->getMessage(); }
    if (function_exists('opcache_invalidate')) { @opcache_invalidate(__FILE__, true); }
    $ok = unlink(__FILE__);
    clearstatcache(true, __FILE__);
    ec_out(array('ok' => $ok, 'step' => 'cleanup', 'runner_deleted' => $ok && !file_exists(__FILE__), 'private_zip_deleted' => $zipGone,
        'kept' => 'theme backup folder, job journal, phpMyAdmin backup', 'next' => 'confirm runner URL returns 404'));
}
if (time() > EXPIRES) { http_response_code(404); exit; }

try {
    $old = rn_manifest(MANIFEST_OLD_B64, MANIFEST_OLD_SHA);
    $new = rn_manifest(MANIFEST_NEW_B64, MANIFEST_NEW_SHA);
    $live = rn_themes() . '/' . THEME;

    if ($step === 'check') {
        $r = array('ok' => false, 'step' => 'check', 'deploy_enabled' => DEPLOY_ENABLED, 'expires_utc' => gmdate('c', EXPIRES), 'changed' => false);
        $r['state'] = rn_state($old, $new);
        try { rn_zip(); $r['zip_sha256_ok'] = true; } catch (Throwable $e) { $r['zip_sha256_ok'] = false; $r['zip_error'] = $e->getMessage(); }
        try { $r['backup'] = ec_backup_gate(); } catch (Throwable $e) { $r['backup'] = array('ok' => false, 'error' => $e->getMessage()); }
        try { ec_job_dir(); $r['job_dir_ok'] = true; } catch (Throwable $e) { $r['job_dir_ok'] = false; $r['job_dir_error'] = $e->getMessage(); }
        $cmp = $r['state']['compare_vs_expected'] ?? array('ok' => false, 'extra' => array());
        $r['ready_to_deploy'] = $r['state']['live_version'] === EXPECTED_LIVE_THEME && $cmp['ok'] && !$cmp['extra'] && $r['state']['mu_plugin_2_2_1_unchanged']
            && !$r['state']['live_is_symlink'] && $r['zip_sha256_ok'] && !empty($r['backup']['ok']) && $r['job_dir_ok'] && DEPLOY_ENABLED;
        $r['ok'] = true;
        ec_out($r);
    }

    if (!DEPLOY_ENABLED) { ec_fail('DEPLOY_DISABLED_BUILD', 409, array('step' => $step)); }
    $lock = ec_lock();

    if ($step === 'deploy') {
        if (is_file(ec_job_dir() . '/theme-deploy-journal.json')) { ec_fail('ALREADY_DEPLOYED_ONCE (journal exists); use verify or rollback'); }
        $bk = ec_backup_gate();
        $st = rn_state($old, $new);
        $cmp = $st['compare_vs_expected'] ?? null;
        if ($st['live_version'] !== EXPECTED_LIVE_THEME || !$cmp || !$cmp['ok'] || $cmp['extra'] || !$st['mu_plugin_2_2_1_unchanged'] || $st['live_is_symlink']) {
            ec_fail('LIVE_THEME_NOT_EXACT_1_6_69_8', 409, array('state' => $st));
        }
        $zip = rn_zip();
        $stamp = gmdate('Ymd-His');
        $stage = rn_themes() . '/.ukfd-child-stage-' . $stamp;
        $bak = rn_themes() . '/' . THEME . '-bak-' . $stamp . '-pre16699';
        if (file_exists($bak)) { ec_fail('BACKUP_NAME_EXISTS'); }
        try { $ex = rn_extract($zip, $stage, $new); } catch (Throwable $e) { rn_rmtree($stage); throw $e; }
        if (!rename($live, $bak)) { rn_rmtree($stage); ec_fail('RENAME_LIVE_TO_BAK_FAILED'); }
        if (!rename($stage, $live)) {
            $back = rename($bak, $live);
            rn_rmtree($stage);
            ec_fail('RENAME_STAGE_TO_LIVE_FAILED', 500, array('restored_old_theme' => $back, 'changed' => !$back));
        }
        $inv = rn_opcache($live);
        $j = array('deployed_utc' => gmdate('c'), 'from' => EXPECTED_LIVE_THEME, 'to' => TARGET_THEME, 'backup_dir' => basename($bak),
            'zip_sha256' => ZIP_SHA256, 'manifest_old' => MANIFEST_OLD_SHA, 'manifest_new' => MANIFEST_NEW_SHA, 'db_backup' => $bk);
        $jw = ec_job_write('theme-deploy-journal.json', json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        ec_out(array('ok' => true, 'step' => 'deploy', 'changed' => true, 'live_version' => rn_version($live), 'backup_dir' => basename($bak),
            'files' => $ex['files'], 'opcache_invalidated' => $inv, 'journal' => $jw, 'next' => 'POST step=verify'));
    }

    if ($step === 'verify') {
        $st = rn_state($old, $new);
        $cache = 'not loaded';
        if ($st['live_version'] === TARGET_THEME) {
            if (!defined('DISABLE_WP_CRON')) { define('DISABLE_WP_CRON', true); }
            require EXPECTED_ABSPATH . '/wp-load.php';
            $active = get_stylesheet();
            if (function_exists('wp_cache_clear_cache')) { wp_cache_clear_cache(); $cache = 'wp_cache_clear_cache called'; } else { $cache = 'WP Super Cache not active'; }
            $st['active_stylesheet'] = $active;
            $st['ukfd_tips_on'] = get_option('ukfd_tips_on', '(absent)');
            $st['ukfd_il_on'] = function_exists('ukfd_il_on') ? ukfd_il_on() : null;
            $st['ukfd_ver_const'] = defined('UKFD_VER') ? UKFD_VER : null;
            $st['prune_report_only'] = function_exists('ukfd_location_prune_candidates');
            if ($st['prune_report_only']) { $st['prune_candidates'] = array_map(function ($l) { return (int) $l->location_id; }, ukfd_location_prune_candidates()); }
            $st['location_plan'] = rn_loc_plan();
        }
        $c = $st['compare_vs_target'] ?? array('ok' => false, 'extra' => array());
        ec_out(array('ok' => true, 'step' => 'verify', 'changed' => false, 'verified' => $st['live_version'] === TARGET_THEME && $c['ok'] && !$c['extra'] && $st['mu_plugin_2_2_1_unchanged'],
            'state' => $st, 'page_cache' => $cache));
    }

    if ($step === 'locrestore') {
        rn_wp();
        global $wpdb;
        $plan = rn_loc_plan();
        $themeOk = rn_version($live) === TARGET_THEME && function_exists('ukfd_location_prune_candidates');
        $ins = array_values(array_filter($plan['rows'], function ($r) { return $r['action'] === 'insert'; }));
        $holds = array_values(array_filter($plan['rows'], function ($r) { return strpos($r['action'], 'hold') === 0; }));
        if (!$apply) {
            ec_out(array('ok' => true, 'step' => 'locrestore', 'dry_run' => true, 'changed' => false, 'theme_is_target' => $themeOk, 'plan' => $plan,
                'would_insert' => count($ins), 'holds' => $holds, 'next' => $themeOk ? 'POST step=locrestore&apply=1' : 'deploy and verify the theme first'));
        }
        if (!$themeOk) { ec_fail('THEME_NOT_1_6_69_9: deploy first so the report-only prune is live before restoring', 409); }
        if (is_file(ec_job_dir() . '/locrestore-journal.json')) { ec_fail('LOCRESTORE_ALREADY_RUN (journal exists)'); }
        if ($holds) { ec_fail('LOCRESTORE_HOLD', 409, array('holds' => $holds)); }
        if ($ins && $plan['count'] !== LOC_EXPECT_BEFORE) { ec_fail('LOC_COUNT_NOT_' . LOC_EXPECT_BEFORE, 409, array('count' => $plan['count'])); }
        $bk = ec_backup_gate();
        $pre = ec_job_write('locrestore-pending.json', json_encode(array('utc' => gmdate('c'), 'plan' => $plan, 'db_backup' => $bk), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $done = array();
        foreach (LOC_ROWS as $row) {
            $p = null; foreach ($plan['rows'] as $x) { if ($x['location_id'] === $row['location_id']) { $p = $x; } }
            if (!$p || $p['action'] !== 'insert') { continue; }
            if (rn_loc_row((int) $row['location_id']) !== null) { ec_fail('RACE: id appeared', 409, array('inserted_so_far' => $done)); }
            if (false === $wpdb->insert(rn_loc_table(), $row, array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d'))) { ec_fail('INSERT_FAILED ' . $row['location_id'] . ': ' . $wpdb->last_error, 500, array('inserted_so_far' => $done)); }
            $got = rn_loc_row((int) $row['location_id']);
            $done[] = array('location_id' => $row['location_id'], 'equal_after_insert' => $got !== null && rn_loc_same($got, $row));
        }
        if (function_exists('wp_cache_flush_group')) { wp_cache_flush_group('gd_post_save_location'); }
        $after = rn_loc_plan();
        $purge = rn_purge();
        $okAll = $after['count'] === LOC_EXPECT_AFTER && !array_filter($after['rows'], function ($r) { return $r['action'] !== 'already present (equal)'; });
        $jw = ec_job_write('locrestore-journal.json', json_encode(array('utc' => gmdate('c'), 'inserted' => $done, 'count_after' => $after['count'], 'pending' => $pre, 'purge' => $purge), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        ec_out(array('ok' => $okAll, 'step' => 'locrestore', 'changed' => (bool) $done, 'inserted' => $done, 'count_after' => $after['count'], 'verified' => $okAll,
            'plan_after' => $after, 'purge' => $purge, 'journal' => $jw, 'next' => 'typed live verify: 830 rows, town pages 200; then cleanup'));
    }

    if ($step === 'locundo') {
        rn_wp();
        global $wpdb;
        $j = json_decode(ec_job_read('locrestore-journal.json'), true);
        if (!is_array($j) || empty($j['inserted'])) { ec_fail('NOTHING_TO_UNDO'); }
        $removed = array();
        foreach ($j['inserted'] as $x) {
            $row = null; foreach (LOC_ROWS as $r) { if ($r['location_id'] === $x['location_id']) { $row = $r; } }
            $got = $row ? rn_loc_row((int) $row['location_id']) : null;
            if ($row && $got && rn_loc_same($got, $row)) { $removed[$row['location_id']] = (bool) $wpdb->delete(rn_loc_table(), array('location_id' => (int) $row['location_id']), array('%d')); }
            else { $removed[(string) $x['location_id']] = 'left: changed or absent'; }
        }
        $purge = rn_purge();
        $jw = ec_job_write('locundo-' . gmdate('Ymd-His') . '.json', json_encode(array('utc' => gmdate('c'), 'removed' => $removed)));
        ec_out(array('ok' => true, 'step' => 'locundo', 'changed' => true, 'removed' => $removed, 'purge' => $purge, 'journal' => $jw));
    }

    if ($step === 'rollback') {
        $j = json_decode(ec_job_read('theme-deploy-journal.json'), true);
        $bak = rn_themes() . '/' . (string) ($j['backup_dir'] ?? '');
        if (!is_array($j) || !preg_match('/^ukfd-child-bak-\d{8}-\d{6}-pre16699$/D', (string) $j['backup_dir']) || !is_dir($bak) || is_link($bak) || rn_version($bak) !== EXPECTED_LIVE_THEME) {
            ec_fail('ROLLBACK_SOURCE_INVALID');
        }
        $failed = rn_themes() . '/' . THEME . '-failed16699-' . gmdate('Ymd-His');
        if (!rename($live, $failed)) { ec_fail('RENAME_LIVE_ASIDE_FAILED'); }
        if (!rename($bak, $live)) { $back = rename($failed, $live); ec_fail('RESTORE_FAILED', 500, array('reverted_to_1_6_69_8' => $back)); }
        $inv = rn_opcache($live);
        $jw = ec_job_write('theme-rollback-' . gmdate('Ymd-His') . '.json', json_encode(array('rolled_back_utc' => gmdate('c'), 'restored' => basename($bak), 'set_aside' => basename($failed))));
        ec_out(array('ok' => true, 'step' => 'rollback', 'changed' => true, 'live_version' => rn_version($live), 'set_aside' => basename($failed), 'opcache_invalidated' => $inv, 'journal' => $jw));
    }
} catch (Throwable $e) {
    ec_fail('STOPPED: ' . $e->getMessage(), 409, array('step' => $step));
}
