FROM composer:2 AS composer

FROM node:24-alpine AS frontend_dev
WORKDIR /app
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0"]

FROM frontend_dev AS frontend_build
RUN npm run build

FROM dunglas/frankenphp:1-php8.4 AS php_base
WORKDIR /app
RUN install-php-extensions intl opcache pcntl pdo_pgsql zip
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/app-entrypoint
ENV SERVER_NAME=:8080 COMPOSER_ALLOW_SUPERUSER=1
EXPOSE 8080
ENTRYPOINT ["app-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

FROM php_base AS php_dev
RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

FROM php_base AS php_prod
ENV APP_ENV=prod APP_DEBUG=0
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY backend/composer.json backend/composer.lock backend/symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY backend/ ./
RUN composer dump-autoload --no-dev --classmap-authoritative \
    && php bin/console cache:clear \
    && mkdir -p var /data /config \
    && chown -R www-data:www-data var /data /config
COPY --from=frontend_build /app/dist /srv/frontend
USER www-data
