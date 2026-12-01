# Deployment notes

Any PHP 8.3 host with MySQL works (VPS, Railway, Render, shared hosting with SSH).

1. `git clone` the repository on the server; `composer install --no-dev --optimize-autoloader`.
2. Create the database; `cp .env.example .env`, fill `APP_URL`, `DB_*`, set `APP_ENV=production`, `APP_DEBUG=false`; `php artisan key:generate`.
3. `php artisan migrate --force && php artisan db:seed --force` (demo data and demo accounts).
4. Build assets: `npm ci && npm run build` (the `@vite` directive needs the build output in production).
5. Point the web server document root to `public/`; make `storage` and `bootstrap/cache` writable.
6. `php artisan config:cache route:cache view:cache`.

**Live URL:** _add your deployed URL and demo credentials here._
