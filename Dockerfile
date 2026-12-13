# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Base PHP runtime (Alpine) with the extensions the app needs.
# Build-only dependencies are removed in the same layer so they never reach
# the final image.
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS php

RUN apk add --no-cache \
        ca-certificates \
        freetype \
        icu-libs \
        libjpeg-turbo \
        libpng \
        libwebp \
        libzip \
        oniguruma \
        su-exec \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        freetype-dev \
        icu-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring bcmath zip intl gd \
    && apk del .build-deps

WORKDIR /var/www/html

# ---------------------------------------------------------------------------
# Composer dependencies (production only).
# ---------------------------------------------------------------------------
FROM php AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY . .

RUN composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts

# ---------------------------------------------------------------------------
# Frontend build. Based on PHP (Debian) because the Wayfinder Vite plugin
# shells out to `php artisan wayfinder:generate` during the build.
# Node is copied in from the official image so the glibc-only build tooling
# resolves.
# ---------------------------------------------------------------------------
FROM php:8.4-cli-bookworm AS assets

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libicu-dev \
        libonig-dev \
        libstdc++6 \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring bcmath zip intl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules

RUN ln -sf /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /app

COPY package.json package-lock.json ./

RUN npm ci

COPY . .

COPY --from=vendor /app/vendor ./vendor

RUN npm run build

# ---------------------------------------------------------------------------
# Final runtime image: PHP-FPM + Caddy.
# ---------------------------------------------------------------------------
FROM php AS app

# Caddy is a single static binary; copy it from the official image.
COPY --from=caddy:2-alpine /usr/bin/caddy /usr/bin/caddy

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p \
        bootstrap/cache \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

ENTRYPOINT ["entrypoint.sh"]
