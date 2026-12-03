# syntax=docker/dockerfile:1

FROM node:24-slim AS assets
WORKDIR /app

COPY .npmrc package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM php:8.5-apache AS php-base

RUN docker-php-ext-install -j"$(nproc)" pdo_mysql

FROM php-base AS vendor
WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    && composer check-platform-reqs --no-dev

FROM php-base AS app
WORKDIR /var/www/html

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN a2enmod rewrite \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/000-default.conf \
        /etc/apache2/apache2.conf \
        /etc/apache2/conf-available/*.conf \
    && printf '%s\n' \
        'ServerName localhost' \
        '<Directory /var/www/html/public>' \
        '    Options -Indexes +FollowSymLinks' \
        '    AllowOverride All' \
        '    Require all granted' \
        '</Directory>' \
        > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel \
    && printf '%s\n' \
        '<IfModule mpm_prefork_module>' \
        '    StartServers             2' \
        '    MinSpareServers          2' \
        '    MaxSpareServers          4' \
        '    MaxRequestWorkers       10' \
        '    MaxConnectionsPerChild 1000' \
        '</IfModule>' \
        > /etc/apache2/mods-available/mpm_prefork.conf \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'memory_limit = 128M' \
        'upload_max_filesize = 10M' \
        'post_max_size = 12M' \
        'expose_php = Off' \
        'display_errors = Off' \
        'log_errors = On' \
        'error_log = /dev/stderr' \
        'opcache.enable = 1' \
        'opcache.memory_consumption = 64' \
        'opcache.interned_strings_buffer = 8' \
        'opcache.max_accelerated_files = 10000' \
        'opcache.validate_timestamps = 0' \
        > "$PHP_INI_DIR/conf.d/99-laravel.ini"

COPY --chown=www-data:www-data . /var/www/html
COPY --from=vendor --chown=www-data:www-data /app/vendor /var/www/html/vendor
COPY --from=assets --chown=www-data:www-data /app/public/build /var/www/html/public/build
COPY --chmod=755 docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN rm -f /var/www/html/docker-entrypoint.sh \
    && mkdir -p \
        /var/www/html/storage/app/private \
        /var/www/html/storage/app/public \
        /var/www/html/storage/framework/cache/data \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/logs \
        /var/www/html/bootstrap/cache \
    && php artisan package:discover --ansi --no-interaction \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
