#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/app/public bootstrap/cache database
touch database/database.sqlite

chown -R app:app storage bootstrap/cache database || true
chmod -R ug+rwx storage bootstrap/cache database || true

if [ ! -d vendor ]; then
  composer install --no-dev --optimize-autoloader --no-interaction
fi

php artisan package:discover --ansi || true
php artisan storage:link --force || true

# Run migrations on start (idempotent)
php artisan migrate --force || true

exec "$@"
