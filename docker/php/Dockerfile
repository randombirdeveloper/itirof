ARG PHP_IMAGE_TAG=8.4.1-fpm-alpine3.20
FROM php:${PHP_IMAGE_TAG} AS base

RUN apk add --no-cache fcgi icu-dev libzip-dev oniguruma-dev $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && docker-php-ext-install pdo_mysql opcache intl mbstring zip \
    && apk del $PHPIZE_DEPS \
    && addgroup -g 10001 app \
    && adduser -D -u 10001 -G app app \
    && mkdir -p /var/www/html/storage/cache /var/www/html/storage/logs /var/www/html/storage/uploads \
    && chown -R app:app /var/www/html/storage \
    && chmod -R 0750 /var/www/html/storage

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/html

FROM base AS dev

COPY docker/php/php.dev.ini /usr/local/etc/php/conf.d/zz-env.ini
COPY --from=composer:2.8.3 /usr/bin/composer /usr/bin/composer

USER app

EXPOSE 9000

CMD ["php-fpm"]

FROM dev AS build

COPY --chown=app:app composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader

FROM base AS prod

COPY docker/php/php.prod.ini /usr/local/etc/php/conf.d/zz-env.ini
COPY --chown=app:app . /var/www/html
COPY --from=build --chown=app:app /var/www/html/vendor /var/www/html/vendor

USER app

RUN php bin/console assets:publish

EXPOSE 9000

CMD ["php-fpm"]
