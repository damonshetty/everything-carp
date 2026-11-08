# Native preflight before any upload

This build did not take a backup, did not export a database, and did not approve release. The shipped backup entry is not static sign-off for a configured copy. The parent fills the token, the short expiry, the runtime path pins, and `BACKUP_ENABLED` only after a new static review of that filled file.

`TOKEN_NOT_PROVISIONED` is not a token. `EXPIRES` is 0. A review-window timestamp is not backup authority. `BACKUP_ENABLED`, `RELEASE_ENABLED`, and `APPLY_ENABLED` are false. There is no data apply route.

## Facts from the parent, not runtime proof

These notes came from the parent's file manager, domain mapping, and DNS. This agent did not open the host.

- Domain mapping target `/public` is the panel path `/home/www/public`. `/` is `/home/www/`. That is not a PHP `DOCUMENT_ROOT` or `ABSPATH` reading.
- `wp-load.php` was downloaded at 3937 bytes, sha256 `bfdc84087782be7aa13f64deb6fe6762f4c80058d9fa3d27705859716dc5dd11`. Its source defines `ABSPATH` as `__DIR__` plus a slash only when `ABSPATH` is not already defined. The runtime constant has not been read.
- Active `style.css` sha256 `06bc1fe175f43f1a59e72fb1db9237a502177d8912fdee8b2c38efd69bc61d29` and `functions.php` sha256 `6b7f05456f59c35f4e6e7a79a68808c2cf9cde4f43bd3d416f7a0b8ab84114bd`, both reported as theme 1.6.69.2. MU 2.2.1 sha256 `f66eed88d70574d2d77462c7f9b8365070f8f77cbee43ab5db7121e726d8d882`.
- The panel lists `/home/www/ec-private-recovery-20261107` at mode 700, with no link marker. The owner is unknown. Do not create or chmod that directory. The listing is not canonical runtime proof. The wrapper still has to prove realpath, a nonsymlink path, mode 0700, and that the directory is outside every pinned web root.
- www A/AAAA records use the same webhosting IP as the apex. There is no separate www usage-target mapping. The physical www document root is unknown. Same IP and an HTTP redirect are not root proof.
- No subdomains were listed. `everythingcarpfishing.co.uk` is not in use and is not accepted.

## Phase-0 probe, then the library

`phase0-metadata-probe.php` is a separate file. It is unconfigured until a fresh token hash and a short expiry are set. An unauthenticated or expired request gets an empty 404. It does not load WordPress or the backup library, does not open a database, and does not create, chmod, write, or read private contents. `runtime_ABSPATH` is `UNPROVEN`. Run it on `everythingcarp.co.uk` and on `www.everythingcarp.co.uk`. Each response witnesses only that request. Compare `document_root_realpath`, `runner_realpath`, and `observation_id`.

The private library can be installed only after both realpaths are known. Put `backup-only-lib.php` in a directory that is outside both document-root realpaths and both runner realpaths, mode exactly 0700, owned by the effective UID the probe reported. Do not create or chmod the panel directory as part of this package. A nonempty www constant is not the witness: backup also requires the two phase-0 observation ids. This process still has not seen the other host's HTTP request.

`step=check` on the backup entry loads WordPress. That can allow plugin, cache, or transient writes. It is not a global read-only guarantee. It does not request a backup gzip or data-apply SQL. `TRIGGER` alone is not enough to claim there are no events or routines. The wrapper requires `ALL PRIVILEGES` on `*.*` or the current database, and the SHOW counts must match `information_schema`. The reviewed library file is unchanged.

## Before a configured upload

1. Leave `EXPECTED_ABSPATH` and both document-root pins empty until check reports exist. Do not copy the panel paths in as if they were those reports.
2. Generate a new token in private and store only its SHA-256. Choose a short fresh `EXPIRES`. Do not reuse `10019d90d2b220f72f2f45b6361bab26e259dc4050788fea8cca28c0b8eb04c7`.
3. Privacy post 897 must hash to `4dfcc9dbae18583243656c2039bb2fe7ddd7d9fafb213901136fe8ec354c949b`.
4. The backup library stays `1410ac48fa6c4658e8a21f67e1145620846b786e6074ac8c6c7e269873784333`, placed inside the private base, not in a web root.
5. At 12:28 UTC the phpMyAdmin form showed “Some error occurred while getting SQL debug info.” That message is the SQL console debug renderer, not the export handler. The reason it appeared is unknown. The worker stopped before Go. There is no export file and no backup. `verified_backup()` was not weakened. Do not reuse sha256 `246f8108cd693b5532a322f507b98b33f85a945bc7af526dfbfd6d17877cc3d6`, `700f2c6ddd94b72ce37aee77cffaa381371004f8fddf67ee6eb69a95b328b1d0`, or an archive whose hash begins `dcd46701`.

Local disposable MariaDB results are in `out/mariadb-511-results.json` and `out/backup-wrapper-results.json`. They are not host verification. The MariaDB 11.4.4 harness of 81 tests was not run. Commit-uncertainty and concurrent requests were not tested. `ukfd_render_venue()` for theme 1.6.76 was not run.
