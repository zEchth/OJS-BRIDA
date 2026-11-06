FROM php:8.4-fpm-alpine

ARG DOCKER_UID=1000

ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/

RUN apk add --no-cache git unzip bash \
 && install-php-extensions pdo_mysql bcmath intl gd zip opcache pcntl redis exif

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

RUN adduser -D -u ${DOCKER_UID} app
USER app
WORKDIR /var/www/html