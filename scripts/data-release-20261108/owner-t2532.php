<?php
/**
 * Owner path for t2532u. Self-approval of this blank-addition payload only.
 * theme_QA_released stays false. No peer-review id is invented.
 * Backup, PC evidence, fresh capture, CAS, protected ids, and noindex stay required.
 */
function ec_t2532_gate(array $r): bool {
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
    foreach (array('reference', 'date', 'payload_sha256', 'source_payload_sha256', 'scope') as $k) {
        if (!isset($w[$k]) || !is_string($w[$k]) || $w[$k] === '') {
            return false;
        }
    }
    return $w['reference'] === 't2532u'
        && $w['date'] === '2026-11-08T16:34:00Z'
        && $w['scope'] === 'blank-additions-122'
        && hash_equals(PAYLOAD_SHA, $w['payload_sha256'])
        && hash_equals('78b841c6a8efbdff139465b24f72927a85f869157463fc668baa4d5a1313bd09', $w['source_payload_sha256']);
}
