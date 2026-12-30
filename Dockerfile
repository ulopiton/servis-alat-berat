FROM php:8.4-cli

RUN apt-get update && apt-get install -y git unzip

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql zip gd intl bcmath exif

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN printf 'upload_max_filesize=10M\npost_max_size=64M\nmemory_limit=512M\n' > /usr/local/etc/php/conf.d/app.ini

WORKDIR /app
COPY . .
RUN composer install

EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
