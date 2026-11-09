<?php
const PAYLOAD_SHA = 'fixture';
const EXTERNAL_PRIVATE_BASE = '/tmp/ec-box-fixture-base';
function safe_external_directory(string $p): string {
    if (!is_dir($p)) {
        throw new RuntimeException('dir');
    }
    return $p;
}
function private_store(): string {
    return EXTERNAL_PRIVATE_BASE . '/job';
}
require __DIR__ . '/owner-t2539.php';

$base = EXTERNAL_PRIVATE_BASE;
if (is_dir($base)) {
    foreach (glob($base . '/job/*') ?: array() as $f) unlink($f);
    @rmdir($base . '/job');
    foreach (glob($base . '/*') ?: array() as $f) is_file($f) ? unlink($f) : null;
    @rmdir($base);
}
mkdir($base . '/job', 0700, true);
$sql = "-- EC FULL LIVE DB BACKUP FIXTURE\nSET NAMES utf8mb4;\n" . random_bytes(1500) . "\n-- EC_FULL_BACKUP_COMPLETE tables=61 rows=24729\n";
$archive = $base . '/full-live-fixture.sql.gz';
$gz = gzopen($archive, 'wb9');
if (!$gz || gzwrite($gz, $sql) !== strlen($sql) || !gzclose($gz)) {
    fwrite(STDERR, "gzip write failed\n");
    exit(1);
}
$sha = hash_file('sha256', $archive);
$crc = hash('crc32b', $sql);
$now = gmdate('c');
$rawName = 'box-hash-fixture.txt';
$rawBody = "sha256 {$sha}  full-live-fixture.sql.gz\n";
file_put_contents(private_store() . '/' . $rawName, $rawBody);
$evidence = array(
    'method' => 'native-download',
    'downloaded_GMT' => $now,
    'server_archive_path' => $archive,
    'sha256' => $sha,
    'bytes' => filesize($archive),
    'gzip_crc32' => $crc,
    'tables' => 61,
    'rows' => 24729,
    'box_path' => '/box/native-download/full-live-fixture.sql.gz',
    'raw_output_file' => $rawName,
    'raw_output_sha256' => hash('sha256', $rawBody),
    'pc_copy' => 'deferred',
    'owner_reference' => 't2539u',
    'obligation' => 'Copy this same archive to the owner machine later. PC hash is not verified.',
);
$receiptName = 'box-download-fixture.json';
$receiptBody = json_encode($evidence, JSON_UNESCAPED_SLASHES);
file_put_contents(private_store() . '/' . $receiptName, $receiptBody);
$receipt = array(
    'full_database_backup_attested' => true,
    'PC_copy_hash_verified' => false,
    'pc_copy_deferred' => true,
    'owner_pc_offline' => array('reference' => 't2539u', 'date' => '2026-11-09T00:06:00Z', 'scope' => 'pc-copy-deferred'),
    'full_backup_server_file' => $archive,
    'backup_created_GMT' => $now,
    'box_download_sha256' => $sha,
    'full_backup_table_count' => 61,
    'full_backup_row_count' => 24729,
    'box_download_file' => $receiptName,
    'box_download_file_sha256' => hash('sha256', $receiptBody),
);
$fail = 0;
try {
    ec_box_download_evidence($receipt);
} catch (Throwable $e) {
    fwrite(STDERR, 'good receipt rejected: ' . $e->getMessage() . "\n");
    $fail++;
}
$bad = $receipt;
$bad['PC_copy_hash_verified'] = true;
$bad['pc_copy_deferred'] = true;
try {
    ec_backup_custody($bad);
    fwrite(STDERR, "verified and deferred both accepted\n");
    $fail++;
} catch (RuntimeException $e) {
}
$bad = $receipt;
$bad['owner_pc_offline']['date'] = '2026-11-08T16:34:00Z';
try {
    ec_backup_custody($bad);
    fwrite(STDERR, "wrong t2539 date accepted\n");
    $fail++;
} catch (RuntimeException $e) {
}
$bad = $receipt;
$bad['full_backup_PC_location'] = 'C:/fake/pc';
try {
    ec_backup_custody($bad);
    fwrite(STDERR, "fake PC location accepted\n");
    $fail++;
} catch (RuntimeException $e) {
}
$bad = $receipt;
$bad['box_download_sha256'] = str_repeat('a', 64);
try {
    ec_box_download_evidence($bad);
    fwrite(STDERR, "wrong hash accepted\n");
    $fail++;
} catch (RuntimeException $e) {
}
$planted = $evidence;
$planted['native_tool_call_id'] = 'invented';
$plantedBody = json_encode($planted, JSON_UNESCAPED_SLASHES);
$plantedName = 'box-download-planted.json';
file_put_contents(private_store() . '/' . $plantedName, $plantedBody);
$bad = $receipt;
$bad['box_download_file'] = $plantedName;
$bad['box_download_file_sha256'] = hash('sha256', $plantedBody);
try {
    ec_box_download_evidence($bad);
    fwrite(STDERR, "PC tool id accepted\n");
    $fail++;
} catch (RuntimeException $e) {
}
if (!ec_t2539_gate($receipt) || ec_t2539_gate(array('owner_pc_offline' => array('reference' => 't2532u', 'date' => '2026-11-09T00:06:00Z', 'scope' => 'pc-copy-deferred')))) {
    fwrite(STDERR, "t2539 gate\n");
    $fail++;
}
if ($fail) exit(1);
echo "PASS\n";
