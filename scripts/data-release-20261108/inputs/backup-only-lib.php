<?php
declare(strict_types=1);
/**
 * Backup-only helpers derived from reviewed c6d1387c full_backup_fixture_testable()
 * / verified_backup() / target_object_guard() grant visibility / private path rules.
 * No enrichment payload, apply, theme writes, or privacy-post writes live here.
 */

function ec_backup_test_hooks_allowed(): bool {
    return defined('EC_ALLOW_TEST_HOOKS') && EC_ALLOW_TEST_HOOKS === true
        && defined('EC_FIXTURE_MODE') && EC_FIXTURE_MODE === true;
}

function ec_expected_base_tables(): array {
    return array(
        'wp_commentmeta',
        'wp_comments',
        'wp_countries',
        'wp_geodir_api_keys',
        'wp_geodir_attachments',
        'wp_geodir_custom_fields',
        'wp_geodir_custom_sort_fields',
        'wp_geodir_gd_place_detail',
        'wp_geodir_location_seo',
        'wp_geodir_post_locations',
        'wp_geodir_post_neighbourhood',
        'wp_geodir_post_reports',
        'wp_geodir_post_review',
        'wp_geodir_tabs_layout',
        'wp_geodir_term_meta',
        'wp_independent_analytics_campaign_urls',
        'wp_independent_analytics_campaigns',
        'wp_independent_analytics_cities',
        'wp_independent_analytics_click_targets',
        'wp_independent_analytics_clicked_links',
        'wp_independent_analytics_clicks',
        'wp_independent_analytics_countries',
        'wp_independent_analytics_device_browsers',
        'wp_independent_analytics_device_oss',
        'wp_independent_analytics_device_types',
        'wp_independent_analytics_form_submissions',
        'wp_independent_analytics_forms',
        'wp_independent_analytics_landing_pages',
        'wp_independent_analytics_link_rules',
        'wp_independent_analytics_links',
        'wp_independent_analytics_orders',
        'wp_independent_analytics_referrer_types',
        'wp_independent_analytics_referrers',
        'wp_independent_analytics_reports',
        'wp_independent_analytics_resources',
        'wp_independent_analytics_sessions',
        'wp_independent_analytics_utm_campaigns',
        'wp_independent_analytics_utm_mediums',
        'wp_independent_analytics_utm_sources',
        'wp_independent_analytics_views',
        'wp_independent_analytics_visitors',
        'wp_independent_analytics_wc_orders',
        'wp_links',
        'wp_options',
        'wp_postmeta',
        'wp_posts',
        'wp_term_relationships',
        'wp_term_taxonomy',
        'wp_termmeta',
        'wp_terms',
        'wp_ukfd_newsletter',
        'wp_ukfd_stats',
        'wp_ukfd_venue_interest',
        'wp_usermeta',
        'wp_users',
        'wp_yoast_expiring_store',
        'wp_yoast_indexable',
        'wp_yoast_indexable_hierarchy',
        'wp_yoast_migrations',
        'wp_yoast_primary_term',
        'wp_yoast_seo_links',
    );
}

function ec_expected_table_names_sha256(): string {
    return '8ebcc7e3b749f54028255ed9da0460382e29e043a2aa48f69474544fc2641447';
}

function query_ok(string $sql) {
    global $wpdb;
    if (ec_backup_test_hooks_allowed() && isset($GLOBALS['EC_TEST_QUERY_OK']) && is_callable($GLOBALS['EC_TEST_QUERY_OK'])) {
        return $GLOBALS['EC_TEST_QUERY_OK']($sql);
    }
    $r = $wpdb->query($sql);
    if ($r === false) {
        throw new RuntimeException('Database operation failed; stop and review private audit.');
    }
    return $r;
}

function read_row(string $sql) {
    global $wpdb;
    if (ec_backup_test_hooks_allowed() && isset($GLOBALS['EC_TEST_READ_ROW']) && is_callable($GLOBALS['EC_TEST_READ_ROW'])) {
        return $GLOBALS['EC_TEST_READ_ROW']($sql);
    }
    $r = $wpdb->get_row($sql, ARRAY_A);
    if ($wpdb->last_error) {
        throw new RuntimeException('Raw identity/value read failed.');
    }
    return $r;
}

