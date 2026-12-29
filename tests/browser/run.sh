#!/bin/bash
# Kopiert die Extension aufs Testboard und startet die Tests: run.sh [name ...], ohne Namen alle
set -uo pipefail
HERE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd); REPO=$(cd "$HERE/../.." && pwd)
export B3P_BOARD=${B3P_BOARD:-$HERE/.board} B3P_DB=${B3P_DB:-b3p_test} B3P_PORT=${B3P_PORT:-8098}
[ -f "$B3P_BOARD/config.php" ] || { echo "Zuerst setup.sh ausfuehren"; exit 2; }
mariadb -e 'select 1' >/dev/null 2>&1 || bash "$HERE/setup.sh" || exit 2

rm -rf "${B3P_BOARD:?}/ext/board3" "${B3P_BOARD:?}/cache/production"
mkdir -p "$B3P_BOARD/ext/board3/portal"
# Auch Dateien, die noch nicht im Commit sind
(cd "$REPO" && git ls-files -co --exclude-standard -z | grep -zvE '^(tests|tools|docs)/|^(\.git.*|CLAUDE\.md|README\.md)$' | while IFS= read -r -d '' f; do [ -f "$f" ] && printf '%s\0' "$f"; done | tar --null -T - -cf -) | tar -xf - -C "$B3P_BOARD/ext/board3/portal"

PHP_CLI_SERVER_WORKERS=4 php -d opcache.enable=0 -d display_errors=1 -S 127.0.0.1:$B3P_PORT -t "$B3P_BOARD" "$HERE/router.php" >"$B3P_BOARD/server.log" 2>&1 &
SERVER=$!; trap 'kill $SERVER 2>/dev/null' EXIT; sleep 1
kill -0 $SERVER 2>/dev/null || { echo "Port $B3P_PORT ist belegt"; exit 2; }

[ $# -gt 0 ] || set -- $(cd "$HERE" && ls test_*.py | sed 's/^test_//; s/\.py$//')
FAILED=0
for name in "$@"; do
	echo "== $name"
	(cd "$HERE" && timeout 400 python3 "test_$name.py" 2>&1 | grep -E 'FAIL|Error|^\[[0-9]+, [0-9]+\]'; exit ${PIPESTATUS[0]}) || FAILED=1
done
exit $FAILED
