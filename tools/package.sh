#!/bin/bash
# Baut das Paket fuer Benutzer aus dem letzten Commit: dist/board3_portal_<version>.zip
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
[ -z "$(git status --porcelain)" ] || echo "Achtung: Es gibt Aenderungen, die nicht im Commit und damit nicht im Paket sind"
VERSION=$(git show HEAD:composer.json | sed -n 's/^\t"version": "\(.*\)",$/\1/p' | head -1)
mkdir -p dist
git archive --format=zip --prefix=board3/portal/ -o "dist/board3_portal_$VERSION.zip" HEAD
echo "dist/board3_portal_$VERSION.zip"
