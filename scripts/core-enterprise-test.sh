#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
docker run --rm -v "$PWD/packages/affiliate-core-bundle:/app" -w /app composer:2 sh -ec '
php -v
composer install --no-interaction --prefer-dist
find src tests -name "*.php" -exec php -l {} \;
composer test
composer analyse
composer architecture
'
