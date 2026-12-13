#!/usr/bin/env bash
# Runs on the server after GitHub Actions has pulled the code and uploaded the built front end.
# It lives in the repo so every CRM on the same hosting account deploys only its own folder.
set -euo pipefail

cd "$(dirname "$0")/.."

# Hostinger's default command-line PHP is older than the app needs.
if [ -x /opt/alt/php84/usr/bin/php ]; then
    export PATH="/opt/alt/php84/usr/bin:$PATH"
fi

if [ ! -f .env ]; then
    echo "There is no .env on the server yet. Set the server up first." >&2
    exit 1
fi

php artisan down --retry=15 || true
trap 'php artisan up' EXIT

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan optimize:clear
php artisan optimize
php artisan queue:restart

echo "Deployed $(git rev-parse --short HEAD)."
