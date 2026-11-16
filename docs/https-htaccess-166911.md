# HTTPS, www and HSTS — 1.6.69.11 (not applied)

16 November 2026, Europe/London (UTC+0). This is a prepared snippet only. Nothing was pasted onto the live or test-copy `.htaccess`.

The snippet is at `config/htaccess-https-166911.txt` (a copy is also in `/workspace/backups/htaccess-https-166911.txt`).

## What is wrong today

Read-only checks on 16 November (findings in `/workspace/gsc-1116/findings.md`, outside header checker plus direct origin fetches):

- Public DNS is `217.160.0.140` (IONOS). Responses say `Server: Apache` with IONOS `X-WS-RateLimit-*` headers. There was no `cf-ray`, no `server: cloudflare`, and no SSL-loop behaviour. Cloudflare does not appear to be in front of the site, so this fix belongs in the IONOS document-root `.htaccess`, not in a Cloudflare page rule.
- `http://everythingcarp.co.uk/` and `http://www.everythingcarp.co.uk/` already 301 once to `https://everythingcarp.co.uk/` (`x-redirect-by: WordPress`). The homepage is fine.
- Inner pages do not upgrade. `http://everythingcarp.co.uk/contact` 301s to **`http://`** `everythingcarp.co.uk/contact/` (still HTTP, WordPress trailing-slash). `http://everythingcarp.co.uk/contact/` then returns **200 over HTTP**. The same happens for `/how-we-check`. That is the gap.
- `https://everythingcarp.co.uk/contact` and `https://everythingcarp.co.uk/how-we-check` already 301 once to their slash URLs and then 200. `https://www.everythingcarp.co.uk/contact` already 301s in one hop to the apex slash URL.
- No `Strict-Transport-Security` header is sent today.

The sandbox sometimes sees HTTP 500 with `Server: Pingora`. That is the sandbox outbound proxy, not the website.

## Why this cannot go in the theme

WordPress is what adds the trailing slash, and it keeps the current scheme, so an HTTP request becomes another HTTP URL. PHP also runs too late if WP Super Cache (Expert / mod_rewrite) ever starts serving cached pages from Apache. A root `.htaccess` block **above** `# BEGIN WordPress` and **above** `# BEGIN WPSuperCache` does the whole hop (scheme, host and slash) before WordPress or the page cache.

The test copy is `php -S` behind a small gzip proxy and **ignores `.htaccess`**, so this snippet was not exercised there.

## How to deploy (live, after Damon's yes)

1. Take a dated copy of the live `/public/.htaccess` (and note whether a `# BEGIN WPSuperCache` block is present — the test copy's `.htaccess` is only the default WordPress rules; live may differ).
2. Paste **block A only** from `config/htaccess-https-166911.txt` at the very top of `/public/.htaccess`, above WordPress and WP Super Cache.
3. From a machine that is not this sandbox's HTTP proxy, confirm one hop and a 200:
   - `http://everythingcarp.co.uk/contact` → `https://everythingcarp.co.uk/contact/`
   - `http://everythingcarp.co.uk/contact/` → `https://everythingcarp.co.uk/contact/`
   - `http://www.everythingcarp.co.uk/contact` → `https://everythingcarp.co.uk/contact/`
   - `https://www.everythingcarp.co.uk/contact` → `https://everythingcarp.co.uk/contact/`
   - `https://everythingcarp.co.uk/contact` → `https://everythingcarp.co.uk/contact/`
   - Homepage, a venue, `/wp-login.php`, and `/.well-known/` still work.
4. Only after those look right, paste **block B** (HSTS: `max-age=31536000`, no `preload`, no `includeSubDomains`). `includeSubDomains` is not safe unless every subdomain you use (mail, cPanel, staging, www) is already HTTPS-only. `preload` is hard to undo, so it is left off.
5. Then, if you still want to, ask Google to re-validate the Redirect error report (those two slashless HTTPS URLs already look correct today).

If Cloudflare is later put in front of the site, use Full (strict) SSL. Flexible SSL plus this `.htaccess` can loop.

## How to roll back

- **Block A (redirects):** replace `/public/.htaccess` with the dated copy from step 1. The previous HTTP behaviour returns at once.
- **Block B (HSTS):** browsers that already saw `max-age=31536000` will keep insisting on HTTPS for up to a year. To undo that, first publish `Strict-Transport-Security: max-age=0` over HTTPS, leave it up long enough for those browsers to refresh, and only then remove HTTPS. This is why block B should wait until block A is proven.

WP Super Cache: after any `.htaccess` edit, flush the page cache so old HTTP responses are not reused.
