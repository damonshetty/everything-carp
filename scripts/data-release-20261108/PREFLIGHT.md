# Native preflight before any upload

This build did not take a backup, did not export a database, and did not approve release. Source review does not fill the runtime, backup, or review gates.

The data runner and the backup entry are disabled. `TOKEN_NOT_PROVISIONED` is not a token. Host path constants are empty or still the template placeholders, so both files stop before writing.

Before a later, separately reviewed upload, the parent has to do all of the following on the real host. None of it has been done here.

1. Read `wp-load.php` and record the real `ABSPATH`. The earlier note that it might be `/home/www/public` is not proof. Leave the pin empty until that read exists.
2. Record the real document root, including aliases. It must be outside the private backup directory.
3. Hash `wp-content/mu-plugins/ukfd-iawp-privacy.php` and require `f66eed88d70574d2d77462c7f9b8365070f8f77cbee43ab5db7121e726d8d882` (version 2.2.1). Theme version must be `1.6.69.2`, not 1.6.76.
4. Hash the raw `post_content` of post 897 and require `4dfcc9dbae18583243656c2039bb2fe7ddd7d9fafb213901136fe8ec354c949b`.
5. Generate a new token in private. Put only its SHA-256 into the runner. Do not reuse `10019d90d2b220f72f2f45b6361bab26e259dc4050788fea8cca28c0b8eb04c7` or expiry `1794117600`.
6. At 12:28 UTC the phpMyAdmin form showed “Some error occurred while getting SQL debug info.” That message is the SQL console debug renderer, not the export handler. The reason it appeared on this site is unknown. The worker stopped before Go. No export was attempted, and there is no file and no backup from that step. The form had named database `dbs16213252`, labelled Everything Carp. That name is not proof an export ran.
7. The reviewed backup-only route is still required. There is no native file that could stand in for it. After its own pins are filled, and while data apply stays false, it writes a private server `.sql.gz` with the EC header and the `EC_FULL_BACKUP_COMPLETE` trailer. Copy that server file to the PC and hash it there. The receipt must match that server file and be under two hours old. A phpMyAdmin download, even if one is produced later, is a separate off-box copy and does not satisfy that receipt. Do not reuse sha256 `246f8108cd693b5532a322f507b98b33f85a945bc7af526dfbfd6d17877cc3d6`, `700f2c6ddd94b72ce37aee77cffaa381371004f8fddf67ee6eb69a95b328b1d0`, or an archive whose hash begins `dcd46701`.
8. A disposable local MariaDB fixture was run against this 511-field payload. The server was the system `mariadbd`, started with `--skip-networking`, on database `fixture_511`, which was deleted after the run. Result: 11 pass, 0 fail, in `out/mariadb-511-results.json`. This is not the handoff MariaDB 11.4.4 harness. The pinned binary directory `/workspace/tools-8092` is not in this environment, so those original 81 tests were not re-run. The local fixture is not host verification and is not release approval. Theme, MU, privacy, token, and path pins still have to be checked on the real host.

The 2026-11-10 18:00 UTC expiry is a review window only. It is not permission to apply.
