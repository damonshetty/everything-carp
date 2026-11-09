<?php
/**
 * phpMyAdmin provider export for the 193 release.
 * The backup-helper EC header and completion trailer are not required.
 * A provenance string without the gzip, the parse, and a real copy proof does not pass.
 */
function ec_blank193_custody(array $r): void {
    if (($r['backup_provenance'] ?? '') === '') {
        ec_backup_custody($r);
        return;
    }
    if ($r['backup_provenance'] !== 'phpmyadmin_provider') {
        throw new RuntimeException('Unknown backup provenance.');
    }
    $parsed = ec_phpmyadmin_archive($r);
    $pc = $r['PC_copy_hash_verified'] ?? null;
    if ($pc === true) {
        if (($r['pc_copy_deferred'] ?? false) === true || ec_t2539_gate($r)) {
            throw new RuntimeException('Verified PC copy cannot also be a deferred copy.');
        }
        if (($r['full_backup_PC_sha256'] ?? '') !== $parsed['sha256'] || ($r['full_backup_PC_location'] ?? '') === '') {
            throw new RuntimeException('PC hash or location does not match the phpMyAdmin archive.');
        }
        operator_pc_evidence($r);
        return;
    }
    if ($pc !== false || ($r['pc_copy_deferred'] ?? false) !== true || !ec_t2539_gate($r)) {
        throw new RuntimeException('phpMyAdmin custody needs a real PC proof or the t2539u deferred box proof.');
    }
    foreach (array('full_backup_PC_location', 'full_backup_PC_sha256', 'pc_evidence_file', 'pc_evidence_sha256') as $k) {
        if (!empty($r[$k])) {
            throw new RuntimeException('Deferred PC copy must not include a PC location, PC hash, or PC evidence.');
        }
    }
    ec_phpmyadmin_box_receipt($r, $parsed);
}

function ec_phpmyadmin_archive(array $r): array {
    $export = $r['phpmyadmin_export'] ?? null;
    if (!is_array($export)) {
        throw new RuntimeException('phpMyAdmin export receipt missing.');
    }
    foreach (array('provider', 'server_host', 'database', 'export_gmt', 'downloaded_gmt', 'native_file_name', 'sha256', 'gzip_crc32', 'table_names_sha256') as $k) {
        if (!isset($export[$k]) || !is_string($export[$k]) || $export[$k] === '') {
            throw new RuntimeException('phpMyAdmin export field missing.');
        }
    }
    if ($export['provider'] !== 'IONOS' || $export['server_host'] !== 'db5021613923.hosting-data.io' || $export['database'] !== 'dbs16213252') {
        throw new RuntimeException('phpMyAdmin provider, host, or database does not match the authenticated server.');
    }
    if ((int) ($export['table_count'] ?? 0) !== 61) {
        throw new RuntimeException('phpMyAdmin table count is not 61.');
    }
    $b = $r['full_backup_server_file'] ?? '';
    safe_external_directory(dirname((string) $b));
    if (!is_string($b) || is_link($b) || realpath($b) !== $b || strpos($b, rtrim(EXTERNAL_PRIVATE_BASE, '/') . '/') !== 0 || strpos((string) realpath($b), (string) realpath(__DIR__) . '/') === 0) {
        throw new RuntimeException('phpMyAdmin archive is not a private non-symlink file.');
    }
    $exportAt = ec_recent_gmt($export['export_gmt']);
    $downloadAt = ec_recent_gmt($export['downloaded_gmt']);
    $created = ec_recent_gmt($r['backup_created_GMT'] ?? '');
    if ($downloadAt < $exportAt || $created !== $exportAt) {
        throw new RuntimeException('phpMyAdmin export and download times disagree.');
    }
    if (!is_file($b) || !preg_match('/\.sql\.gz$/D', $b) || filesize($b) < 64 || time() - filemtime($b) > 7200 || basename($b) !== $export['native_file_name']) {
        throw new RuntimeException('phpMyAdmin archive path, name, or freshness failed.');
    }
    $sha = hash_file('sha256', $b);
    if (!preg_match('/^[0-9a-f]{64}$/D', $export['sha256']) || !hash_equals($sha, $export['sha256']) || (int) ($export['bytes'] ?? -1) !== filesize($b)) {
        throw new RuntimeException('phpMyAdmin archive hash or size mismatch.');
    }
    $gz = ec_gzip_sql($b);
    if (strtolower($export['gzip_crc32']) !== $gz['crc']) {
        throw new RuntimeException('phpMyAdmin gzip CRC mismatch.');
    }
    $inventory = ec_sql_dump_inventory($gz['sql']);
    if ($inventory['tables'] !== 61 || (int) ($export['row_count'] ?? -1) !== $inventory['rows']) {
        throw new RuntimeException('phpMyAdmin table or row count mismatch.');
    }
    $names = $inventory['names'];
    sort($names, SORT_STRING);
    if (!hash_equals($export['table_names_sha256'], hash('sha256', implode("\n", $names) . "\n"))) {
        throw new RuntimeException('phpMyAdmin table inventory mismatch.');
    }
    ec_optional_dump_identity($gz['sql']);
    return array('sha256' => $sha, 'crc' => $gz['crc'], 'bytes' => filesize($b), 'tables' => 61, 'rows' => $inventory['rows']);
}

