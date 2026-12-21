# syntax=docker/dockerfile:1

ARG FRANKENPHP_VERSION=1
ARG PHP_VERSION=8.5
ARG DEBIAN_VERSION=trixie

# =============================================================================
# Stage 1: base
# FrankenPHP with the PHP extensions and settings shared by every later stage.
# =============================================================================
FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION}-${DEBIAN_VERSION} AS base

RUN install-php-extensions pcntl intl pdo_pgsql redis \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY deploy/docker/kernel/php.ini $PHP_INI_DIR/conf.d/zz-kernel.ini

WORKDIR /app

# =============================================================================
# Stage 2: vendor
# Installs the production Composer dependencies and builds an optimized
# autoloader. Composer and unzip stay in this stage and never reach the image.
# =============================================================================
FROM base AS vendor

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy only the manifests first, so this layer stays cached until they change.
COPY apps/kernel/composer.json apps/kernel/composer.lock ./

RUN --mount=type=cache,target=/root/.composer/cache \
    composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --no-scripts \
        --no-autoloader

COPY apps/kernel/ ./

RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && cp vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php

# =============================================================================
# Stage 3: development
# Local development image. The source code is mounted from the host, Composer
# installs every dependency (dev ones included) when the container starts, and
# Octane reloads the FrankenPHP workers whenever a file changes.
# =============================================================================
FROM base AS development

ARG UID=1000
ARG GID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY deploy/docker/kernel/php.development.ini $PHP_INI_DIR/conf.d/zzz-development.ini

# The vendor directory is created here so a named volume mounted on it is
# owned by the app user.
RUN groupadd --gid "${GID}" app \
    && useradd --uid "${UID}" --gid app --create-home --shell /bin/sh app \
    && setcap -r /usr/local/bin/frankenphp \
    && chown -R app:app /data /config \
    && mkdir -p /app/vendor \
    && chown app:app /app /app/vendor

USER app

EXPOSE 8000

CMD ["sh", "-c", "composer install --no-interaction && exec php artisan octane:frankenphp --host=0.0.0.0 --port=8000 --watch"]

# =============================================================================
# Stage 4: runtime
# Production image: only what the application needs to run, owned by root and
# run as an unprivileged user that can only write to storage and bootstrap/cache.
# Serves HTTP by default.
# =============================================================================
FROM base AS runtime

ARG UID=1000
ARG GID=1000

# Drop the capability to bind privileged ports: the server listens on 8000, and
# a binary with capabilities cannot start under no-new-privileges.
RUN groupadd --gid "${GID}" app \
    && useradd --uid "${UID}" --gid app --no-create-home --shell /usr/sbin/nologin app \
    && setcap -r /usr/local/bin/frankenphp \
    && chown -R app:app /data /config

COPY --from=vendor /app/app ./app
COPY --from=vendor /app/bootstrap ./bootstrap
COPY --from=vendor /app/config ./config
COPY --from=vendor /app/database ./database
COPY --from=vendor /app/public ./public
COPY --from=vendor /app/routes ./routes
COPY --from=vendor /app/storage ./storage
COPY --from=vendor /app/vendor ./vendor
COPY --from=vendor /app/artisan /app/composer.json ./

RUN chown -R app:app storage bootstrap/cache

COPY --chmod=755 deploy/docker/kernel/entrypoint.sh /usr/local/bin/docker-entrypoint

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    OCTANE_SERVER=frankenphp

USER app

EXPOSE 8000

HEALTHCHECK --interval=10s --timeout=3s --start-period=15s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8000/up || exit 1

ENTRYPOINT ["docker-entrypoint"]

# Octane runs FrankenPHP in worker mode: the application boots once per worker
# and stays in memory between requests.
CMD ["php", "artisan", "octane:frankenphp", "--host=0.0.0.0", "--port=8000"]
