#!/bin/bash
# Setzt ein Testboard auf: phpBB aus dem offiziellen Repository, eigene Datenbank, erfundene Daten.
# Braucht PHP 8 (mysqli, gd, mbstring, xml), Composer, MariaDB, git und Python 3.
set -euo pipefail
HERE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
export B3P_BOARD=${B3P_BOARD:-$HERE/.board} B3P_DB=${B3P_DB:-b3p_test} B3P_PORT=${B3P_PORT:-8098}
PHPBB=${PHPBB:-release-3.3.20}

command -v mariadbd >/dev/null || { apt-get update -qq; apt-get install -yqq mariadb-server; }
if ! mariadb -e 'select 1' >/dev/null 2>&1; then
	mkdir -p /run/mysqld; chown mysql /run/mysqld
	(setsid nohup mariadbd-safe --user=mysql >/tmp/b3p_mariadb.log 2>&1 &)
	for _ in $(seq 30); do mariadb -e 'select 1' >/dev/null 2>&1 && break; sleep 1; done
fi
python3 -c 'import playwright, PIL' 2>/dev/null || pip install -q --break-system-packages playwright pillow
python3 - <<'PY' || python3 -m playwright install --with-deps chromium
from playwright.sync_api import sync_playwright
with sync_playwright() as p: p.chromium.launch().close()
PY

if [ ! -f "$B3P_BOARD/common.php" ]; then
	SRC=$(mktemp -d)
	git clone -q --depth 1 --branch "$PHPBB" https://github.com/phpbb/phpbb "$SRC"
	mkdir -p "$B3P_BOARD"; cp -r "$SRC/phpBB/." "$B3P_BOARD/"
	(cd "$B3P_BOARD" && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev -q --no-interaction)
	mkdir "$B3P_BOARD/.off"; mv "$B3P_BOARD/install" "$B3P_BOARD/.off/install"
	cp -r "$B3P_BOARD/styles/prosilver" "$B3P_BOARD/styles/prosilver2"
fi

mariadb -e "create database if not exists \`$B3P_DB\` character set utf8mb4 collate utf8mb4_bin;
	create user if not exists 'b3p'@'127.0.0.1' identified by 'b3p'; create user if not exists 'b3p'@'localhost' identified by 'b3p';
	grant all on \`$B3P_DB\`.* to 'b3p'@'127.0.0.1'; grant all on \`$B3P_DB\`.* to 'b3p'@'localhost'"
cat > "$B3P_BOARD/config.php" <<CONFIG
<?php
\$dbms = 'phpbb\\\\db\\\\driver\\\\mysqli';
\$dbhost = '127.0.0.1';
\$dbport = '';
\$dbname = '$B3P_DB';
\$dbuser = 'b3p';
\$dbpasswd = 'b3p';
\$table_prefix = 'phpbb_';
\$phpbb_adm_relative_path = 'adm/';
\$acm_type = 'phpbb\\\\cache\\\\driver\\\\file';
@define('PHPBB_INSTALLED', true);
@define('PHPBB_ENVIRONMENT', 'production');
CONFIG
gzip -dc "$HERE/fixtures/demo.sql.gz" | mariadb "$B3P_DB"
mariadb "$B3P_DB" -e "update phpbb_config set config_value='$B3P_PORT' where config_name='server_port'"
(cd "$HERE" && python3 make_images.py)
echo "Testboard: $B3P_BOARD (Benutzer Demo, Passwort adminadmin1)"
