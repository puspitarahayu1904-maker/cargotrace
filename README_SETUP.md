# CargoTrace - setup & run (Laravel 12 + MySQL)

## 1. Prerequisites
PHP 8.3+, Composer, Node.js 20+, MySQL 8 (XAMPP/Laragon is fine), Git.

## 2. Create a fresh Laravel project and install the API stack
```bash
composer create-project laravel/laravel cargotrace
cd cargotrace
php artisan install:api          # installs Laravel Sanctum + routes/api.php (answer "no" if it asks to run migrations)
```

## 3. Copy this overlay into the project
Unzip `cargotrace-overlay.zip` INTO the `cargotrace` folder and choose "overwrite" when asked
(it replaces app/Models/User.php, routes/web.php, routes/api.php, resources/css/app.css, DatabaseSeeder.php).

## 4. Configure .env
```ini
APP_NAME=CargoTrace
APP_TIMEZONE=Asia/Jakarta
APP_DEBUG=true            # false in production

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=

# Group-specific parameters (change per your group's scenario)
DELAY_LOW_MAX=6
DELAY_MEDIUM_MAX=24
DELAY_ALERT_HOURS=12
VESSEL_SPEED_KMH=32
```
Create the database first: `CREATE DATABASE cargotrace CHARACTER SET utf8mb4;`

## 5. Migrate, seed, run
```bash
php artisan migrate:fresh --seed
npm install
npm run dev            # keep this terminal open (Tailwind via Vite)
```
In a second terminal:
```bash
php artisan serve      # http://127.0.0.1:8000
```

Demo logins (password `password`): admin@cargotrace.test, operator@cargotrace.test, customer1@cargotrace.test, customer2@cargotrace.test

## 6. Run tests
```bash
php artisan test
```
(Tests use in-memory SQLite: enable `pdo_sqlite` in php.ini if needed.)

## 7. Try the API
Import `CargoTrace.postman_collection.json` into Postman, run **Login**, paste the token into the `token` collection variable.

## Re-seed so ships are mid-voyage again
All dates are generated relative to "now" - run `php artisan migrate:fresh --seed` before a demo.
