# syntax=docker/dockerfile:1
# Backend image for the nieuws-aggregator API (fase 3 — deploy prep).

# --- Stage 1: composer dependencies ---
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --no-progress

# --- Stage 2: runtime ---
FROM php:8.3-cli AS runtime

# intl must be built; pdo_sqlite and mbstring ship enabled in the official image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev \
    && docker-php-ext-install intl opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

ENV APP_ENV=prod
WORKDIR /app

COPY --from=vendor /app/vendor ./vendor
COPY . .

# Writable var/ (SQLite db + cache); mount a volume here to persist data.
RUN mkdir -p var && chmod -R 777 var

EXPOSE 8000

# Run migrations, then serve. Replace the built-in server with a real
# web server (FrankenPHP / nginx + php-fpm) for production traffic.
CMD ["sh", "-c", "php bin/console doctrine:migrations:migrate --no-interaction && php -S 0.0.0.0:8000 -t public"]
