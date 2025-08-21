# PHP-FPM with extensions for Laravel for v3
# This image is based on the official PHP image with FPM and Alpine Linux.
FROM php:8.4-fpm-alpine

# Set the working directory for the application
WORKDIR /var/www/html

# System dependencies and PHP extensions
# We're keeping the 'redis' package for the redis-cli command-line tool.
RUN apk add --no-cache \
    git curl mysql-client bash redis \
    libpng-dev libjpeg-turbo-dev freetype-dev \
    libzip-dev oniguruma-dev libxml2-dev icu-dev unzip \
    autoconf build-base \
    librdkafka-dev \
&& docker-php-ext-configure gd --with-freetype --with-jpeg \
&& docker-php-ext-install -j"$(nproc)" \
    pdo_mysql exif pcntl bcmath zip opcache gd mbstring \
&& rm -rf /var/cache/apk/*

# PhpRedis
RUN pecl install -o -f redis \
 && rm -rf /tmp/pear \
 && docker-php-ext-enable redis
 

# Install the rdkafka extension via pecl
RUN pecl install -o -f rdkafka \
&& rm -rf /tmp/pear \
&& docker-php-ext-enable rdkafka

# Composer
RUN curl -sS https://getcomposer.org/installer \
 | php -- --install-dir=/usr/local/bin --filename=composer \
&& composer clear-cache

RUN chown -R root:root /var/www/html

# Switch to the non-root user for security
USER root