function ec_recent_gmt($value): int {
    $t = strtotime((string) $value);
    if (!$t || time() - $t > 7200 || $t - time() > 60) {
        throw new RuntimeException('Backup time is missing or older than two hours.');
    }
    return $t;
}

function ec_gzip_sql(string $path): array {
    $data = file_get_contents($path);
    if ($data === false || strlen($data) < 18) {
        throw new RuntimeException('Backup is not a valid gzip container.');
    }
    $len = strlen($data);
    $offset = 0;
    $sql = '';
    $members = 0;
    while ($offset < $len) {
        if ($len - $offset < 18 || substr($data, $offset, 2) !== "\x1f\x8b") {
            throw new RuntimeException('Backup gzip has data after the last member.');
        }
        if ($data[$offset + 2] !== "\x08") {
            throw new RuntimeException('Backup gzip member is not deflate.');
        }
        $flg = ord($data[$offset + 3]);
        $pos = $offset + 10;
        if (($flg & 4) !== 0) {
            if ($pos + 2 > $len) {
                throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
            }
            $xlen = unpack('v', substr($data, $pos, 2))[1];
            $pos += 2 + $xlen;
        }
        if (($flg & 8) !== 0) {
            $z = strpos($data, "\0", $pos);
            if ($z === false) {
                throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
            }
            $pos = $z + 1;
        }
        if (($flg & 16) !== 0) {
            $z = strpos($data, "\0", $pos);
            if ($z === false) {
                throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
            }
            $pos = $z + 1;
        }
        if (($flg & 2) !== 0) {
            $pos += 2;
        }
        if ($pos >= $len) {
            throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
        }
        $ctx = inflate_init(ZLIB_ENCODING_RAW);
        $out = inflate_add($ctx, substr($data, $pos), ZLIB_FINISH);
        $read = inflate_get_read_len($ctx);
        if ($out === false || inflate_get_status($ctx) !== 1 || $read < 1 || $pos + $read + 8 > $len) {
            throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
        }
        $check = unpack('Vcrc/Visize', substr($data, $pos + $read, 8));
        if (hash('crc32b', $out) !== sprintf('%08x', $check['crc']) || strlen($out) % 4294967296 !== $check['isize']) {
            throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
        }
        $sql .= $out;
        $offset = $pos + $read + 8;
        $members++;
    }
    if ($members < 1) {
        throw new RuntimeException('Backup gzip CRC/size or truncation failure.');
    }
    return array('sql' => $sql, 'crc' => hash('crc32b', $sql), 'members' => $members);
}

function ec_optional_dump_identity(string $sql): void {
    if (strpos($sql, 'phpMyAdmin SQL Dump') === false) {
        throw new RuntimeException('SQL is not a phpMyAdmin dump.');
    }
    if (preg_match('/^-- Database:\s+`([^`]+)`/m', $sql, $m) === 1 && $m[1] !== 'dbs16213252') {
        throw new RuntimeException('Dump database comment does not match dbs16213252.');
    }
    if (preg_match('/^-- Host:\s+(\S+)/m', $sql, $m) === 1 && $m[1] !== 'db5021613923.hosting-data.io') {
        throw new RuntimeException('Dump host comment does not match the authenticated host.');
    }
}

