1.6.68 kit (5 Nov 2026, Damon approved backup+deploy): live 1.6.67 -> 1.6.68.

Theme: /for-venues/* returns 404 while ukfd_for_venues_live is off (stops /for-venues/badge/ hijacking Badgers Wood); badge generator kept; docs/BADGE-URL-TODO.md. mu-plugin ukfd-stats.php 1.5.0 unchanged (same file in zip for runner checks).

Data (after deploy, dry then &apply=1; uses live home_url()/get_permalink — never 127.0.0.1):
- B: add 7 URLs to ukfd_sm_exclude: /places/ + 6 category pages
- F: Yoast noindex on 24 thin venues (0-1 facts), add their live permalinks to ukfd_sm_exclude, save ukfd_thin_noindex_ids (venues stay published; reverse via thin-reverse.php / CSV)
- A/C/E: same guarded no-ops as 1.6.67 if already done

No DB replace. No venues deleted. Switches stay OFF (check confirms).

Upload to IONOS /public: ec-theme-1668.php + ukfd-child-1.6.68.zip (sha256 in SHA256SUMS.txt). Token in token.txt (never print).

Order: sh src/live.sh "step=check" out-live/check.txt (must say THEME live 1.6.67 OK, mu-plugin 1.5.0 unchanged) -> step=backup -> step=download out-live/<name>.sql.gz (CopyFromBox to PC C:\Users\damon\Downloads\UKFD-backup\<file> + Get-FileHash) -> step=deploy -> step=data (dry) -> step=data&apply=1 -> verify&part=1..4 -> cleanup. Rollback: step=rollback then step=rollback&apply=1.
