#!/usr/bin/env bash
# Rebuild the local "Everything Carp" test site (http://localhost) after the box moves to a fresh instance.
# Usage: bash /workspace/launch/rebuild-local-site.sh [path/to/fishing_dir.sql]
# Default SQL = newest /workspace/export/fishing_dir-*.sql. Never prints secrets. Local only; does not touch GitHub.
set -euo pipefail
EXP=/workspace/export
CFG=$EXP/secure-20261001-1521/wp-config.php
SQL=${1:-$(ls -t $EXP/fishing_dir-*.sql | head -1)}
WEB=/var/www/html
echo "Using DB dump: $SQL"

# 1. packages (Debian 13 trixie)
sudo apt-get update -qq
sudo DEBIAN_FRONTEND=noninteractive apt-get install -y -qq apache2 libapache2-mod-php8.4 php8.4 php8.4-cli php8.4-mysql \
  php8.4-gd php8.4-imagick php8.4-curl php8.4-mbstring php8.4-xml php8.4-zip php8.4-intl mariadb-server unzip curl rsync >/tmp/rebuild-apt.log 2>&1
command -v wp >/dev/null || { sudo curl -sSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar; sudo chmod +x /usr/local/bin/wp; }
sudo a2enmod rewrite >/dev/null
printf '<Directory /var/www/html>\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' | sudo tee /etc/apache2/conf-available/wp-local.conf >/dev/null
sudo a2enconf wp-local >/dev/null
sudo service mariadb start

# 2. files (1 Oct 00:40 zips: core, plugins/themes, uploads)
TMP=$(mktemp -d)
for z in $EXP/ukfd-backup-20261001-0040-{2,3,4}-*.zip; do unzip -q -o "$z" -d "$TMP"; done
sudo rm -rf "$WEB"; sudo mkdir -p /var/www; sudo mv "$TMP/wordpress" "$WEB"; rm -rf "$TMP"
sudo cp "$CFG" "$WEB/wp-config.php"

# 3. database + user (name, user and password read from wp-config, never echoed)
cfgval() { php -r 'preg_match("/define\(\s*.".$argv[2].".,\s*.([^\x27\"]*)./", file_get_contents($argv[1]), $m); echo $m[1];' "$CFG" "$1"; }
DBN=$(cfgval DB_NAME); DBU=$(cfgval DB_USER); PW=$(cfgval DB_PASSWORD)
sudo mariadb -e "DROP DATABASE IF EXISTS \`$DBN\`; CREATE DATABASE \`$DBN\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
 CREATE USER IF NOT EXISTS '$DBU'@'localhost' IDENTIFIED BY '$PW'; ALTER USER '$DBU'@'localhost' IDENTIFIED BY '$PW';
 GRANT ALL PRIVILEGES ON \`$DBN\`.* TO '$DBU'@'localhost'; FLUSH PRIVILEGES;"
unset PW
sudo mariadb --default-character-set=utf8mb4 "$DBN" < "$SQL"

# 4. child theme = working copy
sudo rsync -a --delete /workspace/ukfd-child/ $WEB/wp-content/themes/ukfd-child/
find /workspace/ukfd-child -name '*.php' -print0 | xargs -0 -n1 php -l | grep -v '^No syntax' || true

# 5. permissions + start
sudo chown -R www-data:www-data $WEB
sudo find $WEB -type d -exec chmod 755 {} +; sudo find $WEB -type f -exec chmod 644 {} +; sudo chmod 640 $WEB/wp-config.php
sudo service apache2 restart
W="sudo -u www-data wp --path=$WEB"
$W eval 'ukfd_flush_cache(); wp_cache_flush();' 2>/dev/null || true
sudo diff -rq /workspace/ukfd-child $WEB/wp-content/themes/ukfd-child && echo "theme copies in sync"

# 6. quick checks
$W core version 2>/dev/null
$W user list --role=administrator --field=user_login 2>/dev/null
for q in "" "?night=yes" "?ticket=walk_up" "?ticket=prebook" "?ticket=day"; do
  printf '%-18s %s\n' "/places/$q" "$(curl -s "http://localhost/places/$q" | grep -o '[0-9,]* venues' | head -1)"
done
# puppeteer for screenshot checks (node_modules are not kept across box moves)
[ -d /workspace/header-mockups/node_modules/puppeteer-core ] || (cd /workspace/header-mockups && npm install --no-audit --no-fund puppeteer-core >/dev/null 2>&1)
echo "Done. Expected: 950 / 354 / 411 / 186 / 597 (as of 2 Oct 2026)."
