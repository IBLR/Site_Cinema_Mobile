FROM dunglas/frankenphp:1-php8.4-alpine AS base

RUN apk add --no-cache ca-certificates && update-ca-certificates \
    && install-php-extensions \
    pdo_mysql \
    intl \
    opcache \
    zip

WORKDIR /app

ENV SERVER_ROOT=/app/public

#--------------------------------------------------------------------------------------------------------

FROM base AS dev

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

RUN mkdir -p /data/caddy /config/caddy /app/var \
    && chown -R 1000:1000 /data/caddy /config/caddy /app
USER 1000:1000

ENV APP_ENV=dev \
    APP_DEBUG=1 \
    SERVER_NAME=:8000

EXPOSE 8000

#--------------------------------------------------------------------------------------------------------

FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock symfony.lock* ./

RUN composer install --no-dev --no-scripts --no-progress --prefer-dist

#--------------------------------------------------------------------------------------------------------

FROM base AS prod

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

ENV APP_ENV=prod \
    APP_DEBUG=0

COPY . .

COPY --from=vendor /app/vendor ./vendor

RUN APP_SECRET=build_secret_placeholder \
    DATABASE_URL="mysql://fake:fake@127.0.0.1:3306/fake?serverVersion=8.0.32&charset=utf8mb4" \
    CLOUDINARY_URL="cloudinary://fake:fake@fake" \
    MAILER_DSN="null://null" \
    php bin/console assets:install public \
    && APP_SECRET=build_secret_placeholder \
    DATABASE_URL="mysql://fake:fake@127.0.0.1:3306/fake?serverVersion=8.0.32&charset=utf8mb4" \
    CLOUDINARY_URL="cloudinary://fake:fake@fake" \
    MAILER_DSN="null://null" \
    php bin/console importmap:install \
    && APP_SECRET=build_secret_placeholder \
    DATABASE_URL="mysql://fake:fake@127.0.0.1:3306/fake?serverVersion=8.0.32&charset=utf8mb4" \
    CLOUDINARY_URL="cloudinary://fake:fake@fake" \
    MAILER_DSN="null://null" \
    php bin/console asset-map:compile \
    && APP_SECRET=build_secret_placeholder \
    DATABASE_URL="mysql://fake:fake@127.0.0.1:3306/fake?serverVersion=8.0.32&charset=utf8mb4" \
    CLOUDINARY_URL="cloudinary://fake:fake@fake" \
    MAILER_DSN="null://null" \
    php bin/console cache:warmup --env=prod \
    && apk add --no-cache libcap \
    && setcap -r /usr/local/bin/frankenphp \
    && apk del libcap \
    && chown -R www-data:www-data /app /data/caddy /config/caddy

EXPOSE 10000

USER www-data

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["sh", "-c", "php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration && SERVER_NAME=:${PORT:-10000} exec docker-php-entrypoint --config /etc/frankenphp/Caddyfile"]
