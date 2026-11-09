<?php
$dir = __DIR__ . '/blank-additions-193-20261109';
$payload = hash('sha256', file_get_contents($dir . '/execution-blank193.json'));
$source = '60cdd591f99208cd458b1e4859b8f9a55d796d70a234c8b1128fadc0717f8c3f';
function gate193(array $r, string $payloadSha, string $source): bool {
    if (($r['theme_QA_released'] ?? false) === true) return false;
    if (!empty($r['peer_review_id'])) return false;
    if (($r['approved_theme_version'] ?? '') !== '1.6.69.2') return false;
    $w = $r['owner_blank_additions'] ?? null;
    if (!is_array($w)) return false;
    foreach (array('reference', 'date', 'reconfirmed_reference', 'payload_sha256', 'source_payload_sha256', 'scope') as $k) {
        if (!isset($w[$k]) || !is_string($w[$k]) || $w[$k] === '') return false;
    }
    return $w['reference'] === 't2532u' && $w['date'] === '2026-11-08T16:27:00Z' && $w['reconfirmed_reference'] === 't2537u' && $w['scope'] === 'blank-additions-193' && hash_equals($payloadSha, $w['payload_sha256']) && hash_equals($source, $w['source_payload_sha256']);
}
$ok = array('reference'=>'t2532u','date'=>'2026-11-08T16:27:00Z','reconfirmed_reference'=>'t2537u','payload_sha256'=>$payload,'source_payload_sha256'=>$source,'scope'=>'blank-additions-193');
$base = array('theme_QA_released'=>false,'approved_theme_version'=>'1.6.69.2','owner_blank_additions'=>$ok);
$fail = 0;
if (!gate193($base, $payload, $source)) { fwrite(STDERR, "good gate\n"); $fail++; }
if (gate193(array('theme_QA_released'=>false,'peer_review_id'=>'invented','approved_theme_version'=>'1.6.69.2','owner_blank_additions'=>$ok), $payload, $source)) { fwrite(STDERR, "peer\n"); $fail++; }
if (gate193(array('theme_QA_released'=>false,'approved_theme_version'=>'1.6.69.2','owner_blank_additions'=>array_merge($ok, array('reconfirmed_reference'=>'t2532u'))), $payload, $source)) { fwrite(STDERR, "reconfirm\n"); $fail++; }
$exe = json_decode(file_get_contents($dir . '/execution-blank193.json'), true);
$nulls = 0; $empties = 0; $prot = array(742,342,1721,1375,1395,1360);
$seen327 = false;
foreach ($exe['venues'] as $v) {
    if (in_array($v['id'], $prot, true) || $v['post_type'] !== 'gd_place' || $v['post_status'] !== 'publish') { fwrite(STDERR, "identity\n"); $fail++; }
    if ((int) $v['id'] === 327) {
        $seen327 = $v['title'] === "Gabriel's Fishery" && $v['slug'] === 'gabriels-fishery';
    }
    foreach ($v['fields'] as $name => $f) {
        if ($f['old'] === null) $nulls++;
        elseif ($f['old'] === '') $empties++;
        else { fwrite(STDERR, "nonblank\n"); $fail++; }
    }
}
if (!$seen327 || count($exe['venues']) !== 54 || $nulls !== 8 || $empties !== 185 || $exe['snapshot_not_live_CAS'] !== true) { fwrite(STDERR, "counts\n"); $fail++; }
if (hash('sha256', file_get_contents($dir . '/pending-blank-null-additions.json')) !== $source) { fwrite(STDERR, "source\n"); $fail++; }
$runner = file_get_contents($dir . '/ec-blank193-DISABLED.php');
foreach (array('const RELEASE_ENABLED = false;','TOKEN_NOT_PROVISIONED','const EXPIRES = 0;','fish_care_rules", "tackle_rules"','!ec_blank193_gate($r)','ec_blank193_custody($r);','ec_backup_custody($r);','function ec_t2539_gate','2026-11-08T16:27:00Z','t2537u','2026-11-09T00:06:00Z','unlink(__FILE__)','This data helper does not create a backup.','dbs16213252','phpmyadmin_provider','CAS row-count failure','>1800') as $s) {
    if (!str_contains($runner, $s)) { fwrite(STDERR, "missing $s\n"); $fail++; }
}
$enabled = file_get_contents($dir . '/ec-blank193-ENABLED-DIFFONLY.php');
if (str_replace('const RELEASE_ENABLED = false;', 'const RELEASE_ENABLED = true;', $runner) !== $enabled || !str_contains($enabled, 'TOKEN_NOT_PROVISIONED') || !str_contains($enabled, 'const EXPIRES = 0;')) { fwrite(STDERR, "enabled route\n"); $fail++; }
$b0 = file_get_contents($dir . '/ec-backup-only-blank193-DISABLED.php');
$b1 = file_get_contents($dir . '/ec-backup-only-blank193-ENABLED-DIFFONLY.php');
if (str_replace('const BACKUP_ENABLED = false;', 'const BACKUP_ENABLED = true;', $b0) !== $b1) { fwrite(STDERR, "backup diff\n"); $fail++; }
if (!str_contains($b0, "const PRIVATE_JOB_DIRNAME = 'full-backup-only-20261109-blank193';") || str_contains($b0, 'full-backup-only-20261108-t2532') || !str_contains($b0, 'this helper file only') || !str_contains($b0, 'TOKEN_NOT_PROVISIONED')) { fwrite(STDERR, "backup job\n"); $fail++; }
if ($fail) exit(1);
echo "PASS\n";
