# Pin FrankenPHP and PHP versions on Alpine (small, minimal image).
FROM dunglas/frankenphp:1.14.1-php8.3.37-alpine AS base

WORKDIR /app

# Install PHP extensions required by Laravel.
RUN install-php-extensions \
    pdo_mysql \
    mbstring \
    bcmath \
    intl \
    zip \
    pcntl \
    opcache

# Production PHP configuration.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Stage 1: Install Composer dependencies without shipping Composer in production.
FROM base AS builder

COPY --from=composer:2.8.12 /usr/bin/composer /usr/bin/composer

COPY . .

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader

RUN mkdir -p storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Stage 2: Minimal non-root production runtime.
FROM base AS production

COPY --from=builder --chown=www-data:www-data /app /app
COPY --chown=www-data:www-data Caddyfile /etc/caddy/Caddyfile

# Ensure Caddy/FrankenPHP data/config and Laravel writable dirs belong to www-data.
RUN mkdir -p /data/caddy /config/caddy \
    && chown -R www-data:www-data /data /config /app/storage /app/bootstrap/cache

ENV APP_ENV=production
ENV APP_DEBUG=false
ENV SERVER_NAME=:8000
ENV XDG_DATA_HOME=/data
ENV XDG_CONFIG_HOME=/config

USER www-data

EXPOSE 8000

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
