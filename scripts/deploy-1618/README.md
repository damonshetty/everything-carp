# Deploy 1.6.18: SEO (H2s, H1, thin pages, topic pages, browser caching)

Prepared 21 Oct 2026 about 00:55 BST, rebuilt 00:52 BST with the venue-title change. Damon approved the 4 SEO calls on 21 Oct ("Lets do all 4 please"). NOT run on live yet.

## Source
- GitHub branch drafts-1618 (main 1.6.17 merged in). Theme 1.6.18 = the earlier SEO draft (venue H2s with the venue name,
  one canonical/description/robots/JSON-LD, default share image, shorter titles, guides in the sitemap) plus:
  - Homepage H1 "Carp fishing lakes & venues in the UK". "Everything Carp" stays as the big bronze line above it, outside
    the H1. Set in the theme (default text); a saved copy of the old default counts as blank. If Dan has typed other
    wording in Settings > Homepage > "Headline (second line)", his wins (check step shows what is saved).
  - Thin pages: town pages and category/tag + town pages with fewer than 2 venues are noindex,follow and dropped from
    the Location Manager/Yoast sitemaps. County, nation, venue and plain category/tag pages are never touched.
  - Topic pages with their own article (Rigs & Methods, about 900 words) are indexable and lose the "Coming soon" box.
- pages-1618.json: only rigs-methods is marked "index" (its Yoast noindex tick is removed if set). The other 4 empty
  topic pages stay noindex; specimen-hunters is already indexable.
- htaccess-block-1618.txt: config/htaccess-browser-cache-1615.txt between "# BEGIN/END EC browser cache 1.6.18".

## Upload (WordPress root /public)
1. `ec-theme-1618.php`  2. `ukfd-child-1.6.18.zip` (sha256 f81f81c3b08026ee765f6579a1b8abf91de8c5f97a44d6262ccc35638dae46a8). Do NOT upload token.txt, *.json, *.txt, src/, localtest/.

## Steps (replace TOKEN), base https://everythingcarp.co.uk/ec-theme-1618.php?t=TOKEN&step=
1. check: expect 1.6.17 OK, zip sha256 OK, topic pages + .htaccess state, sitemap counts (BEFORE numbers).
2. backup, then download: sha256 must match; copy to DamonErazer C:\Users\damon\Downloads\UKFD-backup\. (.htaccess copied too.)
3. pages (dry run), then pages&apply=1: removes the Yoast noindex tick on rigs-methods only if it is set (else DONE).
   pages-before/pages-revert in ec-db-backups.
4. deploy: OK live theme now 1.6.18, old kept as ukfd-child-bak-<stamp>, zip deleted, caches cleared.
5. htaccess (dry run), then htaccess&apply=1: .htaccess backed up to ec-db-backups/htaccess-before-<stamp>.txt, block
   inserted once above "# BEGIN WordPress"; if the homepage is not 200 afterwards the old file goes straight back.
6. verify: THEME 1.6.18 OK; H1 "Carp fishing lakes & venues in the UK"; topic pages all OK; theme CSS
   Cache-Control public, max-age=31536000 (homepage no long max-age); thin towns noindex OK, Maidstone/Kent/England/venue
   index OK; sitemap counts (town-level should drop from about 3,780 to about 530).
7. cleanup: runner deleted (then 404). Expires 6 hours after upload; 404 without the token.

## Rollback
Theme: rename ukfd-child-bak-<stamp> back. .htaccess: step=htaccess&revert=1 (or copy htaccess-before-<stamp>.txt back
over .htaccess in File Manager). Topic page: pages-revert-<stamp>.sql. Thin pages only: add_filter('ukfd_thin_on','__return_false').
Full: the step-2 backup.

## Local test (port 8092), results in localtest/*.txt
Local DB dumped (localtest/pre), theme set to 1.6.17 (git main), Yoast noindex tick put on rigs-methods to test step 3.
No token / wrong token = 404; deploy and pages&apply without a fresh backup refused; backup + download sha256 match;
pages: rigs-methods tick removed, again = DONE; deploy OK; htaccess inserted once (again = unchanged); verify all OK.
.htaccess tested on a separate Apache 2.4 (127.0.0.1:8095, own config; mod_expires/headers/rewrite): syntax OK, CSS
max-age=31536000 + Expires, PNG max-age=2592000, HTML none, WordPress rewrites still work (8d-htaccess-apache-test.txt).
(php -S on 8092 ignores .htaccess, so the CSS header in 9-verify.txt is "(none)" locally.)
Reverts: pages-revert SQL put the tick back; htaccess&revert=1 gave a byte-identical original; re-apply OK; cleanup -> 404.
No PHP errors logged. Local DB restored from the dump, local .htaccess restored; theme left at 1.6.18 (identical to drafts-1618).
Not testable locally: Yoast itself (no Yoast on the local copy), so Yoast robots output and the sitemap counts are
checked on live by step=verify; the "homepage not 200 -> put .htaccess back" path was not triggered.

## Rebuild with the venue-title change (run 2, localtest/*.txt; run 1 in localtest/run1/)
Theme now also sets venue titles "Name, Town: carp fishing & prices" (see repo commit c36d128). Run 2 repeated check, backup,
download (sha256 match), pages, deploy, htaccess apply/again, verify (all OK), htaccess revert (byte-identical) and cleanup (404).
The "deploy without a fresh backup is refused" check is from run 1 (run 2's backup from run 1 was still under 2 hours old).