function read_rows(string $sql): array {
    global $wpdb;
    if (ec_backup_test_hooks_allowed() && isset($GLOBALS['EC_TEST_READ_ROWS']) && is_callable($GLOBALS['EC_TEST_READ_ROWS'])) {
        return $GLOBALS['EC_TEST_READ_ROWS']($sql);
    }
    $r = $wpdb->get_results($sql, ARRAY_A);
    if ($wpdb->last_error) {
        throw new RuntimeException('Raw state/schema read failed.');
    }
    return $r ?: array();
}

function safe_external_directory(string $p): string {
    $doc = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $abs = defined('ABSPATH') ? realpath(ABSPATH) : false;
    if (!$doc || !$abs || $doc !== EXPECTED_DOCROOT || $abs !== EXPECTED_ABSPATH || $p === '' || $p[0] !== '/' || strpos($p, "\0") !== false || preg_match('#(?:^|/)\.\.?(?:/|$)#', $p)) {
        throw new RuntimeException('Unvalidated host/private layout.');
    }
    $p = rtrim($p, '/');
    $walk = '';
    foreach (explode('/', ltrim($p, '/')) as $part) {
        if ($part === '') {
            throw new RuntimeException('Noncanonical private path.');
        }
        $walk .= '/' . $part;
        if (is_link($walk)) {
            throw new RuntimeException('Private path symlink rejected.');
        }
    }
    $real = realpath($p);
    if (!$real || $real !== $p || !is_dir($p)) {
        throw new RuntimeException('Private base must preexist at its validated canonical realpath.');
    }
    foreach (array($doc, $abs) as $root) {
        if ($real === $root || strpos($real . '/', rtrim($root, '/') . '/') === 0) {
            throw new RuntimeException('Private path is inside actual document root/ABSPATH.');
        }
    }
    if ((fileperms($p) & 0077) !== 0 || !is_writable($p)) {
        throw new RuntimeException('Private directory must be0700 and writable.');
    }
    return $real;
}

function private_store(): string {
    $base = safe_external_directory(EXTERNAL_PRIVATE_BASE);
    $expected = $base . '/' . PRIVATE_JOB_DIRNAME;
    if (is_link($expected)) {
        throw new RuntimeException('Private job path mismatch/symlink.');
    }
    if (!is_dir($expected) && !@mkdir($expected, 0700, false)) {
        throw new RuntimeException('Cannot create private job directory.');
    }
    $real = safe_external_directory($expected);
    if ($real !== $expected) {
        throw new RuntimeException('Private job path escaped.');
    }
    return $real;
}

function save_private(string $name, array $data): array {
    if (!preg_match('/^[a-zA-Z0-9._-]+$/', $name)) {
        throw new RuntimeException('Invalid private audit name.');
    }
    $f = private_store() . '/' . $name;
    $s = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    $h = @fopen($f, 'x');
    if (!$h) {
        throw new RuntimeException('Refusing audit overwrite.');
    }
    try {
        if (!chmod($f, 0600)) {
            throw new RuntimeException('Cannot secure audit mode.');
        }
        $n = fwrite($h, $s);
        if ($n !== strlen($s) || !fflush($h) || !function_exists('fsync') || !fsync($h)) {
            throw new RuntimeException('Incomplete/non-durable private audit; stop and reconcile phase.');
        }
    } finally {
        fclose($h);
    }
    return array('file' => $name, 'sha256' => hash('sha256', $s));
}

function one_invocation_marker_path(): string {
    return private_store() . '/one-invocation.marker';
}

function backup_already_invoked(): bool {
    $m = private_store() . '/one-invocation.marker';
    return is_file($m) && !is_link($m);
}

function claim_one_invocation(): void {
    $m = one_invocation_marker_path();
    $h = @fopen($m, 'x');
    if (!$h) {
        throw new RuntimeException('Backup already invoked for this compiled job; no retry.');
    }
    try {
        chmod($m, 0600);
        $body = 'claimed_GMT=' . gmdate('c') . "\nno_retry=1\n";
        fwrite($h, $body);
        fflush($h);
        if (function_exists('fsync')) {
            fsync($h);
        }
    } finally {
        fclose($h);
    }
}

