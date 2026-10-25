# ukfd-child 1.6.34 deploy (everythingcarp.co.uk)

Expects live theme **1.6.33**. No database changes.

## Upload to the IONOS web root (same folder as wp-config.php)
- ec-theme-1634.php   (the runner; the token is in token.txt, so never paste it anywhere public)
- ukfd-child-1.6.34.zip
Check against SHA256SUMS.txt first.

## Run in this order (each step: https://everythingcarp.co.uk/ec-theme-1634.php?t=TOKEN&step=...)
1. check     : must show live theme 1.6.33 and zip sha OK
2. backup    : saves the 1.6.33 theme
3. download  : keep the backup locally
4. deploy    : switches to 1.6.34, then clears the ukfd_ caches, the search index and the page cache
5. verify    : checks 1-36 must end "ALL OK" (30-33 privacy from 1.6.33; 34 Nearby box, 35 Similar venues, 36 empty-search box)
6. cleanup   : deletes the runner and the zip. Afterwards the runner URL must return 404.

If verify fails: run step=rollback (a dry run), then step=rollback&apply=1, then verify (it should show NO for 34-36), then cleanup.
