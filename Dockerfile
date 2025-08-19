# PHP-FPM with extensions for Laravel for v3
FROM php:8.4-fpm-alpine

WORKDIR /var/www/html

RUN addgroup -S www-data && adduser -S www-data -G www-data

# System deps + PHP extensions
RUN apk add --no-cache \
    git curl mysql-client bash \
    libpng-dev libjpeg-turbo-dev freetype-dev \
    libzip-dev oniguruma-dev libxml2-dev icu-dev unzip \
    autoconf build-base \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" \
    pdo_mysql exif pcntl bcmath zip opcache gd mbstring \
 && rm -rf /var/cache/apk/*

# PhpRedis
RUN pecl install -o -f redis \
 && rm -rf /tmp/pear \
 && docker-php-ext-enable redis

# Composer
RUN curl -sS https://getcomposer.org/installer \
  | php -- --install-dir=/usr/local/bin --filename=composer \
 && composer clear-cache

RUN chown -R www-data:www-data /var/www/html

# Switch to the non-root user
USER www-data
