FROM ghcr.io/thedevs-cz/php:8.5

ENV APP_ENV="prod" \
    APP_DEBUG=0 \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0 \
    FRANKENPHP_WORKER=1

RUN rm -f $PHP_INI_DIR/conf.d/docker-php-ext-xdebug.ini
# Logos are capped at 2 MB by the app; the PHP limits are the outer ring.
RUN printf 'post_max_size=4M\nupload_max_filesize=3M\nmax_input_vars=300\nexpose_php=Off\n' > $PHP_INI_DIR/conf.d/99-app-limits.ini

COPY --link --chmod=755 .docker/on-startup.sh /docker-entrypoint.d/
COPY --link .docker/Caddyfile /etc/caddy/Caddyfile

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader

COPY . .

RUN composer install --no-dev --no-interaction --classmap-authoritative \
    && rm -rf var/cache/* \
    && APP_SECRET=build bin/console importmap:install \
    && APP_SECRET=build bin/console asset-map:compile \
    && APP_SECRET=build bin/console cache:warmup

ARG APP_VERSION=dev
ENV APP_VERSION="${APP_VERSION}" \
    SENTRY_RELEASE="${APP_VERSION}"

HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://localhost:80/-/health-check/liveness || exit 1
