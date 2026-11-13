<?php
/* Verbatim from reviewed Essex PMA helper (ec-essex-5cb40ba6a093f1591078.php lines 428-725): gzip CRC/ISIZE walk + phpMyAdmin dump inventory. */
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

