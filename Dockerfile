FROM php:8.5-apache

# Ekstensi untuk Laravel + MySQL. Tambahkan ekstensi lain di sini bila dibutuhkan (mis. gd).
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libzip-dev \
 && docker-php-ext-install pdo_mysql bcmath zip \
 && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-cetakpro.ini"
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install dependensi lebih dulu agar layer ini ter-cache saat kode berubah.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist --optimize-autoloader --no-progress

COPY . .

RUN composer dump-autoload --no-dev --optimize --no-interaction \
 && php artisan package:discover --ansi \
 && mkdir -p storage/app/private storage/app/public/produk storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && ln -sfn ../storage/app/public public/storage \
 && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80
