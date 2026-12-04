# ---------- Tahap 1: bangun CSS/JS (npm run build) ----------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY . .
RUN npm run build

# ---------- Tahap 2: aplikasi Laravel (PHP 8.3) ----------
FROM php:8.3-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libzip-dev libsqlite3-dev libonig-dev libicu-dev \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring zip bcmath intl pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# pasang pustaka PHP (lapisan terpisah supaya build berikutnya lebih cepat)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-autoloader --no-scripts

# salin seluruh kode, lalu hasil build CSS/JS dari tahap 1
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev --no-scripts

# Hosting memakai HTTPS di depan aplikasi: beri tahu Laravel supaya link tidak jadi http
RUN sed -i "1s|<?php|<?php if ((\$_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') { \$_SERVER['HTTPS'] = 'on'; }|" public/index.php

RUN sed -i 's/\r$//' docker/start.sh && chmod +x docker/start.sh

# Jalankan sebagai pengguna biasa (ID 1000)
RUN useradd -m -u 1000 app \
    && mkdir -p database bootstrap/cache storage/logs \
       storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && chown -R app:app /var/www/html
USER app

# Pengaturan database (DB_*), APP_KEY, APP_URL dll diisi lewat Environment Variables di dashboard hosting.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PHP_CLI_SERVER_WORKERS=4 \
    PORT=7860

EXPOSE 7860
CMD ["sh", "docker/start.sh"]