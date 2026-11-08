<?php
/**
 * Phase-0 metadata probe. Disabled until a parent sets a fresh token hash and a short expiry.
 * It does not load WordPress, does not load the backup library, does not open a database,
 * and does not create directories, change permissions, or write files. It does not read private directory contents.
 * Runtime ABSPATH is UNPROVEN here. One response witnesses only the host that requested it.
 */
declare(strict_types=1);
ini_set('display_errors', '0');

const TOKEN_SHA = 'TOKEN_NOT_PROVISIONED';
const EXPIRES = 0;
const EXPECTED_INSTALL_SHA256 = 'bfdc84087782be7aa13f64deb6fe6762f4c80058d9fa3d27705859716dc5dd11';
const CANDIDATE_PRIVATE_BASE = '';

function ec_phase0_silent(int $status): void {
    http_response_code($status);
    exit;
}

function ec_phase0_inside(string $path, string $root): bool {
    if ($path === '' || $root === '') {
        return false;
    }
    $path = rtrim($path, '/');
    $root = rtrim($root, '/');
    return $path === $root || strpos($path . '/', $root . '/') === 0;
}

function ec_phase0_observation_id(string $which, string $docroot, string $runner, string $wpSha): string {
    return hash('sha256', "phase0\n" . $which . "\n" . $docroot . "\n" . $runner . "\n" . $wpSha);
}

$token = (string) ($_SERVER['HTTP_X_EC_TOKEN'] ?? '');
if (!preg_match('/^[0-9a-f]{64}$/D', TOKEN_SHA) || !hash_equals(TOKEN_SHA, hash('sha256', $token)) || EXPIRES <= 0 || time() > EXPIRES) {
    ec_phase0_silent(404);
}
unset($token);
$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$apex = preg_match('/^everythingcarp\.co\.uk(?::443)?$/D', $host) === 1;
$www = preg_match('/^www\.everythingcarp\.co\.uk(?::443)?$/D', $host) === 1;
if (!$apex && !$www) {
    ec_phase0_silent(409);
}

$runner = realpath(__DIR__);
$docRaw = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
$docReal = $docRaw !== '' ? realpath($docRaw) : false;
$which = $apex ? 'apex' : 'www';
$loadPath = __DIR__ . '/wp-load.php';
$loadLink = is_link($loadPath);
$loadOk = is_file($loadPath) && !$loadLink;
$loadSha = $loadOk ? hash_file('sha256', $loadPath) : null;
$base = array(
    'pinned' => CANDIDATE_PRIVATE_BASE === '' ? null : CANDIDATE_PRIVATE_BASE,
    'metadata_read' => false,
    'contents_read' => false,
    'canonical' => null,
    'is_link' => null,
    'mode' => null,
    'mode_exact_0700' => false,
    'owner_uid' => null,
    'effective_uid' => null,
    'effective_uid_available' => false,
    'owner_matches_effective_uid' => false,
    'writable' => null,
    'outside_this_request_root' => null,
    'error' => null,
);
if (CANDIDATE_PRIVATE_BASE !== '') {
    $base['metadata_read'] = true;
    if (!function_exists('posix_geteuid')) {
        $base['error'] = 'Effective UID is unavailable. Owner check failed closed.';
    } else {
        $euid = posix_geteuid();
        $base['effective_uid'] = $euid;
        $base['effective_uid_available'] = is_int($euid);
        $pin = rtrim(CANDIDATE_PRIVATE_BASE, '/');
        $linked = false;
        $walk = '';
        foreach (explode('/', ltrim($pin, '/')) as $part) {
            if ($part === '') {
                $linked = true;
                break;
            }
            $walk .= '/' . $part;
            if (is_link($walk)) {
                $linked = true;
                break;
            }
        }
        $real = ($pin !== '' && $pin[0] === '/' && !$linked) ? realpath($pin) : false;
        $base['is_link'] = $linked || ($real !== false && $real !== $pin);
        if ($linked || $real === false || $real !== $pin || !is_dir($pin)) {
            $base['error'] = 'Candidate private base is missing, a symlink, or not canonical.';
        } elseif (!is_int($euid)) {
            $base['error'] = 'Effective UID is unavailable. Owner check failed closed.';
        } else {
            $mode = fileperms($real) & 0777;
            $owner = fileowner($real);
            $base['canonical'] = $real;
            $base['mode'] = sprintf('%04o', $mode);
            $base['mode_exact_0700'] = $mode === 0700;
            $base['owner_uid'] = $owner;
            $base['owner_matches_effective_uid'] = $owner === $euid;
            $base['writable'] = is_writable($real);
            $outside = true;
            foreach (array($docReal, $runner) as $root) {
                if (is_string($root) && ec_phase0_inside($real, $root)) {
                    $outside = false;
                }
            }
            $base['outside_this_request_root'] = $outside;
            if (!$base['mode_exact_0700'] || !$base['owner_matches_effective_uid']) {
                $base['error'] = 'Candidate private base must be mode 0700 and owned by the effective process UID.';
            }
        }
    }
}

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');
echo json_encode(array(
    'phase' => 0,
    'status' => 'PHASE0_METADATA',
    'runtime_ABSPATH' => 'UNPROVEN',
    'wordpress_loaded' => false,
    'backup_library_loaded' => false,
    'database_accessed' => false,
    'files_written' => false,
    'request_host' => $host,
    'request_label' => $which,
    'alias_assessed' => false,
    'other_host_observed_by_this_request' => false,
    'dns_or_redirect_is_not_root_proof' => true,
    'runner_realpath' => $runner,
    'document_root_raw' => $docRaw,
    'document_root_realpath' => $docReal,
    'wp_load_path' => $loadPath,
    'wp_load_sha256' => $loadSha,
    'wp_load_sha256_matches_pin' => $loadSha === EXPECTED_INSTALL_SHA256,
    'observation_id' => ($runner && is_string($docReal) && is_string($loadSha))
        ? ec_phase0_observation_id($which, $docReal, $runner, $loadSha)
        : null,
    'private_base' => $base,
    'note' => 'Compare an apex response and a www response of this same file. Install the backup library only outside both document-root realpaths and both runner realpaths, mode 0700, owned by the reported effective UID. This response does not prove the other host.',
), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
