# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Base: PHP 8.5 CLI with the extensions and OCR tools the app needs at runtime.
# ---------------------------------------------------------------------------
FROM php:8.5-cli AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        tesseract-ocr \
        poppler-utils \
        libicu-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libwebp-dev \
        libfreetype-dev \
        libsqlite3-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" intl gd pdo_sqlite zip pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# ---------------------------------------------------------------------------
# Vendor: production Composer dependencies (scripts run later, in the final image).
# ---------------------------------------------------------------------------
FROM base AS vendor

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

# ---------------------------------------------------------------------------
# Assets: Vite + Tailwind build. app.css imports Flux CSS from vendor/.
# ---------------------------------------------------------------------------
FROM node:22-bookworm-slim AS assets

WORKDIR /var/www/html

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

# ---------------------------------------------------------------------------
# App: the final image, run as a non-root user.
# ---------------------------------------------------------------------------
FROM base AS app

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PHP_CLI_SERVER_WORKERS=4 \
    OCR_TESSDATA_DIR=/opt/ocr-models \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite

COPY --from=vendor /var/www/html/vendor ./vendor
COPY . .
COPY --from=assets /var/www/html/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && useradd --create-home --uid 1000 app \
    && mkdir -p /data /opt/ocr-models storage/app/private/ocr storage/app/private/tmp \
        storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && chown -R app:app /data storage bootstrap/cache \
    && chmod +x docker/entrypoint.sh

USER app

EXPOSE 8000

ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
