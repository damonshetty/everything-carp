<?php
const EXTERNAL_PRIVATE_BASE = '/tmp/ec-pma-fixture';
function safe_external_directory(string $p): string {
    if (!is_dir($p)) {
        throw new RuntimeException('dir');
    }
    return $p;
}
function private_store(): string {
    return EXTERNAL_PRIVATE_BASE . '/job';
}
function verified_backup(array $r): void {
    throw new RuntimeException('EC backup markers required.');
}
function operator_pc_evidence(array $r): void {
    if (($r['full_backup_PC_sha256'] ?? '') === '' || ($r['pc_evidence_file'] ?? '') === '') {
        throw new RuntimeException('PC evidence missing.');
    }
    $GLOBALS['pc_called'] = true;
}
require __DIR__ . '/owner-t2539.php';
require __DIR__ . '/owner-phpmyadmin-193.php';

$base = EXTERNAL_PRIVATE_BASE;
if (is_dir($base)) {
    foreach (array($base . '/job', $base) as $dir) {
        foreach (glob($dir . '/*') ?: array() as $f) {
            if (is_file($f)) unlink($f);
        }
    }
    @rmdir($base . '/job');
    @rmdir($base);
}
mkdir($base . '/job', 0700, true);

function pma_sql(bool $truncate = false): string {
    $sql = "-- phpMyAdmin SQL Dump\n-- Host: db5021613923.hosting-data.io\n-- Database: `dbs16213252`\n";
    $sql .= "-- VALUES in a comment must not start a tuple list\n";
    for ($t = 1; $t <= 61; $t++) {
        $name = sprintf('t_%02d', $t);
        $sql .= "CREATE TABLE `$name` (`id` int NOT NULL);\n";
        if ($t === 61) {
            continue;
        }
        if ($t === 1) {
            $sql .= "INSERT INTO `$name` (`id`, `option_values`) VALUES\n(1,'a;b(''c'') /* VALUES */'),\n(2,'ok; -- VALUES');\n";
            continue;
        }
        $sql .= "INSERT INTO `$name` VALUES (1,'row');\n";
    }
    if ($truncate) {
        $sql = substr($sql, 0, -6);
    }
    return $sql;
}
function pma_members(string $sql): string {
    $cuts = array(0, intdiv(strlen($sql), 3), intdiv(strlen($sql) * 2, 3), strlen($sql));
    $gz = '';
    for ($i = 0; $i < 3; $i++) {
        $gz .= gzencode(substr($sql, $cuts[$i], $cuts[$i + 1] - $cuts[$i]), 9);
    }
    return $gz;
}
function pma_names(): string {
    $names = array();
    for ($t = 1; $t <= 61; $t++) $names[] = sprintf('t_%02d', $t);
    sort($names, SORT_STRING);
    return hash('sha256', implode("\n", $names) . "\n");
}
$word = ec_sql_dump_inventory("CREATE TABLE `wp_geodir_custom_fields` (`id` int, `option_values` text);\nINSERT INTO `wp_geodir_custom_fields` (`id`, `option_values`) VALUES (24,'a;b -- VALUES /* x */');\n");
if ($word['tables'] !== 1 || $word['rows'] !== 1) {
    fwrite(STDERR, "option_values row count\n");
    exit(1);
}
$sql = pma_sql();
$path = $base . '/native-export.sql.gz';
file_put_contents($path, pma_members($sql));
$sha = hash_file('sha256', $path);
$crc = hash('crc32b', $sql);
$now = gmdate('c');
$raw = "sha256 $sha  native-export.sql.gz\n";
file_put_contents(private_store() . '/box-hash-native.txt', $raw);
$box = array(
    'method' => 'native-download',
    'downloaded_GMT' => $now,
    'server_archive_path' => $path,
    'sha256' => $sha,
    'bytes' => filesize($path),
    'gzip_crc32' => $crc,
    'tables' => 61,
    'rows' => 61,
    'box_path' => '/box/native-export.sql.gz',
    'raw_output_file' => 'box-hash-native.txt',
    'raw_output_sha256' => hash('sha256', $raw),
    'pc_copy' => 'deferred',
    'owner_reference' => 't2539u',
    'obligation' => 'Copy this same archive to the owner machine later. PC hash is not verified.',
);
$boxBody = json_encode($box, JSON_UNESCAPED_SLASHES);
file_put_contents(private_store() . '/box-download-native.json', $boxBody);
$receipt = array(
    'backup_provenance' => 'phpmyadmin_provider',
    'full_database_backup_attested' => true,
    'PC_copy_hash_verified' => false,
    'pc_copy_deferred' => true,
    'owner_pc_offline' => array('reference' => 't2539u', 'date' => '2026-11-09T00:06:00Z', 'scope' => 'pc-copy-deferred'),
    'full_backup_server_file' => $path,
    'backup_created_GMT' => $now,
    'box_download_file' => 'box-download-native.json',
    'box_download_file_sha256' => hash('sha256', $boxBody),
    'phpmyadmin_export' => array(
        'provider' => 'IONOS',
        'server_host' => 'db5021613923.hosting-data.io',
        'database' => 'dbs16213252',
        'export_gmt' => $now,
        'downloaded_gmt' => $now,
        'native_file_name' => 'native-export.sql.gz',
        'sha256' => $sha,
        'bytes' => filesize($path),
        'gzip_crc32' => $crc,
        'table_count' => 61,
        'row_count' => 61,
        'table_names_sha256' => pma_names(),
    ),
);
$fail = 0;
function expect_fail(callable $fn, string $label): void {
    global $fail;
    try {
        $fn();
        fwrite(STDERR, "accepted: $label\n");
        $fail++;
    } catch (RuntimeException $e) {
    }
}
try {
    ec_blank193_custody($receipt);
} catch (Throwable $e) {
    fwrite(STDERR, 'genuine dump rejected: ' . $e->getMessage() . "\n");
    $fail++;
}
$bad = $receipt;
$bad['phpmyadmin_export']['row_count'] = 60;
expect_fail(function () use ($bad) { ec_blank193_custody($bad); }, 'wrong row count');
$bad = $receipt;
$bad['phpmyadmin_export']['sha256'] = str_repeat('a', 64);
expect_fail(function () use ($bad) { ec_blank193_custody($bad); }, 'wrong hash');
$bad = $receipt;
$bad['phpmyadmin_export']['table_count'] = 60;
expect_fail(function () use ($bad) { ec_blank193_custody($bad); }, 'wrong table count');
$bad = $receipt;
$bad['backup_provenance'] = 'any-gzip';
expect_fail(function () use ($bad) { ec_blank193_custody($bad); }, 'arbitrary provenance');
$bad = $receipt;
unset($bad['phpmyadmin_export']);
expect_fail(function () use ($bad) { ec_blank193_custody($bad); }, 'flag only');
$bad = $receipt;
$bad['PC_copy_hash_verified'] = true;
$bad['pc_copy_deferred'] = true;
expect_fail(function () use ($bad) { ec_blank193_custody($bad); }, 'pc and deferred');
$bad = $receipt;
$bad['full_backup_PC_location'] = '/not/a/pc';
expect_fail(function () use ($bad) { ec_blank193_custody($bad); }, 'fake pc location');
$cut = pma_sql(true);
$cutPath = $base . '/truncated.sql.gz';
file_put_contents($cutPath, gzencode($cut, 9));
$bad = $receipt;
$bad['full_backup_server_file'] = $cutPath;
$bad['phpmyadmin_export']['native_file_name'] = 'truncated.sql.gz';
$bad['phpmyadmin_export']['sha256'] = hash_file('sha256', $cutPath);
$bad['phpmyadmin_export']['bytes'] = filesize($cutPath);
$bad['phpmyadmin_export']['gzip_crc32'] = hash('crc32b', $cut);
$bad['backup_created_GMT'] = $now;
expect_fail(function () use ($bad) { ec_phpmyadmin_archive($bad); }, 'truncated sql');
$chop = substr((string) file_get_contents($path), 0, -8);
$chopPath = $base . '/chopped.sql.gz';
file_put_contents($chopPath, $chop);
$bad = $receipt;
$bad['full_backup_server_file'] = $chopPath;
$bad['phpmyadmin_export']['native_file_name'] = 'chopped.sql.gz';
$bad['phpmyadmin_export']['sha256'] = hash_file('sha256', $chopPath);
$bad['phpmyadmin_export']['bytes'] = filesize($chopPath);
expect_fail(function () use ($bad) { ec_phpmyadmin_archive($bad); }, 'chopped gzip');
$ec = $base . '/ec-only.sql.gz';
file_put_contents($ec, gzencode("-- EC FULL LIVE DB BACKUP\n-- EC_FULL_BACKUP_COMPLETE tables=61 rows=1\n", 9));
$bad = $receipt;
$bad['full_backup_server_file'] = $ec;
$bad['phpmyadmin_export']['native_file_name'] = 'ec-only.sql.gz';
$bad['phpmyadmin_export']['sha256'] = hash_file('sha256', $ec);
$bad['phpmyadmin_export']['bytes'] = filesize($ec);
$bad['phpmyadmin_export']['gzip_crc32'] = hash('crc32b', "-- EC FULL LIVE DB BACKUP\n-- EC_FULL_BACKUP_COMPLETE tables=61 rows=1\n");
expect_fail(function () use ($bad) { ec_phpmyadmin_archive($bad); }, 'ec markers are not a provider dump');
$plain = $receipt;
unset($plain['backup_provenance']);
expect_fail(function () use ($plain) { ec_blank193_custody($plain); }, 'missing provenance still requires EC markers');
$members = (string) file_get_contents($path);
if (substr_count($members, "\x1f\x8b\x08") < 2) {
    fwrite(STDERR, "fixture is not multi-member\n");
    $fail++;
}
$flipped = $members;
$flipped[strlen($flipped) - 8] = $flipped[strlen($flipped) - 8] === "\x00" ? "\x01" : "\x00";
$flipPath = $base . '/bad-member.sql.gz';
file_put_contents($flipPath, $flipped);
$bad = $receipt;
$bad['full_backup_server_file'] = $flipPath;
$bad['phpmyadmin_export']['native_file_name'] = 'bad-member.sql.gz';
$bad['phpmyadmin_export']['sha256'] = hash_file('sha256', $flipPath);
$bad['phpmyadmin_export']['bytes'] = filesize($flipPath);
expect_fail(function () use ($bad) { ec_phpmyadmin_archive($bad); }, 'bad member crc');
$shortPath = $base . '/short-member.sql.gz';
file_put_contents($shortPath, substr($members, 0, -6));
$bad = $receipt;
$bad['full_backup_server_file'] = $shortPath;
$bad['phpmyadmin_export']['native_file_name'] = 'short-member.sql.gz';
$bad['phpmyadmin_export']['sha256'] = hash_file('sha256', $shortPath);
$bad['phpmyadmin_export']['bytes'] = filesize($shortPath);
expect_fail(function () use ($bad) { ec_phpmyadmin_archive($bad); }, 'truncated member');
$extraPath = $base . '/extra-member.sql.gz';
file_put_contents($extraPath, $members . 'EXTRA');
$bad = $receipt;
$bad['full_backup_server_file'] = $extraPath;
$bad['phpmyadmin_export']['native_file_name'] = 'extra-member.sql.gz';
$bad['phpmyadmin_export']['sha256'] = hash_file('sha256', $extraPath);
$bad['phpmyadmin_export']['bytes'] = filesize($extraPath);
expect_fail(function () use ($bad) { ec_phpmyadmin_archive($bad); }, 'extra data');
$pc = $receipt;
$pc['PC_copy_hash_verified'] = true;
unset($pc['pc_copy_deferred'], $pc['owner_pc_offline'], $pc['box_download_file'], $pc['box_download_file_sha256']);
$pc['full_backup_PC_sha256'] = $sha;
$pc['full_backup_PC_location'] = '/actual/pc/native-export.sql.gz';
$pc['pc_evidence_file'] = 'pc-evidence-real.json';
$pc['pc_evidence_sha256'] = str_repeat('b', 64);
$GLOBALS['pc_called'] = false;
try {
    ec_blank193_custody($pc);
    if (empty($GLOBALS['pc_called'])) {
        fwrite(STDERR, "PC path did not ask for PC evidence\n");
        $fail++;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'PC path rejected: ' . $e->getMessage() . "\n");
    $fail++;
}
if ($fail) exit(1);
echo "PASS\n";
