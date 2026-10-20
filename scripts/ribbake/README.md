# Data fix: Rib Valley + Bake (approved by Damon 20 Oct 2026). No theme change. NOT run on live yet.

Upload only `ec-ribbake.php` to /public (next to wp-load.php). The token is in token.txt; never print it. Live must already be on theme 1.6.15.

## Changes (embedded in the runner as changes.json, with a sha256 check)

### Rib Valley Fishing Lakes (524)
Source: official https://www.ribvalleyfishinglakes.co.uk/tickets-and-prices, checked 20 Oct.
- night_fishing: yes (filled only if empty)
- night_fishing_filter: No -> Yes. Approved overwrite, done only if it's currently "No" or empty.
- night_session: £34. This is the "night" price field.
- night_fishing_notes: "Coarse prices rise from 1 January 2027 (official website)." (filled only if empty)
- concessions_notes: "Concession (junior up to and including 16, senior 65 and over): 1 rod £12, 2 rods £16, 3 rods £18; night £29 (official website)." (filled only if empty)
  - There is no separate night-concession price field, so the £29 goes in this note.
- Day prices, each filled only if empty (otherwise the check shows the live value against the official one):
  - day_1rod £14
  - day_2rod £17
  - day_3rod £19

- price_notes: removes only the clause "; coarse day prices for Rib and Westmill lakes are not published on the pages read" (approved 20 Oct). It now reads "Tickets booked online or paid bankside to the bailiff. Millennium Lake is coarse-only ...".

### Bake Fishing Lakes (729)
- price_notes: removes only the sentence "Day-ticket prices not readable on the official price page – confirm with the fishery." (plain hyphen or en/em dash). The rest of the note is unchanged.

## Steps (`?t=TOKEN&step=`)
1. check
   - Expect PLAN=10 (of 10) on the current live data.
   - Stop on CHECK, MISSING or ERR rows.
2. backup, then download
   - The sha256 must match.
   - Copy the download to DamonErazer `C:\Users\damon\Downloads\UKFD-backup\` and check it with Get-FileHash.
3. apply
   - Refuses without a backup under 2 hours old.
   - Saves `ec-db-backups/ribbake-before-<stamp>.json` and `ribbake-revert-<stamp>.sql`.
   - Expect `updated 10 of 10 rows`.
4. verify
   - Expect DONE=10 and `OK nothing left to apply`.
5. cleanup
   - Deletes the runner. The runner URL then returns 404.

The runner expires 6 hours after upload.

## Rollback
Run `ribbake-revert-<stamp>.sql` in phpMyAdmin. It only resets rows that still hold the new value. This was tested locally.

## Local test (port 8092, theme 1.6.15 with the 1.6.15 fills, like live)
- check: PLAN=10.
- apply with only a backup older than 2 hours: refused.
- backup and download: the sha256 matched.
- apply: 10 of 10 updated.
- apply again: nothing to change.
- verify: DONE=10, OK.
- Revert SQL: restored every row, after which check showed PLAN=10 again.
- Not-empty skip test (day_1rod set to 15): `SKIPPED-NOT-EMPTY ... live has "15.00" (official: 14)`.
- En-dash version of the Bake sentence: still matched.
- Pages after re-applying:
  - Rib Valley shows night fishing allowed, £34, £29, £14 and the 2027 note.
  - Bake no longer shows "not readable".
- cleanup: runner deleted.

Rebuilt 20 Oct at about 18:40 BST with the Rib Valley price-notes change and a new token.
