# Visitor counter (mu-plugins/ukfd-stats.php): counting-rule changes

Read daily figures with these dates in mind.

| Date (UK) | Version | Change |
|---|---|---|
| 30 Oct 2026 | theme 1.6.55, stats 1.4.0 | Fake-visitor filter added: headless/automated browsers ignored, per-IP cap (30 per 10 min). |
| 31 Oct 2026 | theme 1.6.56, stats 1.4.1 | Cap raised to 100 per 10 min. |
| 4 Nov 2026 | theme 1.6.66, stats 1.5.0 | **Filter REMOVED** (Damon: may have been dropping real visitors; Google referrals fell from 20-44/day to 0-2 from 30 Oct). Headless/automated-browser rule and per-IP cap gone. Replaced with a narrow skip of our own site checks only: header `X-UKFD-Check: 1` or cookie `ukfd_check=1`. An IP list (option `ukfd_stats_skip_ips` / `UKFD_STATS_SKIP_IPS`) is supported in code but left EMPTY: the box's IPs look like a shared Cloudflare range and its IPv6 changes. Self-declared bots (bot/crawl/spider/...) still skipped as before 30 Oct. Live date recorded in option `ukfd_stats_notes` and shown on Dashboard > Visitor stats. |

Check tools must send `X-UKFD-Check: 1` (e.g. Playwright `extraHTTPHeaders`) so their visits are never counted (there is no IP-based skip).
