FROM composer:2 AS composer
FROM php:8.4-cli-alpine AS search-base
RUN apk add --no-cache libpq oniguruma curl rabbitmq-c libxml2 && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev oniguruma-dev rabbitmq-c-dev linux-headers libxml2-dev && docker-php-ext-install -j2 pdo_pgsql mbstring sockets dom xml xmlwriter xmlreader && pecl install amqp && docker-php-ext-enable amqp && apk del .build-deps
COPY --from=composer /usr/bin/composer /usr/bin/composer
WORKDIR /workspace/services/feed-import-service
COPY packages/affiliate-core-bundle /workspace/packages/affiliate-core-bundle
COPY services/feed-import-service/ ./
COPY fixtures/catalog.csv fixtures/catalog.csv
COPY contracts/grpc/catalog/v1/import.proto proto/import.proto
RUN apk add --no-cache protobuf && mkdir -p generated && protoc -I proto --php_out=generated proto/import.proto
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts
EXPOSE 8080
CMD ["php","-S","0.0.0.0:8080","-t","public","public/router.php"]

FROM ghcr.io/roadrunner-server/roadrunner:2025.1.5 AS rr-binary
FROM search-base AS default
COPY --from=rr-binary /usr/bin/rr /usr/local/bin/rr
CMD ["rr","serve","-c",".rr.yaml"]

FROM default AS grpc
RUN apk add --no-cache libstdc++ && apk add --no-cache --virtual .grpc-build $PHPIZE_DEPS linux-headers && pecl install grpc && docker-php-ext-enable grpc && apk del .grpc-build
