# syntax=docker/dockerfile:1

# ==============================================================================
# Stage 1: Base PHP 8.4 (FPM + Nginx) with required extensions
# ==============================================================================
FROM serversideup/php:8.4-fpm-nginx AS base

USER root
RUN install-php-extensions \
    pdo_mysql \
    intl \
    gd \
    exif \
    zip \
    bcmath \
    opcache

USER www-data

# ==============================================================================
# Stage 2: Install PHP production dependencies (Composer)
# ==============================================================================
FROM base AS vendor

WORKDIR /var/www/html
COPY --chown=www-data:www-data composer.json composer.lock ./

# Defer scripts & autoloader until full app source is present in final stage
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

# ==============================================================================
# Stage 3: Build frontend assets (Vite 8 + Tailwind CSS v4)
# ==============================================================================
FROM node:22-alpine AS assets

WORKDIR /app
ENV NODE_OPTIONS="--max-old-space-size=1024"

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources/ ./resources/
# app/ and vendor/ are required by @import/@source in app.css and Filament theme.css
COPY app/ ./app/
COPY --from=vendor /var/www/html/vendor/ ./vendor/

RUN npm run build

# ==============================================================================
# Stage 4: Production runtime image
# ==============================================================================
FROM base AS production

WORKDIR /var/www/html

# PHP-FPM, OPcache & Laravel autorun tuning for 3.2 GiB RAM homelab
# NOTE: AUTORUN_LARAVEL_OPTIMIZE must stay "false" because routes/web.php and
# routes/tenant.php define Closure routes (route:cache will crash on boot).
ENV PHP_MEMORY_LIMIT="256M" \
    PHP_OPCACHE_ENABLE="1" \
    PHP_OPCACHE_MEMORY_CONSUMPTION="128" \
    PHP_FPM_PM_CONTROL="dynamic" \
    PHP_FPM_PM_MAX_CHILDREN="8" \
    PHP_FPM_PM_START_SERVERS="2" \
    PHP_FPM_PM_MIN_SPARE_SERVERS="1" \
    PHP_FPM_PM_MAX_SPARE_SERVERS="3" \
    PHP_UPLOAD_MAX_FILE_SIZE="25M" \
    PHP_POST_MAX_SIZE="30M" \
    NGINX_CLIENT_MAX_BODY_SIZE="30M" \
    SSL_MODE="off" \
    AUTORUN_ENABLED="true" \
    AUTORUN_LARAVEL_STORAGE_LINK="true" \
    AUTORUN_LARAVEL_OPTIMIZE="false" \
    AUTORUN_LARAVEL_MIGRATION="false"

# Copy application source, Composer vendor, and Vite build output owned by www-data
COPY --chown=www-data:www-data . /var/www/html
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor /var/www/html/vendor
COPY --chown=www-data:www-data --from=assets /app/public/build /var/www/html/public/build

# Ensure writable Laravel runtime directories exist with www-data ownership
USER root
RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Build optimized autoloader and run package:discover + filament:upgrade as www-data
USER www-data
RUN composer dump-autoload --no-dev --optimize --no-interaction --no-scripts \
    && php artisan package:discover --ansi \
    && php artisan filament:upgrade

EXPOSE 8080
