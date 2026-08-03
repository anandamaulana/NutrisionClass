FROM composer:2 AS composer

FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev unzip libpng-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-configure gd \
    && docker-php-ext-install pdo pdo_mysql mbstring gd \
    && a2enmod rewrite

COPY --from=composer /usr/bin/composer /usr/bin/composer

COPY docker/php/000-default.conf /etc/apache2/sites-available/000-default.conf
