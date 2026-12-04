#!/bin/sh
set -e
cd /var/www/html

# APP_KEY sebaiknya diisi lewat Environment Variables.
# Kalau kosong, dibuat otomatis (tapi berubah tiap restart dan membuat login lama tidak berlaku).
if [ -z "$APP_KEY" ]; then
  export APP_KEY="$(php artisan key:generate --show)"
fi

mkdir -p database bootstrap/cache storage/logs \
  storage/framework/cache/data storage/framework/sessions storage/framework/views

# Kalau DB_CONNECTION kosong, pakai SQLite di dalam container (data hilang saat container diganti).
if [ -z "$DB_CONNECTION" ] || [ "$DB_CONNECTION" = "sqlite" ]; then
  export DB_CONNECTION=sqlite
  export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
  touch "$DB_DATABASE"
fi

php artisan package:discover --ansi || true

# Buat/perbarui tabel. Kalau gagal (misal MySQL belum siap), container berhenti dan tampil di log.
php artisan migrate --force

# Data demo hanya diisi SEKALI, saat tabel users masih kosong
# (seeder tidak boleh jalan tiap restart: email akun demo unik dan akun yang mendaftar harus tetap ada).
USERS="$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();' 2>/dev/null || echo '?')"
if [ "$USERS" = "0" ]; then
  echo "Database kosong: mengisi data demo..."
  php artisan db:seed --force
fi

php artisan storage:link --force || true

echo "CargoTrace siap di port ${PORT:-7860}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-7860}"