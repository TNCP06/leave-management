# syntax=docker/dockerfile:1

# Image PHP-FPM untuk menjalankan aplikasi Laravel.
# Dipakai oleh service `app` dan `queue` di docker-compose.yml.
FROM php:8.3-fpm AS base

# Dependency sistem untuk ekstensi PHP yang dibutuhkan aplikasi.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libicu-dev libzip-dev libonig-dev default-mysql-client \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath intl zip pcntl opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Composer (ambil binari dari image resmi).
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Konfigurasi PHP khusus aplikasi.
COPY docker/php/local.ini /usr/local/etc/php/conf.d/local.ini

WORKDIR /var/www/html

# Install dependency lebih dulu (manfaatkan layer cache Docker).
COPY composer.json composer.lock* ./
RUN composer install --no-interaction --no-scripts --prefer-dist --no-dev || true

# Salin sisa source.
COPY . .

# Jalankan autoload + discovery setelah seluruh source ada.
RUN composer install --no-interaction --prefer-dist --no-dev \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
