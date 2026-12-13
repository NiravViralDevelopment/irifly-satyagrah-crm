#!/usr/bin/env bash
# Runs on the server after GitHub Actions has pulled the code and uploaded the built front end.
# It lives in the repo so every CRM on the same hosting account deploys only its own folder.
#
# PHP defaults to `php`. If the account's command-line PHP is older than 8.3, set PHP in the
# server's ~/.bashrc, for example: export PHP=/opt/alt/php84/usr/bin/php
set -euo pipefail

cd "$(dirname "$0")/.."

PHP="${PHP:-php}"
COMPOSER="${COMPOSER:-$(command -v composer || echo composer)}"

"$PHP" artisan down --retry=15 || true
trap '"$PHP" artisan up' EXIT

"$PHP" "$COMPOSER" install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
"$PHP" artisan migrate --force
"$PHP" artisan storage:link 2>/dev/null || true
"$PHP" artisan optimize:clear
"$PHP" artisan optimize
"$PHP" artisan queue:restart

echo "Deployed $(git rev-parse --short HEAD)."
