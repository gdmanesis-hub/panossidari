#!/usr/bin/env bash
# End-to-end admin checks against the real local Apache.
#
# The checks never run against this checkout's data/. The script copies the site's files (tracked and
# untracked, minus git-ignored ones such as data/) into a throw-away sibling folder, e2e-sandbox-XXXXXX,
# which Apache serves next to the site. That copy seeds its own fresh data/ on the first request, and the
# whole folder is deleted on exit. Even an interrupted run cannot touch the real data/; at worst it leaves a
# sandbox folder behind, which the next run removes.
#
# Usage: bash tests/e2e.sh
#   BASE  URL of this checkout (default http://localhost/panos); the sandbox is served
#         from the same parent URL, so the parent folder must be inside Apache's document root
#   PHP   PHP CLI binary (default /c/xampp/php/php.exe, else php); it needs the curl, dom and gd extensions
set -u
BASE="${BASE:-http://localhost/panos}"
BASE="${BASE%/}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PHP="${PHP:-/c/xampp/php/php.exe}"
[ -x "$PHP" ] || PHP=php
PARENT="$(dirname "$ROOT")"
winpath() { cygpath -m "$1" 2>/dev/null || echo "$1"; }

# Leftovers of an interrupted run (only folders this script created: they carry the marker file)
for old in "$PARENT"/e2e-sandbox-*; do
  if [ -f "$old/.e2e-sandbox" ]; then rm -rf "$old"; fi
done

SANDBOX="$(mktemp -d "$PARENT/e2e-sandbox-XXXXXX")" || { echo "FAIL  cannot create a sandbox folder in $PARENT"; exit 1; }
case "$SANDBOX" in
  "$PARENT"/e2e-sandbox-??????) ;;
  *) echo "FAIL  unexpected sandbox path $SANDBOX"; exit 1 ;;
esac
cleanup() { rm -rf "$SANDBOX"; }
trap cleanup EXIT
trap 'exit 130' INT TERM
touch "$SANDBOX/.e2e-sandbox"
chmod 755 "$SANDBOX"

# Tracked + untracked files (so uncommitted work is tested too); git-ignored paths such as data/ are left out
( cd "$ROOT" && git ls-files -z --cached --others --exclude-standard | tar --null --ignore-failed-read -T - -cf - 2>/dev/null ) \
  | ( cd "$SANDBOX" && tar -xf - )
if [ -e "$SANDBOX/data" ] || [ ! -f "$SANDBOX/index.php" ]; then
  echo "FAIL  sandbox copy is not clean (data/ present or index.php missing)"; exit 1
fi

SBASE="${BASE%/*}/$(basename "$SANDBOX")"
echo "Sandbox: $SANDBOX"
echo "Served at: $SBASE"
echo
"$PHP" "$(winpath "$ROOT/tests/e2e.php")" "$SBASE" "$(winpath "$SANDBOX")"
