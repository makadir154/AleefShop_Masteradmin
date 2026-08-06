#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

echo "[1/6] Validating JSON files"
php -r 'json_decode(file_get_contents("composer.json"), true, 512, JSON_THROW_ON_ERROR);'
php -r 'json_decode(file_get_contents("package.json"), true, 512, JSON_THROW_ON_ERROR);'

echo "[2/6] Validating PHPUnit XML"
python3 -c 'import xml.etree.ElementTree as ET; ET.parse("phpunit.xml")'

echo "[3/6] Linting application PHP"
find app bootstrap config database installation routes tests \
  -type f -name '*.php' -print0 \
  | xargs -0 -n1 php -l >/tmp/alefmart-php-lint.log
cat /tmp/alefmart-php-lint.log | tail -n 1

echo "[4/6] Checking JavaScript syntax"
node --check resources/js/bootstrap.js
node --check resources/js/app.js
node --check webpack.mix.js

echo "[5/6] Checking removed package references"
if grep -RInE 'BeyondCode\\LaravelWebSockets|Unicodeveloper\\Paystack|Nwidart\\Modules|Fideloper\\Proxy' \
  app bootstrap config database installation resources routes tests composer.json 2>/dev/null; then
  echo "Obsolete package reference found." >&2
  exit 1
fi

echo "[6/6] Composer validation"
if command -v composer >/dev/null 2>&1; then
  composer validate --no-check-lock
else
  echo "Composer is not installed; skipped composer validate."
fi

echo "Static Laravel 12 upgrade checks passed."
