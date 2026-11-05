1.6.69 kit (5 Nov 2026, Damon approved backup+deploy, t2257u): live 1.6.68 -> 1.6.69.

Theme only: inc/venue.php shows one short gapline ("Some details aren't listed yet. Know more? Report a change") when 4+ fields missing; review list/form only when the venue has comments. style.css 1.6.69. mu-plugin ukfd-stats.php 1.5.0 unchanged. New verify (part 2): Annbank gapline + no empty form; Oak Spring Lake no empty form.

Data (after deploy, dry then &apply=1; uses live home_url()/get_permalink — never 127.0.0.1):
- B, F: already applied in 1.6.68; re-run is a guarded no-op (only "already excluded" / "already noindex, ensured")
- A/C/E: same guarded no-ops as 1.6.68 if already done

No DB replace. No venues deleted. Switches stay OFF (check confirms).

Upload to IONOS /public: ec-theme-1669.php + ukfd-child-1.6.69.zip (sha256 in SHA256SUMS.txt). Token in token.txt (never print).

Order: sh src/live.sh "step=check" out-live/check.txt (must say THEME live 1.6.68 OK, mu-plugin 1.5.0 unchanged) -> step=backup -> step=download out-live/<name>.sql.gz (CopyFromBox to PC C:\Users\damon\Downloads\UKFD-backup\<file> + Get-FileHash) -> step=deploy -> step=data (dry) -> step=data&apply=1 -> verify&part=1..4 -> cleanup. Rollback: step=rollback then step=rollback&apply=1.
