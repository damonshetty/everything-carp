<?php
const PAYLOAD_SHA = '8b2c5fd097b840790423a3bc08be3a8adee36a6bb1778ea128ecfd6626aecb21';
require __DIR__ . '/owner-display-qa-waiver.php';
$ok = array(
    'reference' => 't2510u',
    'date' => '2026-11-08T14:17:00Z',
    'payload_sha256' => PAYLOAD_SHA,
    'scope' => 'optional-display-qa-only',
);
$cases = array(
    'missing waiver' => array(array('theme_QA_released' => false), false),
    'empty reference' => array(array('theme_QA_released' => false, 'owner_display_qa_waiver' => array('reference' => '', 'date' => $ok['date'], 'payload_sha256' => PAYLOAD_SHA, 'scope' => $ok['scope'])), false),
    'empty date' => array(array('theme_QA_released' => false, 'owner_display_qa_waiver' => array('reference' => 't2510u', 'date' => '', 'payload_sha256' => PAYLOAD_SHA, 'scope' => $ok['scope'])), false),
    'wrong reference' => array(array('theme_QA_released' => false, 'owner_display_qa_waiver' => array('reference' => 'other', 'date' => $ok['date'], 'payload_sha256' => PAYLOAD_SHA, 'scope' => $ok['scope'])), false),
    'wrong date' => array(array('theme_QA_released' => false, 'owner_display_qa_waiver' => array('reference' => 't2510u', 'date' => '2026-11-08T15:38:00Z', 'payload_sha256' => PAYLOAD_SHA, 'scope' => $ok['scope'])), false),
    'wrong payload' => array(array('theme_QA_released' => false, 'owner_display_qa_waiver' => array('reference' => 't2510u', 'date' => $ok['date'], 'payload_sha256' => str_repeat('a', 64), 'scope' => $ok['scope'])), false),
    'wrong scope' => array(array('theme_QA_released' => false, 'owner_display_qa_waiver' => array('reference' => 't2510u', 'date' => $ok['date'], 'payload_sha256' => PAYLOAD_SHA, 'scope' => 'skip-backup')), false),
    'exact waiver' => array(array('theme_QA_released' => false, 'owner_display_qa_waiver' => $ok), true),
    'theme flag still accepted' => array(array('theme_QA_released' => true), true),
);
$fail = 0;
foreach ($cases as $name => $case) {
    $got = ec_display_qa_gate($case[0]);
    if ($got !== $case[1]) {
        fwrite(STDERR, "FAIL $name\n");
        $fail++;
    }
}
$runner = file_get_contents(__DIR__ . '/out/ec-data-review-499-DISABLED.php');
$need = array(
    'const RELEASE_ENABLED = false;',
    "const TOKEN_SHA = 'TOKEN_NOT_PROVISIONED';",
    'const EXPIRES = 0;',
    'empty($r[\'peer_review_id\'])',
    '($r[\'PC_copy_hash_verified\']??false)!==true',
    '($r[\'full_database_backup_attested\']??false)!==true',
    'verified_backup($r)',
    'operator_pc_evidence($r)',
    'PROTECTED_IDS',
    'CAS row-count failure',
    'function ec_display_qa_gate',
    "return \$ref === 't2510u'",
);
foreach ($need as $s) {
    if (!str_contains($runner, $s)) {
        fwrite(STDERR, "MISSING $s\n");
        $fail++;
    }
}
$old = file_get_contents(__DIR__ . '/out/ec-data-review-1154-DISABLED.php');
if (!str_contains($old, '($r[\'theme_QA_released\']??false)!==true')) {
    fwrite(STDERR, "511 runner gate changed\n");
    $fail++;
}
if ($fail) exit(1);
echo "PASS $fail fail " . count($cases) . " cases\n";
