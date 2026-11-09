<?php
/**
 * Owner path for the 193 blank additions.
 * t2532u at 2026-11-08T16:27:00Z authorizes self-approval.
 * t2537u reconfirms that authorization. No minute was supplied for t2537u, so none is stored.
 * theme_QA_released stays false. No peer-review id is invented.
 */
function ec_blank193_gate(array $r): bool {
    if (($r['theme_QA_released'] ?? false) === true) {
        return false;
    }
    if (!empty($r['peer_review_id'])) {
        return false;
    }
    if (($r['approved_theme_version'] ?? '') !== '1.6.69.2') {
        return false;
    }
    $w = $r['owner_blank_additions'] ?? null;
    if (!is_array($w)) {
        return false;
    }
    foreach (array('reference', 'date', 'reconfirmed_reference', 'payload_sha256', 'source_payload_sha256', 'scope') as $k) {
        if (!isset($w[$k]) || !is_string($w[$k]) || $w[$k] === '') {
            return false;
        }
    }
    return $w['reference'] === 't2532u'
        && $w['date'] === '2026-11-08T16:27:00Z'
        && $w['reconfirmed_reference'] === 't2537u'
        && $w['scope'] === 'blank-additions-193'
        && hash_equals(PAYLOAD_SHA, $w['payload_sha256'])
        && hash_equals('60cdd591f99208cd458b1e4859b8f9a55d796d70a234c8b1128fadc0717f8c3f', $w['source_payload_sha256']);
}
