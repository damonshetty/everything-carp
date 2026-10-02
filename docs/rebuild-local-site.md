# Rebuild the local test site (Everything Carp, http://localhost)

When the box moves to a fresh instance, only `/workspace` and `/home/box` survive.
Apache, PHP, MariaDB, WP-CLI, `/var/www/html` and every `node_modules` folder are lost.

## Quick rebuild (about 2 minutes)

```bash
bash /workspace/launch/rebuild-local-site.sh            # uses the newest /workspace/export/fishing_dir-*.sql
bash /workspace/launch/rebuild-local-site.sh /workspace/export/fishing_dir-20261002-0155.sql
```

The script does six things:

1. Installs the stack: Apache 2.4, PHP 8.4 (mysqli, gd, imagick, curl, mbstring, xml, zip, intl), MariaDB 11.8 and WP-CLI. It also enables `mod_rewrite` and adds `AllowOverride All` for `/var/www/html` in `/etc/apache2/conf-available/wp-local.conf`.
2. Restores the WordPress files from the 1 Oct 00:40 zips in `/workspace/export/` (part 2 core, part 3 plugins and themes, part 4 uploads). The `.htaccess` file is inside the core zip. It then copies in `secure-20261001-1521/wp-config.php`.
3. Creates the database and its user, reading the name, user and password from that `wp-config.php` without printing them, and imports the SQL dump.
4. Replaces the child theme with `/workspace/ukfd-child` and runs `php -l` on every PHP file.
5. Sets ownership to `www-data` (files 644, folders 755, `wp-config.php` 640), restarts Apache and flushes the caches.
6. Prints the WordPress version, the admin user and the main counts, and reinstalls puppeteer-core in `/workspace/header-mockups`.

## Starting services by hand

```bash
sudo service mariadb start
sudo service apache2 start
```

## Keeping the export fresh

- After any data change, make a new dump with `sudo mariadb-dump --single-transaction --default-character-set=utf8mb4 fishing_dir > /workspace/export/fishing_dir-$(date +%Y%m%d-%H%M).sql`, then `chmod 600` it.
- Changes logged in `prelaunch-changes.csv` after the newest dump must be replayed by hand.
- The file zips date from 1 Oct 00:40. Uploads or plugin changes made after that are not in them, so re-zip `wp-content/uploads` if it changes.

## Expected state after the 2 Oct 2026 rebuild

| Check | Value |
|---|---|
| WordPress | 7.1.2 |
| GeoDirectory | 2.8.185 |
| Child theme | ukfd-child v1.5.26 |
| Site name | Everything Carp |
| Admin user | damon |
| Published venues | 950 |
| `?night=yes` | 354 |
| `?ticket=walk_up` | 411 |
| `?ticket=prebook` | 186 |
| `?ticket=day` | 597 |
| Book online | 86 (87 venues on the approved list, 1 of them fully closed) |
| Water filter | lake 746, reservoir 69, pond 54, canal 35, river 38 |

Home tiles: Carp 755, Day tickets 597, Night 354, Club 356, Trout 87, Canals 35, Places to stay 128, Match fishing 208.

## Known noise

- The independent-analytics plugin writes Deprecated notices to `wp-content/debug.log`. These are harmless.
- Run WP-CLI as `sudo -u www-data wp --path=/var/www/html ...`.

## History

**2 Oct 2026, 01:50 to 02:05 BST.** Rebuilt from the 15:21 dump, then replayed the 1 Oct changes logged after it:

- Gwinear: summary, last checked date and Catch booking link.
- WALKUP-FIX: last checked dates on the venues it touched, and the Walk-up to Pre-book tag and booking-type swaps for Rossways (594) and Home Farm (126).
- Penvose (716): `penvose/apply-716-20261002.sql`.

The venue table was then checked against the 17:07 snapshot in `backups/autofocus-716-20261001-170716/detail.sql`, and they matched. The new dump is `export/fishing_dir-20261002-0155.sql`.
