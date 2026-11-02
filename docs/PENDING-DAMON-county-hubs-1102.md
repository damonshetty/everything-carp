# feat/county-hubs-1102: what Damon needs to decide or do before live

Everything below has been tested on the test copy (127.0.0.1:8092) only. Nothing has been pushed or made live.

## Decisions (yes or no)
1. **Sitemap trim.** Remove the 7 noindex URLs (/places/ and 6 categories) from the Yoast sitemap. This is the `ukfd_sm_exclude` option, which `wp ukfd sitemap-check --trim` sets. Undo it with `wp option delete ukfd_sm_exclude`.
2. **/blog/.** Make it noindex and keep it out of the sitemap until there are 3 or more published posts (UKFD_BLOG_MIN). After that it happens automatically.
3. **Hot-tub guide basis.** The guide now lists only the 24 venues whose own website confirms a hot tub (hot_tub_source). Before, it used the 22 venues from the accommodation filter. All 22 are within the 24, so the "not confirmed" note is hidden for now; it appears automatically if one turns up. The "Filter these venues" button still opens the accommodation filter.
4. **Lodges.** The sourced 54 lodges are now a section on /guides/carp-fishing-lodges-cabins-cottages/, and that guide's own text is unchanged. The separate /carp-lakes-with-lodges/ page is dropped.
5. **FAQ night-fishing count.** The count includes members-only, syndicate and residents-only waters, with a clause saying so. Check you are happy with that wording.
6. **"Check by hand".** Responses of 403, 429, 999 and 520–530 are reported as "check by hand", not "stale".
7. **New crons.** A weekly link crawl (Sun 04:00, report-only CSV) runs alongside the nightly freshness report.
8. **Newsletter.** Adds a consent_version column (v1), and the DB migration (UKFD_NL_DB 2) runs on init.
9. **Town pages.** Adds a "Day ticket prices near {Town}" box covering 10 miles, showing up to 3 venues.

## Data steps on live (after the deploy)
- Create the page /first-carp-lake-under-10/ with the content `[ukfd_first_lake]`. Nothing else needs a page; the guides are code-defined.
- The redirects are in code and work once the theme is deployed:
  - /carp-lakes-hot-tubs-lodges/ → /guides/carp-fishing-hot-tubs/
  - /carp-lakes-with-lodges/ → /guides/carp-fishing-lodges-cabins-cottages/
  - Do not create either page.
- If decision 1 is yes, run `wp ukfd sitemap-check --trim`. Then re-save Yoast or clear the sitemap cache.
- Optional: set the `ukfd_fresh_days` option, or leave the default.
- Clear the transients `ukfd_guides_v1` and `ukfd_hl_v1`, and the WP Super Cache.
- Load any page once so the newsletter migration runs. Check that the consent_version column exists.

## Version and merge
- Both branches still have UKFD_VER 1.6.60. Bump it once, for example to 1.6.62, after merging. That also busts the guides transient.
- feat/venue-growth-1102 (6714b5c) and this branch overlap only in functions.php, where each adds require lines. `git merge-tree` shows a clean merge with no conflicts. Keep both sets of requires.
- Merge both branches, bump the version, run the test copy again, then deploy using the zip-and-runner method.
