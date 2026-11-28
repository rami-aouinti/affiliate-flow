FROM composer:2 AS composer
FROM php:8.4-cli-alpine
RUN apk add --no-cache libpq rabbitmq-c libxml2 oniguruma curl \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev rabbitmq-c-dev libxml2-dev oniguruma-dev \
    && docker-php-ext-install -j2 pdo_pgsql mbstring dom xml xmlwriter xmlreader \
    && pecl install amqp \
    && docker-php-ext-enable amqp \
    && apk del .build-deps
COPY --from=composer /usr/bin/composer /usr/bin/composer
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock* ./
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts
COPY . .
RUN composer dump-autoload --no-interaction
EXPOSE 8080
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "public/router.php"]
