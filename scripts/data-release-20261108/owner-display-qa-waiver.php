<?php
/**
 * Display-QA waiver for payload 8b2c5fd097b840790423a3bc08be3a8adee36a6bb1778ea128ecfd6626aecb21 only.
 * Owner message t2510u, 2026-11-08 14:17 GMT. theme_QA_released stays false.
 * This does not waive peer review, token, expiry, RELEASE_ENABLED, CAS, protected ids,
 * backup, PC evidence, journals, or receipt checks.
 */
function ec_display_qa_gate(array $r): bool {
    if (($r['theme_QA_released'] ?? false) === true) {
        return true;
    }
    $w = $r['owner_display_qa_waiver'] ?? null;
    if (!is_array($w)) {
        return false;
    }
    $ref = $w['reference'] ?? '';
    $date = $w['date'] ?? '';
    $payload = $w['payload_sha256'] ?? '';
    $scope = $w['scope'] ?? '';
    if (!is_string($ref) || $ref === '' || !is_string($date) || $date === '' || !is_string($payload) || $payload === '' || !is_string($scope) || $scope === '') {
        return false;
    }
    return $ref === 't2510u'
        && $date === '2026-11-08T14:17:00Z'
        && $scope === 'optional-display-qa-only'
        && hash_equals(PAYLOAD_SHA, $payload);
}