function durable_fsync_path(string $path): array {
    $out = array(
        'path' => $path,
        'fsync_function_available' => function_exists('fsync'),
        'file_fsync' => false,
        'dir_fsync' => false,
        'proved' => false,
        'note' => '',
    );
    if (ec_backup_test_hooks_allowed() && array_key_exists('EC_TEST_FILE_FSYNC', $GLOBALS)) {
        $forced = $GLOBALS['EC_TEST_FILE_FSYNC'];
        if ($forced === false) {
            throw new RuntimeException('Backup gzip file fsync failed.');
        }
        $out['file_fsync'] = true;
        $out['dir_fsync'] = !empty($GLOBALS['EC_TEST_DIR_FSYNC']);
        $out['proved'] = true;
        $out['note'] = 'Fixture fsync result (not a host durability proof).';
        $out['fsync_function_available'] = true;
        return $out;
    }
    if (is_link($path) || !is_file($path)) {
        throw new RuntimeException('Cannot fsync missing or symlinked backup file.');
    }
    $h = fopen($path, 'rb');
    if ($h === false) {
        throw new RuntimeException('Cannot reopen backup file for fsync.');
    }
    fflush($h);
    if (!function_exists('fsync')) {
        fclose($h);
        $out['note'] = 'fsync() unavailable; host gzip durability not proved and must not be assumed.';
        return $out;
    }
    $ok = fsync($h);
    fclose($h);
    $out['file_fsync'] = ($ok === true);
    if ($ok !== true) {
        throw new RuntimeException('Backup gzip file fsync failed.');
    }
    $dir = dirname($path);
    $d = @fopen($dir, 'rb');
    if ($d === false) {
        $out['proved'] = true;
        $out['note'] = 'File fsync returned success; parent directory handle could not be opened so directory fsync is not proved.';
        return $out;
    }
    $dok = fsync($d);
    fclose($d);
    $out['dir_fsync'] = ($dok === true);
    $out['proved'] = true;
    $out['note'] = ($dok === true)
        ? 'File and parent directory fsync returned success. This is not off-box PC proof.'
        : 'File fsync returned success; parent directory fsync failed. Directory durability is not proved.';
    return $out;
}

function target_object_guard(): void {
    global $wpdb, $T;
    $p = $wpdb->posts;
    $db = $wpdb->get_var('SELECT DATABASE()');
    if (ec_backup_test_hooks_allowed() && isset($GLOBALS['EC_TEST_DATABASE'])) {
        $db = $GLOBALS['EC_TEST_DATABASE'];
    }
    $visible = false;
    foreach (read_rows('SHOW GRANTS FOR CURRENT_USER()') as $grant) {
        foreach ($grant as $g) {
            if (preg_match('/^GRANT (.+) ON (.+) TO /i', $g, $m) && in_array($m[2], array('*.*', '`' . $db . '`.*'), true) && (strpos($m[1], 'ALL PRIVILEGES') !== false || preg_match('/(?:^|, )TRIGGER(?:, |$)/', $m[1]))) {
                $visible = true;
            }
        }
    }
    if (!$visible) {
        throw new RuntimeException('Cannot establish target-trigger visibility; independent hosting assessment required.');
    }
    $tr = read_rows($wpdb->prepare("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_MANIPULATION='UPDATE' AND EVENT_OBJECT_TABLE IN (%s,%s)", $p, $T));
    if ($tr) {
        throw new RuntimeException('Target UPDATE trigger: no backup/apply via this utility.');
    }
}

function assert_exact_native_catalog(array $names): void {
    $expected = ec_expected_base_tables();
    if ($names !== $expected) {
        throw new RuntimeException('Live BASE TABLE set is not the native exact 61-name catalog; refuse backup.');
    }
    $sha = hash('sha256', json_encode($names, JSON_THROW_ON_ERROR));
    if (!hash_equals(ec_expected_table_names_sha256(), $sha)) {
        throw new RuntimeException('Catalog name digest mismatch.');
    }
}

