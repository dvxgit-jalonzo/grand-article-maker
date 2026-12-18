# Targets: dev (code is mounted), app and web (code is inside the image, for publishing).
FROM php:8.5-fpm AS base
WORKDIR /var/www/app
COPY docker/php/app.ini /usr/local/etc/php/conf.d/zz-app.ini

FROM base AS dev
COPY --from=composer:2.11 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends git unzip && rm -rf /var/lib/apt/lists/*

FROM composer:2.11 AS vendor
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

FROM node:26-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js ./
COPY resources resources
RUN npm run build

FROM base AS app
COPY . .
COPY --from=vendor /app/vendor vendor
COPY --from=assets /app/public/build public/build
RUN mkdir -p storage/data && php artisan package:discover && php artisan view:cache && chown -R www-data:www-data storage bootstrap/cache
# The database (whitelist, logs, sessions) lives in a volume; its tables are made or updated at each start.
CMD ["sh", "-c", "su -s /bin/sh www-data -c 'php artisan migrate --force' && exec php-fpm"]

FROM nginx:1.31.8-alpine AS web
COPY docker/nginx/site.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/app/public /var/www/app/public