function ec_sql_dump_inventory(string $sql): array {
    $len = strlen($sql);
    $i = 0;
    $stmt = '';
    $inStr = false;
    $esc = false;
    $inLine = false;
    $inBlock = false;
    $names = array();
    $seen = array();
    $rows = 0;
    while ($i < $len) {
        $c = $sql[$i];
        $n = $i + 1 < $len ? $sql[$i + 1] : '';
        if ($inLine) {
            if ($c === "\n") {
                $inLine = false;
            }
            $i++;
            continue;
        }
        if ($inBlock) {
            if ($c === '*' && $n === '/') {
                $inBlock = false;
                $i += 2;
                continue;
            }
            $i++;
            continue;
        }
        if ($inStr) {
            $stmt .= $c;
            if ($esc) {
                $esc = false;
            } elseif ($c === '\\') {
                $esc = true;
            } elseif ($c === "'" && $n === "'") {
                $stmt .= "'";
                $i += 2;
                continue;
            } elseif ($c === "'") {
                $inStr = false;
            }
            $i++;
            continue;
        }
        if ($c === '-' && $n === '-' && ($i + 2 >= $len || $sql[$i + 2] === ' ' || $sql[$i + 2] === "\t" || $sql[$i + 2] === "\n")) {
            $inLine = true;
            $i += 2;
            continue;
        }
        if ($c === '#') {
            $inLine = true;
            $i++;
            continue;
        }
        if ($c === '/' && $n === '*') {
            $inBlock = true;
            $i += 2;
            continue;
        }
        if ($c === "'") {
            $inStr = true;
            $stmt .= $c;
            $i++;
            continue;
        }
        if ($c === ';') {
            $counted = ec_sql_statement($stmt);
            if ($counted['kind'] === 'table') {
                if (isset($seen[$counted['name']])) {
                    throw new RuntimeException('SQL dump repeats a table.');
                }
                $seen[$counted['name']] = true;
                $names[] = $counted['name'];
            } elseif ($counted['kind'] === 'rows') {
                if (!isset($seen[$counted['name']])) {
                    throw new RuntimeException('SQL dump inserts into a table that was not created.');
                }
                $rows += $counted['rows'];
            }
            $stmt = '';
            $i++;
            continue;
        }
        $stmt .= $c;
        $i++;
    }
    if ($inStr || $inBlock || trim($stmt) !== '') {
        throw new RuntimeException('SQL dump is truncated or incomplete.');
    }
    return array('names' => $names, 'tables' => count($names), 'rows' => $rows);
}

