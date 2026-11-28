# WordPress integration plan (not built, no theme changes)

The theme is owned by another worker; this is the plan for when Damon approves going live.

1. **Host the API** (Damon's call, nothing provisioned): Azure App Service / Container Apps (free tier or existing
   credits) or any small Linux host. Config by env vars only; `Ask:Provider=Deterministic` to start (no model cost).
2. **Venue data feed.** A read-only export of published listings (same columns as `data/carp/venues-sample.json`)
   regenerated after each guarded deploy and shipped with the API. No database connection from the API to WordPress.
3. **Front end (theme owner).** A small "Ask about this venue" box on the single-venue template:
   - `fetch('https://<api-host>/api/venues/' + venueSlug + '/ask', {method:'POST', body: JSON.stringify({question})})`;
   - render `answer`, then each `citations[].quote` as a quote, plus "Source: official site" from `officialSources`;
   - render `Not listed, check with the venue.` as is; never render HTML from the response (textContent only);
   - label it "Answers come only from this listing. Always check with the venue."
   Alternatively a server-side WP proxy (`wp_remote_post`) to keep the API host private and add WP nonce checks.
4. **Safety switches.** CORS is limited to `https://everythingcarp.co.uk`; per-IP and global rate limits; `Ask:Enabled=false`
   kill switch returns 503 and the box hides itself.
5. **Analytics.** None added. Google Analytics stays exactly as it is.
6. **Go-live checklist** (Damon's own OK first): eval gate green on the release commit; backup per the usual process;
   theme change by the theme owner; typed verify of 3 venue pages (answer, not-listed, attack) after deploy.
