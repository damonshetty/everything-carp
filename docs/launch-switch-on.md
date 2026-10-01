# Launch switch-on steps (search engines, sitemap, stats)

Written 2026-09-29. Until launch the site stays on **Settings > Reading > "Discourage search engines" (blog_public = 0)**. Nothing below has been done yet. Each step is a manual decision for launch day.

## 1. Before switching on
1. Put the site on its real domain with HTTPS. Check that **Settings > General** (WordPress Address and Site Address) use `https://<domain>`.
2. Search-replace `http://localhost` with the live URL in the database (`wp search-replace 'http://localhost' 'https://<domain>' --skip-columns=guid`).
3. Flush permalinks: `wp rewrite flush`.
4. Check there is no physical `robots.txt` file in the web root. WordPress makes one dynamically, and the child theme adds the Sitemap line to it (`inc/sitemap.php`).

## 2. Allow indexing
1. **Settings > Reading**: untick "Discourage search engines from indexing this site", or run `wp option update blog_public 1`.
2. Check:
   - `https://<domain>/robots.txt` has **no** `Disallow: /` and ends with `Sitemap: https://<domain>/wp-sitemap.xml`.
   - Page source on the homepage has **no** `<meta name='robots' content='noindex…'>`.
   - `https://<domain>/wp-sitemap.xml` returns 200 and lists four sitemaps:
     - pages (home, terms, /places/)
     - venues (`gd_place`)
     - place categories
     - county tag pages
3. Open one sub-sitemap. Every `<url>` should have a `<lastmod>`. There should be no `?s=`, `snear=` or filter URLs, and no user or author sitemap.

The sitemap needs no toggle at launch. WordPress core serves it automatically once blog_public = 1. The temporary preview switch used for local testing (`ukfd_sitemap_preview` option) has been deleted. Do not re-add it.

## 3. Google Search Console
1. Go to https://search.google.com/search-console and add a **Domain property** for `<domain>`. Verify it with the DNS TXT record at your domain registrar. As an alternative, use a URL-prefix property with the HTML-tag method; the tag would go in the child theme `wp_head`.
2. **Sitemaps**: submit `https://<domain>/wp-sitemap.xml`.
3. **URL inspection**: request indexing for the homepage, `/places/` and 2–3 venue pages.
4. Optional: add the same property in Bing Webmaster Tools. It can import from Search Console.
5. After 1–2 weeks, check **Pages** (indexing) and **Enhancements** for structured-data errors.

## 4. Visitor counter
- The mu-plugin `wp-content/mu-plugins/ukfd-stats.php` (copy in `launch/prelaunch/ukfd-stats.php`) is already active.
- It stores daily aggregate counts in the `wp_ukfd_stats` table.
- It sets no cookies and stores no IP addresses or user agents.
- It skips logged-in users, bots, and browsers that send Do Not Track or GPC.
- View the counts at **Dashboard > Visitor stats**. It shows daily visits and views, top venues, search terms, page types and referring sites.
- The table was emptied after the local test, so counting starts at launch.
- Add one line to the privacy page: "We count page views anonymously in our own database (no cookies, no personal data)."

## 5. After switching on
- Watch `wp-content/debug.log` for 24 h.
- Check that there are no 404s on `/wp-sitemap*.xml`.
- Re-check Search Console coverage after a week.

## 6. Email: "Report a change" notifications (and account emails)
- Every "Report a change" form (/report-a-change/?venue=ID) emails the address set by `UKFD_REPORT_TO` (in the child theme's inc/reports.php; can be overridden in wp-config.php) with the venue, the details and a wp-admin link. Reports are also saved in wp-admin → **Venue reports** (status New / Checked / Fixed / Rejected; the menu shows a count of New ones), so nothing is lost if an email fails.
- On the local box these emails are only written to /var/www/ukfd-mail/mail.log by `wp-content/mu-plugins/ukfd-local-mail-log.php`. **On the real host: delete that mu-plugin and set up SMTP / a transactional email service** (for example an SMTP plugin with the host's mail server, or Brevo/Postmark/Amazon SES with SPF + DKIM on the domain). Without it the report emails (and sign-up / password emails) will not arrive.
- After setting it up, send one test report on a venue page and check it arrives (and isn't in spam), then delete the test report in wp-admin.
- Optional: when Cloudflare Turnstile keys exist, define `UKFD_TURNSTILE_SITE` and `UKFD_TURNSTILE_SECRET` in wp-config.php; the report form (and sign-up form) then show and check Turnstile automatically. Other checks can hook the `ukfd_report_spam_ok` filter / `ukfd_report_form_extra` action.
