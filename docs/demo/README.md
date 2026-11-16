# Offline demo (local only)

Docker Compose files and the guide for running a local, offline copy of Everything Carp at http://localhost:8080
for interview demos. **Never deploy any of this.**

- `DEMO-GUIDE.md`: step-by-step guide for Damon's Windows PC (Docker Desktop).
- `compose/`: `docker-compose.yml`, `Dockerfile`, `wp-config.demo.php` (copy to `site/wp-config.php`; reads DB settings from `.env`; demo-only salts come
  from a private `wp-salts.php`), `htaccess` (standard WordPress rewrite block), `.env.example`.
- `scripts/`: `start-demo.ps1`, `stop-demo.ps1`, `reset-demo.ps1`, and the Playwright smoke tests used on 16 Nov 2026.

Not in git, on purpose: the database dump (`db-init/`), `site/` (WordPress core, plugins, theme build, uploads), the real
`.env`, `wp-salts.php` and the demo admin login. Those live only in the private backup folder on Damon's PC
(`Documents\EverythingCarp-demo-backup-20261116`).

How the demo DB was made: import the live phpMyAdmin export, then
`wp search-replace https://everythingcarp.co.uk http://localhost:8080 --all-tables --precise`,
deactivate google-site-kit, independent-analytics and wp-super-cache, `option update blog_public 0`,
`option delete ukfd_smtp`, add a demo admin, scramble other users' passwords, then `mariadb-dump` into `db-init/`.