function verify_backup_archive_integrity(string $b, int $tableCount): void {
    safe_external_directory(dirname($b));
    if (is_link($b) || realpath($b) !== $b || strpos($b, rtrim(EXTERNAL_PRIVATE_BASE, '/') . '/') !== 0) {
        throw new RuntimeException('Backup outside validated private base/symlink.');
    }
    if (!is_file($b) || !preg_match('/\.sql\.gz$/D', $b) || filesize($b) < 1024 || strpos((string) realpath($b), realpath(EXPECTED_ABSPATH) . '/') === 0) {
        throw new RuntimeException('Backup file missing, too small, or inside the web root.');
    }
    $f = fopen($b, 'rb');
    $magic = fread($f, 3);
    fseek($f, -8, SEEK_END);
    $trailer = fread($f, 8);
    fclose($f);
    if ($magic !== "\x1f\x8b\x08" || strlen($trailer) !== 8) {
        throw new RuntimeException('Backup is not a valid gzip container.');
    }
    $g = gzopen($b, 'rb');
    if (!$g) {
        throw new RuntimeException('Cannot open backup gzip.');
    }
    $crc = hash_init('crc32b');
    $bytes = 0;
    $head = '';
    $tail = '';
    while (!gzeof($g)) {
        $chunk = gzread($g, 131072);
        if ($chunk === false) {
            gzclose($g);
            throw new RuntimeException('Backup decompression failed.');
        }
        if ($chunk === '') {
            break;
        }
        $bytes += strlen($chunk);
        hash_update($crc, $chunk);
        if (strlen($head) < 512) {
            $head .= substr($chunk, 0, 512 - strlen($head));
        }
        $tail = substr($tail . $chunk, -4096);
    }
    gzclose($g);
    $check = unpack('Vcrc/Visize', $trailer);
    if (hash_final($crc) !== sprintf('%08x', $check['crc']) || $bytes % 4294967296 !== $check['isize']) {
        throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
    }
    if (strpos($head, '-- EC FULL LIVE DB BACKUP ') !== 0) {
        throw new RuntimeException('Backup SQL header missing.');
    }
    if (!preg_match('/\n-- EC_FULL_BACKUP_COMPLETE tables=(\d+) rows=(\d+)\s*$/D', $tail, $m)) {
        throw new RuntimeException('Backup SQL completion marker missing.');
    }
    if ((int) $m[1] < 1 || (int) $m[1] !== $tableCount) {
        throw new RuntimeException('Backup table-count receipt mismatch.');
    }
}

function each_table_row(string $quoted, callable $fn): void {
    global $wpdb;
    if (ec_backup_test_hooks_allowed() && isset($GLOBALS['EC_TEST_TABLE_ROWS']) && is_array($GLOBALS['EC_TEST_TABLE_ROWS'])) {
        $bare = trim($quoted, '`');
        foreach (($GLOBALS['EC_TEST_TABLE_ROWS'][$bare] ?? array()) as $row) {
            $fn($row);
        }
        return;
    }
    $res = mysqli_query($wpdb->dbh, 'SELECT * FROM ' . $quoted, MYSQLI_USE_RESULT);
    if (!$res) {
        throw new RuntimeException('Table stream read failed.');
    }
    while ($row = mysqli_fetch_row($res)) {
        $fn($row);
    }
    mysqli_free_result($res);
    if (mysqli_errno($wpdb->dbh)) {
        throw new RuntimeException('Table stream incomplete.');
    }
}

function escape_sql_value($x): string {
    global $wpdb;
    if ($x === null) {
        return 'NULL';
    }
    if (ec_backup_test_hooks_allowed()) {
        return "'" . str_replace(array("\\", "'"), array("\\\\", "\\'"), (string) $x) . "'";
    }
    return "'" . mysqli_real_escape_string($wpdb->dbh, $x) . "'";
}

