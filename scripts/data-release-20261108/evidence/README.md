# PR4 provenance evidence (offline staging only)

Archive sources/*.txt are byte-for-byte copies of the original enrichment root's sources/*.txt; hashes are in manifest.json. Do not resolve these relative paths from the QA root or runner root without explicitly mapping to this extraction root. No old 522 plan or new 511 files edited. This bundle does not bind itself to a derivative candidate/payload: that remains PR4 work.

Seven sidecar entries: 1332 booking_type/last_checked/source_urls -> next-1332.txt; 520 booking_type -> 520.txt; 539 night_fishing_notes and key_rules -> lbac-rules-pdf.txt as supplementary evidence; 1506 close_season -> ea-southeast-byelaws.txt. Source URLs and exact saved-byte hashes are explicit per file in manifest.json.

1332: capture ledger batch3-fetch.json records request https://www.gwerydlakes.co.uk and final https://www.gwerydlakes.co.uk/. Saved text is homepage-titled and L12 contains Pre booked fishing only. This is NOT an /events/ capture. The homepage URL must accompany this replacement pointer; do not assert /events/ supplied its quote. No /events/ replacement evidence is supplied here.

539: night-pass price/availability and rules are two sources, not one. Rules PDF URL is the club-linked wsimg URL recorded in batch4-pdf-results.json. Age 18+, four nights and 72-hour rules must bind to that PDF, not night-pass page. The night-pass page URL is recovered from existing build_batch009.py mapping; no separate fetch receipt for tidden-night was located in the inspected capture ledgers. Saved text is included with its actual hash; mapping strength is labelled, not invented.

1154: grove-rules-pdf.txt L37-42 supplies direct pole-only/fence rule. grove-water.txt supplies electrification/Network Rail context; do not claim electrification is absent from all official sources. No inferred hazard rationale is needed for the corrected rule.

Eleven held writes (whole-field omission, NOT replacement by blank/NULL): post_content IDs 553,554,555,556,1108,1109,1118,475,480; location_notes IDs 1105,552. crt-stretches-current.txt and next-1106.txt supply public context. CRT L95-97 appears to support 555 including Hayes/Bridge 200; holding it is conservative, not proof of unsourced wording. No private/live DB text or original values included.

QA proposal called the omissions optional and referred to an unsourced reason; reviewer correction supersedes that shorthand. This note records the requested held scope, not an executable omission manifest. Full derivative structured comparison, exact 1154 retained old/new and derivative-bound sidecar remain outside this bundle. Original QA sidecar binds the old 522 baseline and must not be treated as already bound to 511.
