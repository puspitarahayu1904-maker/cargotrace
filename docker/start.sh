#!/bin/sh
set -e
cd /var/www/html

# Kunci aplikasi: dibuat otomatis kalau belum diisi
if [ -z "$APP_KEY" ]; then
  export APP_KEY="$(php artisan key:generate --show)"
fi

mkdir -p database bootstrap/cache storage/logs \
  storage/framework/cache/data storage/framework/sessions storage/framework/views
touch database/database.sqlite

php artisan package:discover --ansi || true
php artisan migrate --force --seed
php artisan storage:link || true

echo "CargoTrace siap di port ${PORT:-7860}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-7860}"
