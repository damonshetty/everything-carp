# Everything Carp

> **The name is provisional.** "Everything Carp" (planned domain everythingcarp.co.uk) replaced the earlier working name "UK Fishing Directory". Internal code names still use the old `ukfd` prefix on purpose (see below).

Everything Carp is a directory of UK coarse, carp and trout fishing venues: commercial fisheries, club waters, day-ticket lakes, rivers, canals and reservoirs. Each listing shows what the venue's own website says (prices, night fishing, rules, facilities and contact details) with the date it was last checked.

It runs on **WordPress** with the **GeoDirectory** plugin, a custom child theme of **BlockStrap**, and **OpenStreetMap** maps. The site's mascot is a cartoon carp in a green bobble hat.

## What's in this repo

| Folder | What it holds |
|---|---|
| `theme/ukfd-child/` | The child theme: all the site's templates, PHP, CSS, JS, icons and images. This is the main code. |
| `mu-plugins/` | Small "must-use" plugins we wrote (OSM tiles over HTTPS, analytics privacy guard, cookieless stats, local mail logger). |
| `scripts/` | Reusable tools: GeoDirectory field setup (`wp-fields/`), the venue import pipeline (`import/`), data maintenance helpers (`maintenance/`) and screenshot/QA checks (`qa/`). |
| `docs/` | Planning notes: site plan, launch checklists, hosting options, GeoDirectory setup, feature ideas, QA notes. `docs/skills/` holds the venue fact-check rules. |
| `config/` | `wp-config.example.php` and `.env.example`, with placeholders only. |
| `.cursor/rules/` | Project rules for AI assistants in Cursor (they apply whichever model you pick). |

Not in this repo (on purpose): WordPress core, plugins, the parent theme, `wp-content/uploads`, venue data CSVs, database dumps and backups, and any real passwords or keys.

## Setting it up locally

You'll need PHP 8.x, MariaDB/MySQL, a web server (Apache or nginx) and [WP-CLI](https://wp-cli.org/). The current local site runs WordPress 7.1.2 on PHP 8.4 with MariaDB 11.8.

1. **Install WordPress** in your web root, e.g. `wp core download --path=/var/www/html`.
2. **Install the plugins and parent theme** (versions in use on 1 Oct 2026):
   - GeoDirectory 2.8.185 (`geodirectory`)
   - BlockStrap Page Builder Blocks 0.1.60 (`blockstrap-page-builder-blocks`)
   - Independent Analytics 2.15.5 (`independent-analytics`)
   - Parent theme: BlockStrap 0.1.14 (`blockstrap`)
   - GeoDirectory's own "Fast AJAX" must-use plugin (`geodir-fast-ajax.php`, installed from GeoDirectory's settings)

   For example: `wp plugin install geodirectory blockstrap-page-builder-blocks independent-analytics --activate` and `wp theme install blockstrap`.
3. **Copy the child theme**: `cp -r theme/ukfd-child /var/www/html/wp-content/themes/` and activate it with `wp theme activate ukfd-child`.
4. **Copy the must-use plugins**: `cp mu-plugins/*.php /var/www/html/wp-content/mu-plugins/`.
5. **Make `wp-config.php`**: copy `config/wp-config.example.php` to the WordPress root as `wp-config.php` and replace every `CHANGE_ME` (database name, user, password, host, and fresh keys and salts from https://api.wordpress.org/secret-key/1.1/salt/).
6. **Import a database backup**. Backups are kept **outside git** (see below). Then:
   ```
   wp db import /path/to/backup.sql
   wp search-replace 'https://everythingcarp.co.uk' 'http://localhost' --skip-columns=guid   # only if the backup came from the live site
   ```
   Copy `wp-content/uploads` from the same backup if you need the images.
7. Visit http://localhost. If pages look stale, run `wp eval 'ukfd_flush_cache();'`.

To rebuild the original test machine from its own backups (fresh Debian box, files kept under `/workspace`), see `docs/rebuild-local-site.md` and `scripts/maintenance/rebuild-local-site.sh`. The script's paths are specific to that machine.

## Editing in Cursor or VS Code

Open this folder in Cursor or VS Code. The rules in `.cursor/rules/project.mdc` load automatically in Cursor and apply to any model. `.cursorignore` stops the assistant reading secrets and bulky data.

Edit the theme in `theme/ukfd-child/`, then copy it to `wp-content/themes/ukfd-child/` on your local site (or symlink it) to test. Bump `Version:` in `style.css` and `UKFD_VER` in `functions.php` when you change it.

**Keep the `ukfd` names.** The theme folder (`ukfd-child`), PHP functions (`ukfd_…`), CSS/JS handles, block names (`ukfd/…`) and option keys keep the old prefix. Renaming them would break saved settings and block content. Visitors only see the site name, which comes from **Settings › General › Site Title**.

## Data rules (in brief)

- Every visible fact comes from the venue's **own official source** (its website, PDFs or price images). No aggregators, reviews, forums or social media.
- If the source doesn't say it, leave it blank. Unknowns are hidden, not shown as "not stated".
- Club-wide statements don't become facts for one water unless the source names that water.
- Old prices aren't hidden just for their age. They keep their date label and go on a recheck list.
- Back up before changing data, and log every change (old value, new value, source, date).

The full rules are in [`docs/skills/fishing-venue-fact-check/SKILL.md`](docs/skills/fishing-venue-fact-check/SKILL.md).

## Secrets and backups

- **Passwords, keys and tokens** live in a password manager, never in git. `wp-config.php`, `.env` and `creds.txt` are listed in `.gitignore`.
- **Database dumps and site backups** (`.sql`, `.zip`, tar files, uploads) live in a private cloud drive, never in git.
- If a secret is ever committed by mistake, change it straight away. Deleting the file isn't enough, because it stays in the git history.

## Notes

- The scripts were written for the original build machine and use paths such as `/workspace/...` and `/var/www/html`. Check the paths at the top of a script before running it.
- `scripts/qa/` uses Node.js, `puppeteer-core` and a local Chrome for screenshots (`npm install puppeteer-core`; the scripts expect `/usr/bin/google-chrome`).
