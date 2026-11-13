# deploy-16699 — theme 1.6.69.8 -> 1.6.69.9 + restore 4 location rows

Runner steps (token in X-EC-Deploy-Token; never in the URL):
check -> deploy -> verify -> locrestore (dry run) -> locrestore&apply=1 -> typed live verify -> cleanup -> 404 check -> journals.

- deploy: theme only; old theme kept as ukfd-child-bak-<stamp>-pre16699; rollback step available.
- locrestore: inserts wp_geodir_post_locations 3472 Denbigh, 3517 Merthyr Tydfil, 3518 Risca, 3519 Newport (Wales)
  with the exact 12:14 GMT values, only if absent; refuses unless theme is 1.6.69.9 (report-only prune), the
  count is 826 and no row is held; journal + cache purge of the town/county/venue pages. locundo removes only rows
  still equal to the inserted values.
- Backup gate: phpMyAdmin export 15:08 GMT (sha d4fdb0b2…), max age 2 h.
- Rehearsed end to end on the test copy (127.0.0.1:8092) on 13 Nov 2026: 826 -> 830, table checksum equal to 12:14.
- Rolling the theme back to 1.6.69.8 brings back the old automatic prune that deleted these towns.

Tokens and configured runners stay on the box (deploy/private-tokens, 600); not in git.
