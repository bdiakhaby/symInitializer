# syntax=docker/dockerfile:1
# Image PHP-FPM [[ options.php_version ]] (multi-étapes : base → dev / prod).
FROM php:[[ options.php_version ]]-fpm-alpine AS base

RUN apk add --no-cache git unzip icu-libs [[ options.database == 'mysql' ? '' : 'postgresql-libs' ]] \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev [[ options.database == 'mysql' ? '' : 'postgresql-dev' ]] linux-headers \
    && docker-php-ext-install -j"$(nproc)" intl opcache [[ options.database == 'mysql' ? 'pdo_mysql' : 'pdo_pgsql' ]] \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
WORKDIR /srv/app

# Image de développement : le code est monté en volume par compose.yaml.
FROM base AS dev
ENV APP_ENV=dev
RUN apk add --no-cache --virtual .xdebug-deps $PHPIZE_DEPS linux-headers \
    && pecl install xdebug && docker-php-ext-enable xdebug \
    && apk del .xdebug-deps
COPY docker/php/xdebug.ini /usr/local/etc/php/conf.d/zz-xdebug.ini

# Image de production : dépendances installées sans outils de dev, code copié.
FROM base AS prod
ENV APP_ENV=prod
COPY composer.json symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress
COPY . .
RUN composer dump-autoload --classmap-authoritative --no-dev \
    && composer run-script --no-dev auto-scripts \
    && chown -R www-data:www-data var
USER www-data
