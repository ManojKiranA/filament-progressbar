#!/usr/bin/env bash
# Runs the Pest suite against Filament 4 in a throwaway copy, so the working
# tree (which resolves Filament 5) stays untouched. First run is slow: it
# installs a full dependency tree.
#
# Usage: bash bin/test-filament-4.sh [workdir]
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
work="${1:-${TMPDIR:-/tmp}/filament-progressbar-f4}"

mkdir -p "$work"
for item in src config resources tests phpunit.xml.dist composer.json; do
    rm -rf "${work:?}/$item"
    cp -r "$root/$item" "$work/$item"
done

cd "$work"
sed -i 's#"filament/filament": "[^"]*"#"filament/filament": "^4.0"#' composer.json
composer update --no-interaction --no-progress --prefer-stable
grep -A1 '"name": "filament/filament"' composer.lock | grep version
vendor/bin/pest --compact
