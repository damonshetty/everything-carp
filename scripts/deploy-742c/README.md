Spring Heath #742 concessions, DATA ONLY (Damon approved 4 Nov 11:05 UK). No theme change; expects live theme 1.6.63.
Upload ec-data-742c.php to IONOS /public (sha256 in SHA256SUMS.txt). Token in token.txt (never print). Expires 6 h after first use, hard cap 24 h after build.
Changes 4 columns (only if live equals spec742c.json "old"): price_notes (Eccleston part -> 'day ticket £10, father and son (under-16) £15, evening (5pm to dusk) £8; cabin residents free.'), concession_price 8.00 -> 15.00, concessions_notes -> 'Father and son (under-16) £15 (Eccleston Pool)', research_notes (internal, not shown) + owner-reported source note.
Order: sh live.sh step=check out-live/check.txt ; step=backup ; step=download out-live/<name>.sql.gz (clean) ; STOP: copy to PC + Get-FileHash ; step=dry ; step=apply ; step=verify ; step=cleanup. Rollback: step=rollback (dry) then "step=rollback&apply=1".
Rehearsed on :8092 4 Nov: guard SKIP on mismatch, dry/apply/verify ALL OK, rollback restore OK.
