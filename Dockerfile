# 1. Dasar PHP
FROM php:8.4-cli AS base
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql zip gd intl bcmath exif opcache
RUN printf 'upload_max_filesize=10M\npost_max_size=64M\nmemory_limit=512M\n' > /usr/local/etc/php/conf.d/app.ini
WORKDIR /app

# 2. Dependensi PHP (di-cache selama composer.lock tidak berubah)
FROM base AS vendor
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize

# 3. Asset Vite
FROM node:22-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
COPY packages ./packages
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# 4. Image akhir
FROM base
COPY --from=vendor /app .
COPY --from=assets /app/public/build ./public/build
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
