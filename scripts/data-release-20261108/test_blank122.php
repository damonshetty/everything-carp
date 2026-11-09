<?php
$exePath = __DIR__ . '/blank-additions-122-20261108/execution-blank122.json';
$payload = hash('sha256', file_get_contents($exePath));
$source = '78b841c6a8efbdff139465b24f72927a85f869157463fc668baa4d5a1313bd09';
function gate(array $r, string $payloadSha, string $source): bool {
    if (($r['theme_QA_released'] ?? false) === true) return false;
    if (!empty($r['peer_review_id'])) return false;
    if (($r['approved_theme_version'] ?? '') !== '1.6.69.2') return false;
    $w = $r['owner_blank_additions'] ?? null;
    if (!is_array($w)) return false;
    foreach (array('reference', 'date', 'payload_sha256', 'source_payload_sha256', 'scope') as $k) {
        if (!isset($w[$k]) || !is_string($w[$k]) || $w[$k] === '') return false;
    }
    return $w['reference'] === 't2532u' && $w['date'] === '2026-11-08T16:27:00Z' && $w['scope'] === 'blank-additions-122' && hash_equals($payloadSha, $w['payload_sha256']) && hash_equals($source, $w['source_payload_sha256']);
}
$ok = array('reference'=>'t2532u','date'=>'2026-11-08T16:27:00Z','payload_sha256'=>$payload,'source_payload_sha256'=>$source,'scope'=>'blank-additions-122');
$base = array('theme_QA_released'=>false,'approved_theme_version'=>'1.6.69.2','owner_blank_additions'=>$ok);
$cases = array(
    array($base, true),
    array(array('theme_QA_released'=>true,'approved_theme_version'=>'1.6.69.2','owner_blank_additions'=>$ok), false),
    array(array('theme_QA_released'=>false,'peer_review_id'=>'invented','approved_theme_version'=>'1.6.69.2','owner_blank_additions'=>$ok), false),
    array(array('theme_QA_released'=>false,'approved_theme_version'=>'1.6.76','owner_blank_additions'=>$ok), false),
    array(array('theme_QA_released'=>false,'approved_theme_version'=>'1.6.69.2','owner_blank_additions'=>array_merge($ok, array('payload_sha256'=>str_repeat('a', 64)))), false),
    array(array('theme_QA_released'=>false,'approved_theme_version'=>'1.6.69.2'), false),
);
$fail = 0;
foreach ($cases as $i => $c) if (gate($c[0], $payload, $source) !== $c[1]) { fwrite(STDERR, "case $i\n"); $fail++; }
$exe = json_decode(file_get_contents($exePath), true);
$nulls = 0; $empties = 0; $prot = array(742,342,1721,1375,1395,1360); $pub = array(55,62,72,253,254,255,1346,1347,1348);
foreach ($exe['venues'] as $v) {
    if (in_array($v['id'], $prot, true) || in_array($v['id'], $pub, true)) { fwrite(STDERR, "excluded id\n"); $fail++; }
    if ($v['post_type'] !== 'gd_place' || $v['post_status'] !== 'publish' || $v['title'] === '' || $v['slug'] === '') { fwrite(STDERR, "identity\n"); $fail++; }
    foreach ($v['fields'] as $f) {
        if ($f['old'] === null) $nulls++;
        elseif ($f['old'] === '') $empties++;
        else { fwrite(STDERR, "nonblank\n"); $fail++; }
        if (!is_string($f['new']) || $f['new'] === '') { fwrite(STDERR, "new\n"); $fail++; }
    }
}
if (count($exe['venues']) !== 67 || $nulls !== 7 || $empties !== 115 || $exe['snapshot_not_live_CAS'] !== true) { fwrite(STDERR, "counts\n"); $fail++; }
if (hash('sha256', file_get_contents(__DIR__ . '/blank-additions-122-20261108/release-payload.json')) !== $source) { fwrite(STDERR, "source hash\n"); $fail++; }
$runner = file_get_contents(__DIR__ . '/blank-additions-122-20261108/ec-blank122-DISABLED.php');
$src = file_get_contents(__DIR__ . '/owner-t2532.php');
if (!str_contains($runner, substr($src, strpos($src, 'function ec_t2532_gate')))) { fwrite(STDERR, "gate missing\n"); $fail++; }
$src9 = file_get_contents(__DIR__ . '/owner-t2539.php');
if (!str_contains($runner, substr($src9, strpos($src9, 'function ec_t2539_gate')))) { fwrite(STDERR, "t2539 missing\n"); $fail++; }
if (!str_contains($runner, 'ec_backup_custody($r);') || !str_contains($runner, 'verified_backup($r);') || !str_contains($runner, 'operator_pc_evidence($r);')) { fwrite(STDERR, "custody split missing\n"); $fail++; }
if (str_contains($runner, '($r[\'PC_copy_hash_verified\']??false)!==true')) { fwrite(STDERR, "old hard PC requirement remains\n"); $fail++; }
foreach (array('const RELEASE_ENABLED = false;','TOKEN_NOT_PROVISIONED','const EXPIRES = 0;','fish_care_rules", "max_stay", "tackle_rules"','This data helper does not create a backup.','!ec_t2532_gate($r)','unlink(__FILE__)') as $s) {
    if (!str_contains($runner, $s)) { fwrite(STDERR, "missing $s\n"); $fail++; }
}
$enabled = file_get_contents(__DIR__ . '/blank-additions-122-20261108/ec-blank122-ENABLED-DIFFONLY.php');
if (str_replace('const RELEASE_ENABLED = false;', 'const RELEASE_ENABLED = true;', $runner) !== $enabled) { fwrite(STDERR, "data diff\n"); $fail++; }
$b0 = file_get_contents(__DIR__ . '/blank-additions-122-20261108/ec-backup-only-t2532-DISABLED.php');
$b1 = file_get_contents(__DIR__ . '/blank-additions-122-20261108/ec-backup-only-t2532-ENABLED-DIFFONLY.php');
if (str_replace('const BACKUP_ENABLED = false;', 'const BACKUP_ENABLED = true;', $b0) !== $b1) { fwrite(STDERR, "backup diff\n"); $fail++; }
if (!str_contains($b0, "const PRIVATE_JOB_DIRNAME = 'full-backup-only-20261108-t2532';") || !str_contains($b0, 'this helper file only') || !str_contains($b0, 'const EXPIRES = 0;') || !str_contains($b0, 'TOKEN_NOT_PROVISIONED')) { fwrite(STDERR, "backup contract\n"); $fail++; }
if (str_contains($b0, 'full-backup-only-20261108-t2527')) { fwrite(STDERR, "old job reused\n"); $fail++; }
if ($fail) exit(1);
echo "PASS\n";