function full_backup_fixture_testable(): array {
    global $wpdb;
    target_object_guard();
    $triggers = read_rows('SHOW TRIGGERS');
    if ($triggers) {
        throw new RuntimeException('Non-zero triggers present; zero other objects required. Use sanctioned full hosting export.');
    }
    $tables = read_rows('SHOW FULL TABLES');
    $names = array();
    foreach ($tables as $r) {
        $v = array_values($r);
        if (($v[1] ?? '') !== 'BASE TABLE') {
            throw new RuntimeException('Use sanctioned full hosting export for views/non-base objects.');
        }
        $names[] = $v[0];
    }
    sort($names, SORT_STRING);
    if (!$names) {
        throw new RuntimeException('No database tables found.');
    }
    assert_exact_native_catalog($names);
    foreach ($names as $n) {
        $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $n));
        if (ec_backup_test_hooks_allowed() && isset($GLOBALS['EC_TEST_ENGINE'])) {
            $engine = $GLOBALS['EC_TEST_ENGINE'];
        }
        if ($wpdb->last_error || strtolower((string) $engine) !== 'innodb') {
            throw new RuntimeException('Use consistent full hosting export for non-InnoDB tables.');
        }
    }
    foreach (array('SHOW EVENTS', 'SHOW PROCEDURE STATUS WHERE Db=DATABASE()', 'SHOW FUNCTION STATUS WHERE Db=DATABASE()') as $q) {
        if (read_rows($q)) {
            throw new RuntimeException('Use sanctioned full hosting export including triggers/events/routines.');
        }
    }
    claim_one_invocation();
    $name = 'full-live-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.sql.gz';
    $file = private_store() . '/' . $name;
    $partial = $file . '.partial';
    $h = fopen($partial, 'x');
    if (!$h) {
        throw new RuntimeException('Cannot exclusively create backup.');
    }
    fclose($h);
    chmod($partial, 0600);
    $gz = gzopen($partial, 'wb6');
    if (!$gz) {
        throw new RuntimeException('Cannot create compressed backup.');
    }
    $count = 0;
    $write = function (string $s) use ($gz): void {
        if (gzwrite($gz, $s) !== strlen($s)) {
            throw new RuntimeException('Incomplete backup write.');
        }
    };
    try {
        query_ok('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        query_ok('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        $write('-- EC FULL LIVE DB BACKUP ' . gmdate('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
        foreach ($names as $n) {
            $quoted = '`' . str_replace('`', '``', $n) . '`';
            $create = read_row('SHOW CREATE TABLE ' . $quoted);
            $values = array_values($create);
            if (!isset($values[1])) {
                throw new RuntimeException('Missing complete table schema.');
            }
            $write("\nDROP TABLE IF EXISTS {$quoted};\n" . $values[1] . ";\n");
            each_table_row($quoted, function ($row) use ($write, $quoted, &$count): void {
                $parts = array();
                foreach ($row as $x) {
                    $parts[] = escape_sql_value($x);
                }
                $write('INSERT INTO ' . $quoted . ' VALUES (' . implode(',', $parts) . ");\n");
                $count++;
            });
        }
        $write("SET FOREIGN_KEY_CHECKS=1;\n-- EC_FULL_BACKUP_COMPLETE tables=" . count($names) . ' rows=' . $count . "\n");
        query_ok('ROLLBACK');
        if (!gzclose($gz)) {
            throw new RuntimeException('Backup compression finalization failed.');
        }
        $gz = null;
        $fsyncPartial = durable_fsync_path($partial);
        if (!rename($partial, $file)) {
            throw new RuntimeException('Cannot finalize private backup.');
        }
        $fsyncFinal = durable_fsync_path($file);
        verify_backup_archive_integrity($file, count($names));
        $sha = hash_file('sha256', $file);
        $created = gmdate('c');
        $receipt = array(
            'file' => $name,
            'full_backup_server_file' => $file,
            'full_backup_server_sha256' => $sha,
            'full_backup_PC_sha256' => null,
            'full_backup_PC_location' => '',
            'backup_created_GMT' => $created,
            'full_backup_table_count' => count($names),
            'full_backup_row_count' => $count,
            'compressed_bytes' => filesize($file),
            'table_names_sha256' => ec_expected_table_names_sha256(),
            'gzip_crc_and_markers_verified' => true,
            'host_gzip_fsync' => array(
                'partial' => $fsyncPartial,
                'final' => $fsyncFinal,
                'proved' => !empty($fsyncFinal['proved']),
                'fsync_function_available' => !empty($fsyncFinal['fsync_function_available']),
            ),
            'PC_copy_verified' => false,
            'apply_allowed' => false,
            'release_enabled' => false,
            'one_invocation' => true,
            'no_retry' => true,
            'no_public_download_link' => true,
            'note' => 'Server wrote a private gzip and verified its own CRC/header/completion marker. host_gzip_fsync.proved is true only if fsync() existed and file fsync returned success; unavailability is not treated as success. This is not an off-box PC copy, not an isolated restore, and not apply authority. Parent must download by native private-path copy (not HTTP from this utility), independently CRC-check, isolated-restore, and record an actual PC hash+flush. A database dump does not snapshot theme or mu-plugin files needed for the dual release.',
        );
        save_private('receipt-exact-path.json', $receipt);
        return $receipt + array(
            'sha256' => $sha,
            'tables' => count($names),
            'rows' => $count,
            'receipt_exact_path' => private_store() . '/receipt-exact-path.json',
        );
    } catch (Throwable $e) {
        $wpdb->query('ROLLBACK');
        if (is_resource($gz) || (is_object($gz) && $gz !== null)) {
            @gzclose($gz);
        }
        if (is_file($partial)) {
            unlink($partial);
        }
        throw $e;
    }
}
