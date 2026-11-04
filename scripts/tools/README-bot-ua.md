Automated browsers / fetches against everythingcarp.co.uk MUST send a user agent containing "bot" so the visitor counter and Independent Analytics ignore them (1.6.55, 30 Oct 2026):
  Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0 Safari/537.36 ukfd-verify-bot
Playwright: page = browser.new_page(user_agent=UA)   Puppeteer: args:['--user-agent=...'] or page.setUserAgent(UA)
"ukfd-test" UAs count ONLY on the :8092 test copy (UKFD_STATS_COUNT_TEST_UA true in its wp-config.php).

4 Nov 2026 (1.6.66): the visitor counter no longer skips headless browsers or caps per IP. Our checks are skipped by header
"X-UKFD-Check: 1" or cookie ukfd_check=1 (no IP-based skip). Sent by default, to our site only (everythingcarp.co.uk, :8092):
  Python Playwright (sync + async): ~/.local/lib/python3.13/site-packages/usercustomize.py -> /workspace/tools/ukfd_check_hook.py (always on)
  Node Playwright: NODE_OPTIONS="--require /workspace/tools/ukfd-check-header.cjs" (set in ~/.bashrc and ~/.profile; non-login, non-interactive shells must export it themselves)
  curl / requests: add -H 'X-UKFD-Check: 1' yourself. Opt out of the hooks: UKFD_CHECK_HEADER=0. Keep the "bot" UA as well.
