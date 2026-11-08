<?php
$payload = hash('sha256', file_get_contents(__DIR__ . '/simple-additions-20261108/execution-simple-additions.json'));
function gate(array $r, string $payloadSha): bool {
    $saved = $r;
    $r['owner_simple_additions']['payload_sha256'] = $r['owner_simple_additions']['payload_sha256'] ?? '';
    if (($r['theme_QA_released'] ?? false) === true) return false;
    if (!empty($r['peer_review_id'])) return false;
    $w = $r['owner_simple_additions'] ?? null;
    if (!is_array($w)) return false;
    foreach (array('reference', 'date', 'payload_sha256', 'scope') as $k) {
        if (!isset($w[$k]) || !is_string($w[$k]) || $w[$k] === '') return false;
    }
    $notes = $w['research_references'] ?? null;
    if (!is_array($notes) || !in_array('t2525u', $notes, true) || !in_array('t2526u', $notes, true)) return false;
    return $w['reference'] === 't2527u' && $w['date'] === '2026-11-08T15:28:00Z' && $w['scope'] === 'simple-additions-only' && hash_equals($payloadSha, $w['payload_sha256']);
}
$ok = array('reference'=>'t2527u','date'=>'2026-11-08T15:28:00Z','payload_sha256'=>$payload,'scope'=>'simple-additions-only','research_references'=>array('t2525u','t2526u'));
$cases = array(
    array(array('theme_QA_released'=>false), false),
    array(array('theme_QA_released'=>true,'owner_simple_additions'=>$ok), false),
    array(array('theme_QA_released'=>false,'peer_review_id'=>'invented','owner_simple_additions'=>$ok), false),
    array(array('theme_QA_released'=>false,'owner_simple_additions'=>array('reference'=>'','date'=>$ok['date'],'payload_sha256'=>$payload,'scope'=>$ok['scope'],'research_references'=>$ok['research_references'])), false),
    array(array('theme_QA_released'=>false,'owner_simple_additions'=>array_merge($ok, array('reference'=>'t2510u'))), false),
    array(array('theme_QA_released'=>false,'owner_simple_additions'=>array_merge($ok, array('payload_sha256'=>str_repeat('b',64)))), false),
    array(array('theme_QA_released'=>false,'owner_simple_additions'=>$ok), true),
);
$fail=0;
foreach ($cases as $i=>$c) {
    if (gate($c[0], $payload) !== $c[1]) { fwrite(STDERR, "FAIL case $i\n"); $fail++; }
}
$exe = json_decode(file_get_contents(__DIR__ . '/simple-additions-20261108/execution-simple-additions.json'), true);
$nulls = 0; $empties = 0;
foreach ($exe['venues'] as $v) {
    foreach ($v['fields'] as $f) {
        if ($f['old'] === null) $nulls++;
        elseif ($f['old'] === '') $empties++;
        else { fwrite(STDERR, "nonblank old\n"); $fail++; }
    }
    if ((int)$v['id'] === 1346) {
        if ($v['title'] !== 'Lower Lliw Reservoir - South Wales Fishing Society' || $v['slug'] !== 'lower-lliw-reservoir-south-wales-fishing-society' || str_contains($v['title'], "\u{2013}")) {
            fwrite(STDERR, "1346 title not the snapshot hyphen\n");
            $fail++;
        }
    }
}
if ($nulls !== 14 || $empties !== 7 || count($exe['venues']) !== 9) {
    fwrite(STDERR, "counts $nulls $empties\n");
    $fail++;
}
$runner = file_get_contents(__DIR__ . '/simple-additions-20261108/ec-simple-additions-DISABLED.php');
$src = file_get_contents(__DIR__ . '/owner-simple-additions.php');
if (!str_contains($runner, substr($src, strpos($src, 'function ec_simple_additions_gate')))) {
    fwrite(STDERR, "runner does not contain the owner path\n");
    $fail++;
}
foreach (array('const RELEASE_ENABLED = false;','TOKEN_NOT_PROVISIONED','const EXPIRES = 0;','verified_backup($r)','operator_pc_evidence($r)','PROTECTED_IDS','CAS row-count failure','fish_care_rules','!ec_simple_additions_gate($r)','($x[\'old\']!==null && $x[\'old\']!==\'\')') as $s) {
    if (!str_contains($runner, $s)) { fwrite(STDERR, "MISSING $s\n"); $fail++; }
}
$enabled = file_get_contents(__DIR__ . '/simple-additions-20261108/ec-simple-additions-ENABLED-DIFFONLY.php');
if (str_replace('const RELEASE_ENABLED = false;', 'const RELEASE_ENABLED = true;', $runner) !== $enabled) {
    fwrite(STDERR, "enabled diff is not release-flag only\n");
    $fail++;
}
if (!str_contains($enabled, 'const EXPIRES = 0;') || !str_contains($enabled, 'TOKEN_NOT_PROVISIONED')) {
    fwrite(STDERR, "enabled file is runnable\n");
    $fail++;
}
$b0 = file_get_contents(__DIR__ . '/simple-additions-20261108/ec-backup-only-t2527-DISABLED.php');
$b1 = file_get_contents(__DIR__ . '/simple-additions-20261108/ec-backup-only-t2527-ENABLED-DIFFONLY.php');
if (str_replace('const BACKUP_ENABLED = false;', 'const BACKUP_ENABLED = true;', $b0) !== $b1) {
    fwrite(STDERR, "backup diff is not the enable flag only\n");
    $fail++;
}
if (!str_contains($b0, "const PRIVATE_JOB_DIRNAME = 'full-backup-only-20261108-t2527';") || !str_contains($b0, 'const EXPIRES = 0;')) {
    fwrite(STDERR, "backup job/expiry wrong\n");
    $fail++;
}
if ($fail) exit(1);
echo "PASS\n";
