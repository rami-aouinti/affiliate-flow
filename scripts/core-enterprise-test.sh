#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
docker run --rm -v "$PWD/packages/affiliate-core-bundle:/app" -w /app composer:2 sh -ec '
php -v
if [ -f composer.lock ] && composer validate --no-check-publish --no-check-all >/dev/null 2>&1; then
  composer install --no-interaction --prefer-dist
else
  composer update --no-interaction --prefer-dist
fi
find src tests -name "*.php" -exec php -l {} \;
composer test
composer analyse
composer architecture
'
