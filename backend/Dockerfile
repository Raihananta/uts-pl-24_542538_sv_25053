# ---- Tahap 1: install dependensi PHP ----
FROM composer:2.8.6 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --ignore-platform-reqs \
    && cp vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php

# ---- Tahap 2: FrankenPHP (non-root) ----
FROM dunglas/frankenphp:1-php8.3-alpine
RUN install-php-extensions pcntl pdo_mysql \
    && addgroup -g 1000 -S appgroup \
    && adduser -u 1000 -S appuser -G appgroup

WORKDIR /app
COPY --from=vendor --chown=appuser:appgroup /app ./

RUN mkdir -p /app/storage/framework/cache/data \
             /app/storage/framework/sessions \
             /app/storage/framework/views \
             /app/storage/logs \
             /app/bootstrap/cache \
             /data/caddy \
             /config/caddy \
    && chown -R appuser:appgroup /app/storage /app/bootstrap/cache /data/caddy /config/caddy

ENV LARAVEL_OCTANE=1 \
    XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data

USER appuser
EXPOSE 8000
CMD sh -c 'php artisan migrate --force && exec frankenphp run --config /app/Caddyfile'
