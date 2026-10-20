# Deploy 1.6.17: stay fixes + Glamping & pods + river switch + 9 river venues

Prepared 21 Oct 2026 about 00:35 BST. Damon approved it on 21 Oct ("Yes, back up and deploy both"). NOT run on live yet.

## Source
- GitHub main `7fa4a03` (river switch) on merge `72bd80d` of drafts-1617 `bf49809`, on top of `21e02c7` (live 1.6.16).
- Theme 1.6.17: Glamping & pods chip (?glamp=yes), reviewer stay fixes, bivvy hint, phone chip row, matching counts,
  plus Settings > Everything Carp "Show river venues" (option ukfd_show_rivers, default ON; off hides River Fishing
  venues from search/filters/counts/guides/nearby/River options/sitemap, their pages 302 to /places/ noindex; no data changed).
- stay-1617.json: 13 venues from scripts/stayfix-1617/change-log.csv (ID AND name must match; only missing types added; text only if empty).
- rivers-1617.json: 9 river venues exported from the approved local mockup (post, River Fishing category by slug, tags,
  full detail row, town row). Inserted only if no gd_place has the same title/slug/venue_id; matched by title, never local ID.

## Upload (WordPress root /public)
1. `ec-theme-1617.php`  2. `ukfd-child-1.6.17.zip` (sha256 ecc48474a17deb5604ee3651eb4523d6638e932fd5c8bdbf8313fd7e0ee36b93). Do NOT upload token.txt, *.json, src/, localtest/.

## Steps (replace TOKEN), base https://everythingcarp.co.uk/ec-theme-1617.php?t=TOKEN&step=
1. check: expect 1.6.16 OK, zip sha256 OK, stay PLAN=13, rivers PLAN=9 (any SKIP = already on live, left alone).
2. backup, then download: sha256 must match; copy to DamonErazer C:\Users\damon\Downloads\UKFD-backup\.
3. apply (dry run), then apply&apply=1: stay-before/stay-revert + rivers-added (new live post IDs)/rivers-revert in ec-db-backups.
4. deploy: OK live theme now 1.6.17, old kept as ukfd-child-bak-<stamp>, zip deleted.
5. verify: THEME 1.6.17 OK; ?glamp/?camp/?roof OK, no GBP 0; stay DONE=13; rivers SKIP=9 with each page HTTP 200,
   River Fishing, water river, carp yes, GBP 0 none; search Medway (2) and Windsor (1) FOUND.
6. cleanup: runner deleted (then 404). Expires 6 hours after upload; 404 without the token.

## Rollback
Theme: rename ukfd-child-bak-<stamp> back. Stay: stay-revert-<stamp>.sql. Rivers: rivers-revert-<stamp>.sql (deletes only the
inserted IDs + town rows it created), then recount terms. Or just untick "Show river venues". Full: the step-2 backup.

## Local test (port 8092), results in localtest/*.txt
Local DB dumped (localtest/pre), fresh copy loaded from the pre-1617 local backup (1,292 venues, stay rows unchanged), theme 1.6.16 (git 21e02c7).
No token = 404; deploy/apply without a fresh backup refused; backup + download sha256 match; apply stay 13/13, rivers 9/9 (+4 town rows);
again = DONE 13 / SKIP 9; deploy OK; verify all OK (glamp 7, camp 116, roof 104); inserted rows identical to the mockup (0 mismatches);
both revert SQLs restored 1,292 venues / old types / 978 town rows; re-apply OK; cleanup -> 404.
Local DB restored from the dump; theme left at 1.6.17 (identical to main 7fa4a03). River switch tested on and off: shots-1617/river-toggle-*.png.