function ec_sql_statement(string $stmt): array {
    $trim = trim($stmt);
    if ($trim === '') {
        return array('kind' => 'other');
    }
    if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?(?:`[^`]+`\s*\.\s*)?`([^`]+)`/i', $trim, $m) === 1) {
        return array('kind' => 'table', 'name' => $m[1]);
    }
    if (preg_match('/^INSERT\s+(?:IGNORE\s+|LOW_PRIORITY\s+|DELAYED\s+|HIGH_PRIORITY\s+)*INTO\s+(?:`[^`]+`\s*\.\s*)?`([^`]+)`/i', $trim, $m) === 1) {
        return array('kind' => 'rows', 'name' => $m[1], 'rows' => ec_sql_tuples($trim));
    }
    if (preg_match('/^DELIMITER\b/i', $trim) === 1) {
        throw new RuntimeException('SQL dump changes the delimiter; this parser stops.');
    }
    return array('kind' => 'other');
}

function ec_sql_keyword_at(string $s, int $i, string $word): bool {
    $n = strlen($word);
    if ($i + $n > strlen($s) || strcasecmp(substr($s, $i, $n), $word) !== 0) {
        return false;
    }
    $ident = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_$';
    $before = $i > 0 ? $s[$i - 1] : '';
    $after = $i + $n < strlen($s) ? $s[$i + $n] : '';
    if ($before !== '' && strpos($ident, $before) !== false) {
        return false;
    }
    if ($after !== '' && strpos($ident, $after) !== false) {
        return false;
    }
    return true;
}

function ec_sql_tuples(string $stmt): int {
    $len = strlen($stmt);
    $i = 0;
    $inStr = false;
    $esc = false;
    $start = null;
    while ($i < $len) {
        $c = $stmt[$i];
        $n = $i + 1 < $len ? $stmt[$i + 1] : '';
        if ($inStr) {
            if ($esc) {
                $esc = false;
            } elseif ($c === '\\') {
                $esc = true;
            } elseif ($c === "'" && $n === "'") {
                $i += 2;
                continue;
            } elseif ($c === "'") {
                $inStr = false;
            }
            $i++;
            continue;
        }
        if ($c === "'") {
            $inStr = true;
            $i++;
            continue;
        }
        if ($c === '`') {
            $i++;
            while ($i < $len) {
                if ($stmt[$i] === '`' && ($i + 1 < $len && $stmt[$i + 1] === '`')) {
                    $i += 2;
                    continue;
                }
                if ($stmt[$i] === '`') {
                    $i++;
                    break;
                }
                $i++;
            }
            continue;
        }
        if (ec_sql_keyword_at($stmt, $i, 'VALUES')) {
            $start = $i + 6;
            break;
        }
        $i++;
    }
    if ($start === null) {
        throw new RuntimeException('INSERT statement has no VALUES list.');
    }
    $n = 0;
    $depth = 0;
    $inStr = false;
    $esc = false;
    for ($i = $start; $i < $len; $i++) {
        $c = $stmt[$i];
        $next = $i + 1 < $len ? $stmt[$i + 1] : '';
        if ($inStr) {
            if ($esc) {
                $esc = false;
            } elseif ($c === '\\') {
                $esc = true;
            } elseif ($c === "'" && $next === "'") {
                $i++;
            } elseif ($c === "'") {
                $inStr = false;
            }
            continue;
        }
        if ($c === "'") {
            $inStr = true;
            continue;
        }
        if ($c === '(') {
            if ($depth === 0) {
                $n++;
            }
            $depth++;
        } elseif ($c === ')') {
            if ($depth === 0) {
                throw new RuntimeException('SQL dump has unbalanced values.');
            }
            $depth--;
        }
    }
    if ($inStr || $depth !== 0) {
        throw new RuntimeException('SQL dump is truncated or incomplete.');
    }
    return $n;
}

function ec_phpmyadmin_box_receipt(array $r, array $parsed): void {
    $name = $r['box_download_file'] ?? '';
    $fileSha = $r['box_download_file_sha256'] ?? '';
    if (!is_string($name) || !preg_match('/^box-download-[a-zA-Z0-9-]+\.json$/D', $name) || !is_string($fileSha)) {
        throw new RuntimeException('Native box download receipt missing.');
    }
    $path = private_store() . '/' . $name;
    if (is_link($path) || !is_file($path) || !hash_equals($fileSha, hash_file('sha256', $path))) {
        throw new RuntimeException('Box download receipt hash mismatch.');
    }
    $e = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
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
    if ($e['server_archive_path'] !== $r['full_backup_server_file'] || !hash_equals($parsed['sha256'], (string) $e['sha256']) || (int) $e['bytes'] !== $parsed['bytes'] || strtolower((string) $e['gzip_crc32']) !== $parsed['crc'] || (int) $e['tables'] !== 61 || (int) $e['rows'] !== $parsed['rows']) {
        throw new RuntimeException('Box download receipt does not match the phpMyAdmin archive.');
    }
    if ($e['pc_copy'] !== 'deferred' || $e['owner_reference'] !== 't2539u' || $e['obligation'] !== 'Copy this same archive to the owner machine later. PC hash is not verified.' || !is_string($e['box_path'])) {
        throw new RuntimeException('Deferred PC copy obligation is not recorded.');
    }
    if (!preg_match('/^box-hash-[a-zA-Z0-9-]+\.txt$/D', (string) $e['raw_output_file'])) {
        throw new RuntimeException('Invalid box hash output name.');
    }
    $raw = private_store() . '/' . $e['raw_output_file'];
    if (is_link($raw) || !is_file($raw) || !is_string($e['raw_output_sha256']) || !hash_equals($e['raw_output_sha256'], hash_file('sha256', $raw)) || strpos(strtolower((string) file_get_contents($raw)), $parsed['sha256']) === false) {
        throw new RuntimeException('Box native hash result missing/hash mismatch.');
    }
}
