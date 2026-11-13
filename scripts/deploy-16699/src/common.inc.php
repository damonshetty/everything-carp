<?php
/* ---- shared guards (theme runner). PHP 7.4+ compatible. ---- */
function ec_out(array $x, int $code = 200): void {
    if ($code !== 200) { http_response_code($code); }
    echo json_encode($x, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
function ec_fail(string $msg, int $code = 409, array $extra = array()): void {
    ec_out(array_merge(array('ok' => false, 'error' => $msg, 'changed' => false), $extra), $code);
}
/* Absolute, canonical, no symlink anywhere on the path, outside the web root. */
function ec_private_path(string $p, bool $dir): string {
    if ($p === '' || $p[0] !== '/' || strpos($p, "\0") !== false || preg_match('#(?:^|/)\.\.?(?:/|$)#', $p)) {
        throw new RuntimeException('Private path rejected: ' . $p);
    }
    $p = rtrim($p, '/');
    $walk = '';
    foreach (explode('/', ltrim($p, '/')) as $part) {
        if ($part === '') { throw new RuntimeException('Noncanonical private path.'); }
        $walk .= '/' . $part;
        if (is_link($walk)) { throw new RuntimeException('Symlink on private path: ' . $walk); }
    }
    $real = realpath($p);
    if ($real === false || $real !== $p || ($dir ? !is_dir($p) : !is_file($p))) {
        throw new RuntimeException('Private ' . ($dir ? 'directory' : 'file') . ' missing or not canonical: ' . $p);
    }
    $base = rtrim(EXTERNAL_PRIVATE_BASE, '/');
    if ($real !== $base && strpos($real . '/', $base . '/') !== 0) {
        throw new RuntimeException('Path is outside the private base.');
    }
    foreach (array(EXPECTED_DOCROOT, EXPECTED_ABSPATH) as $root) {
        $root = rtrim($root, '/');
        if ($real === $root || strpos($real . '/', $root . '/') === 0) {
            throw new RuntimeException('Private path is inside the web root.');
        }
    }
    return $real;
}
function ec_job_dir(): string {
    $d = ec_private_path(JOB_DIR, true);
    if ((fileperms($d) & 0077) !== 0 || !is_writable($d)) {
        throw new RuntimeException('Job dir must be mode 700 and writable: ' . $d);
    }
    return $d;
}
function ec_job_write(string $name, string $bytes): array {
    if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,80}$/D', $name)) { throw new RuntimeException('Bad job file name.'); }
    $d = ec_job_dir();
    $f = $d . '/' . $name;
    if (file_exists($f) || is_link($f)) { throw new RuntimeException('Job file already exists (never overwritten): ' . $name); }
    $tmp = $d . '/.' . $name . '.' . bin2hex(random_bytes(4));
    $old = umask(0077);
    $ok = file_put_contents($tmp, $bytes, LOCK_EX);
    umask($old);
    if ($ok !== strlen($bytes)) { @unlink($tmp); throw new RuntimeException('Job file write failed.'); }
    chmod($tmp, 0600);
    if (!rename($tmp, $f)) { @unlink($tmp); throw new RuntimeException('Job file rename failed.'); }
    $sha = hash_file('sha256', $f);
    if (!hash_equals(hash('sha256', $bytes), $sha)) { throw new RuntimeException('Job file readback mismatch.'); }
    return array('file' => $f, 'sha256' => $sha, 'bytes' => strlen($bytes));
}
function ec_job_read(string $name, string $sha = ''): string {
    if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,80}$/D', $name)) { throw new RuntimeException('Bad job file name.'); }
    $f = ec_private_path(ec_job_dir() . '/' . $name, false);
    $b = file_get_contents($f);
    if ($b === false) { throw new RuntimeException('Job file unreadable: ' . $name); }
    if ($sha !== '' && !hash_equals($sha, hash('sha256', $b))) { throw new RuntimeException('Job file hash mismatch: ' . $name); }
    return $b;
}
function ec_lock() {
    $old = umask(0077);
    $h = fopen(ec_job_dir() . '/.lock', 'c');
    umask($old);
    if (!$h || !flock($h, LOCK_EX | LOCK_NB)) { throw new RuntimeException('Another step is running (lock busy).'); }
    return $h;
}
function ec_install_guard(): void {
    $doc = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $own = realpath(__DIR__);
    if ($doc === false || $own === false || $doc !== EXPECTED_DOCROOT || $own !== EXPECTED_ABSPATH) {
        ec_fail('INSTALL_LAYOUT_MISMATCH');
    }
    if (!is_file($own . '/wp-load.php') || !hash_equals(EXPECTED_INSTALL_SHA256, (string) hash_file('sha256', $own . '/wp-load.php'))) {
        ec_fail('WP_LOAD_HASH_MISMATCH');
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host !== EXPECTED_REQUEST_HOST) { ec_fail('HOST_MISMATCH'); }
}
/* ---- fresh phpMyAdmin backup gate (pins come from the box-side receipt of the real export) ---- */
function ec_backup_gate(): array {
    static $done = null;
    if ($done !== null) { return $done; }
    if (BACKUP_FILE === '' || !preg_match('/^[0-9a-f]{64}$/D', BACKUP_SHA256) || BACKUP_BYTES < 1024 || BACKUP_TABLES < 1) {
        throw new RuntimeException('Backup receipt pins are not filled in this build.');
    }
    $b = ec_private_path(BACKUP_FILE, false);
    if (!preg_match('/\.sql\.gz$/D', $b) || (fileperms($b) & 0077) !== 0) {
        throw new RuntimeException('Backup must be a private .sql.gz with mode 600.');
    }
    if (filesize($b) !== BACKUP_BYTES || !hash_equals(BACKUP_SHA256, hash_file('sha256', $b))) {
        throw new RuntimeException('Backup size or sha256 does not match the receipt.');
    }
    $gz = ec_gzip_sql($b);
    if (!preg_match('/^-- Generation Time: ([A-Z][a-z]{2} \d{2}, \d{4}) at (\d{2}:\d{2} [AP]M)$/m', substr($gz['sql'], 0, 600), $m)) {
        throw new RuntimeException('phpMyAdmin Generation Time header missing.');
    }
    $gen = DateTime::createFromFormat('!M d, Y h:i A', $m[1] . ' ' . $m[2], new DateTimeZone('UTC'));
    if (!$gen || $gen->format('Y-m-d\TH:i\Z') !== BACKUP_EXPORT_GMT) {
        throw new RuntimeException('Backup Generation Time does not match the receipt.');
    }
    $age = time() - $gen->getTimestamp();
    if ($age > BACKUP_MAX_AGE_S || $age < -300) {
        throw new RuntimeException('Backup is older than the allowed age (' . BACKUP_MAX_AGE_S . 's): age ' . $age . 's. Take a fresh phpMyAdmin export.');
    }
    ec_optional_dump_identity($gz['sql']);
    if (preg_match('/^-- Database:\s+`([^`]+)`/m', $gz['sql'], $dm) !== 1 || $dm[1] !== BACKUP_DATABASE) {
        throw new RuntimeException('Dump database is not ' . BACKUP_DATABASE . '.');
    }
    $inv = ec_sql_dump_inventory($gz['sql']);
    $names = $inv['names'];
    sort($names, SORT_STRING);
    if ($inv['tables'] !== BACKUP_TABLES || $inv['rows'] !== BACKUP_ROWS || !hash_equals(BACKUP_NAMES_SHA256, hash('sha256', implode("\n", $names) . "\n"))) {
        throw new RuntimeException('Backup table/row inventory does not match the receipt.');
    }
    if (!preg_match('/COMMIT;\s*(?:\/\*![^*]*\*\/;\s*)*$/', substr($gz['sql'], -2000))) {
        throw new RuntimeException('Backup does not end with the phpMyAdmin COMMIT tail.');
    }
    unset($gz);
    $done = array('ok' => true, 'file' => $b, 'sha256' => BACKUP_SHA256, 'bytes' => BACKUP_BYTES, 'tables' => BACKUP_TABLES, 'rows' => BACKUP_ROWS,
        'generation_time_utc' => BACKUP_EXPORT_GMT, 'age_minutes' => (int) floor($age / 60), 'minutes_left' => (int) floor((BACKUP_MAX_AGE_S - $age) / 60));
    return $done;
}
