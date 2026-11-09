<?php
/**
 * Owner t2539u, 2026-11-09T00:06:00Z: a fresh backup may be native-downloaded
 * to the operator box while the owner PC is offline. The PC copy stays deferred.
 * This does not verify a PC hash and does not accept a PC location or PC tool id.
 */
function ec_t2539_gate(array $r): bool {
    $w = $r['owner_pc_offline'] ?? null;
    if (!is_array($w)) {
        return false;
    }
    foreach (array('reference', 'date', 'scope') as $k) {
        if (!isset($w[$k]) || !is_string($w[$k]) || $w[$k] === '') {
            return false;
        }
    }
    return $w['reference'] === 't2539u'
        && $w['date'] === '2026-11-09T00:06:00Z'
        && $w['scope'] === 'pc-copy-deferred';
}

function ec_backup_custody(array $r): void {
    if (($r['full_database_backup_attested'] ?? false) !== true) {
        throw new RuntimeException('Fresh full backup is not attested.');
    }
    $pc = $r['PC_copy_hash_verified'] ?? null;
    if ($pc === true) {
        if (($r['pc_copy_deferred'] ?? false) === true || ec_t2539_gate($r)) {
            throw new RuntimeException('Verified PC copy cannot also be a deferred copy.');
        }
        verified_backup($r);
        operator_pc_evidence($r);
        return;
    }
    if ($pc !== false || ($r['pc_copy_deferred'] ?? false) !== true || !ec_t2539_gate($r)) {
        throw new RuntimeException('Backup custody is neither a verified PC copy nor an authorized deferred copy.');
    }
    foreach (array('full_backup_PC_location', 'full_backup_PC_sha256', 'pc_evidence_file', 'pc_evidence_sha256') as $k) {
        if (!empty($r[$k])) {
            throw new RuntimeException('Deferred PC copy must not include a PC location, PC hash, or PC evidence.');
        }
    }
    ec_box_download_evidence($r);
}

function ec_box_download_evidence(array $r): void {
    $b = $r['full_backup_server_file'] ?? '';
    safe_external_directory(dirname((string) $b));
    if (!is_string($b) || is_link($b) || realpath($b) !== $b || strpos($b, rtrim(EXTERNAL_PRIVATE_BASE, '/') . '/') !== 0) {
        throw new RuntimeException('Backup outside validated private base/symlink.');
    }
    $created = strtotime((string) ($r['backup_created_GMT'] ?? ''));
    $sha = $r['box_download_sha256'] ?? '';
    if (!is_string($sha) || !preg_match('/^[0-9a-f]{64}$/D', $sha)) {
        throw new RuntimeException('Box download sha256 missing.');
    }
    if (!is_file($b) || !preg_match('/\.sql\.gz$/D', $b) || filesize($b) < 1024 || strpos((string) realpath($b), realpath(__DIR__) . '/') === 0 || time() - filemtime($b) > 7200 || !$created || time() - $created > 7200 || $created - time() > 60 || !hash_equals($sha, hash_file('sha256', $b))) {
        throw new RuntimeException('Fresh private full backup hash/path check failed.');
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
    $crcHex = hash_final($crc);
    $check = unpack('Vcrc/Visize', $trailer);
    if ($crcHex !== sprintf('%08x', $check['crc']) || $bytes % 4294967296 !== $check['isize']) {
        throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
    }
    if (strpos($head, '-- EC FULL LIVE DB BACKUP ') !== 0 && strpos($head, '-- everythingcarp.co.uk live DB ') !== 0) {
        throw new RuntimeException('Backup SQL header missing.');
    }
    if (!preg_match('/\n-- EC_FULL_BACKUP_COMPLETE tables=(\d+) rows=(\d+)\s*$/D', $tail, $m) || (int) $m[1] < 1 || (int) $m[1] !== (int) ($r['full_backup_table_count'] ?? 0) || (int) $m[2] !== (int) ($r['full_backup_row_count'] ?? -1)) {
        throw new RuntimeException('Backup completion receipt mismatch.');
    }
    $name = $r['box_download_file'] ?? '';
    $fileSha = $r['box_download_file_sha256'] ?? '';
    if (!is_string($name) || !preg_match('/^box-download-[a-zA-Z0-9-]+\.json$/D', $name) || !is_string($fileSha)) {
        throw new RuntimeException('Native box download receipt missing.');
    }
    $receipt = private_store() . '/' . $name;
    if (is_link($receipt) || !is_file($receipt) || !hash_equals($fileSha, hash_file('sha256', $receipt))) {
        throw new RuntimeException('Box download receipt hash mismatch.');
    }
    $e = json_decode((string) file_get_contents($receipt), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($e)) {
        throw new RuntimeException('Box download receipt is not an object.');
    }
    foreach (array('machine_id', 'native_tool_call_id', 'full_backup_PC_location', 'PC_copy_hash_verified') as $banned) {
        if (array_key_exists($banned, $e)) {
            throw new RuntimeException('Box receipt must not carry PC tool fields.');
        }
    }
    foreach (array('method', 'downloaded_GMT', 'server_archive_path', 'sha256', 'bytes', 'gzip_crc32', 'tables', 'rows', 'box_path', 'raw_output_file', 'raw_output_sha256', 'pc_copy', 'owner_reference', 'obligation') as $k) {
        if (!isset($e[$k]) || $e[$k] === '' || $e[$k] === null) {
            throw new RuntimeException('Incomplete box download receipt.');
        }
    }
    $when = strtotime((string) $e['downloaded_GMT']);
    if ($e['method'] !== 'native-download' || !$when || time() - $when > 7200 || $when - time() > 60) {
        throw new RuntimeException('Box download provenance is missing or stale.');
    }
    if ($e['server_archive_path'] !== $b || !is_string($e['sha256']) || !hash_equals($sha, $e['sha256']) || (int) $e['bytes'] !== filesize($b) || strtolower((string) $e['gzip_crc32']) !== $crcHex || (int) $e['tables'] !== (int) $m[1] || (int) $e['rows'] !== (int) $m[2]) {
        throw new RuntimeException('Box download receipt does not match the archive.');
    }
    if ($e['pc_copy'] !== 'deferred' || $e['owner_reference'] !== 't2539u' || $e['obligation'] !== 'Copy this same archive to the owner machine later. PC hash is not verified.' || !is_string($e['box_path'])) {
        throw new RuntimeException('Deferred PC copy obligation is not recorded.');
    }
    if (!preg_match('/^box-hash-[a-zA-Z0-9-]+\.txt$/D', (string) $e['raw_output_file'])) {
        throw new RuntimeException('Invalid box hash output name.');
    }
    $raw = private_store() . '/' . $e['raw_output_file'];
    if (is_link($raw) || !is_file($raw) || !is_string($e['raw_output_sha256']) || !hash_equals($e['raw_output_sha256'], hash_file('sha256', $raw)) || strpos(strtolower((string) file_get_contents($raw)), $sha) === false) {
        throw new RuntimeException('Box native hash result missing/hash mismatch.');
    }
}
