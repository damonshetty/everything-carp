<?php
/**
 * Owner path for t2527u. Facts already read on official sources, per t2525u and t2526u.
 * theme_QA_released stays false. This does not invent a peer-review id and does not waive
 * backup, PC evidence, CAS, protected ids, noindex, token, expiry, or RELEASE_ENABLED.
 */
function ec_simple_additions_gate(array $r): bool {
    if (($r['theme_QA_released'] ?? false) === true) {
        return false;
    }
    if (!empty($r['peer_review_id'])) {
        return false;
    }
    $w = $r['owner_simple_additions'] ?? null;
    if (!is_array($w)) {
        return false;
    }
    foreach (array('reference', 'date', 'payload_sha256', 'scope') as $k) {
        if (!isset($w[$k]) || !is_string($w[$k]) || $w[$k] === '') {
            return false;
        }
    }
    $notes = $w['research_references'] ?? null;
    if (!is_array($notes) || !in_array('t2525u', $notes, true) || !in_array('t2526u', $notes, true)) {
        return false;
    }
    return $w['reference'] === 't2527u'
        && $w['date'] === '2026-11-08T15:28:00Z'
        && $w['scope'] === 'simple-additions-only'
        && hash_equals(PAYLOAD_SHA, $w['payload_sha256']);
}
