# syntax=docker/dockerfile:1
FROM php:8.4-apache-bookworm AS toolchain
ARG PHP_BUILD_JOBS=2
RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev libzip-dev librabbitmq-dev libssl-dev libcurl4-openssl-dev libonig-dev libpng-dev libjpeg62-turbo-dev libwebp-dev unzip git \
    && docker-php-ext-install -j"$PHP_BUILD_JOBS" pdo_mysql intl opcache pcntl zip \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$PHP_BUILD_JOBS" gd \
    && for ext in curl mbstring; do php -m | grep -qi "^$ext$" || docker-php-ext-install -j"$PHP_BUILD_JOBS" "$ext"; done \
    && pecl install amqp-2.1.2 redis-6.1.0 \
    && docker-php-ext-enable amqp redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /workspace

FROM toolchain AS dependencies
ARG SERVICE
WORKDIR /workspace
COPY packages/ packages/
COPY services/${SERVICE}-service/ services/${SERVICE}-service/
WORKDIR /workspace/services/${SERVICE}-service
ENV COMPOSER_MAX_PARALLEL_HTTP=4 COMPOSER_CACHE_DIR=/tmp/composer-cache COMPOSER_PROCESS_TIMEOUT=900
RUN --mount=type=cache,id=platform-composer,target=/tmp/composer-cache,sharing=locked \
    test -f composer.lock \
    && (composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress --classmap-authoritative \
        || (sleep 5 && composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress --classmap-authoritative) \
        || (sleep 10 && composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress --classmap-authoritative)) \
    && composer check-platform-reqs --no-dev \
    && rm -rf tests phpunit.xml.dist vendor/bro-world/shared-core-bundle/tests

FROM php:8.4-apache-bookworm AS runtime
ARG SERVICE
ENV APP_ENV=prod APP_DEBUG=0
RUN apt-get update && apt-get install -y --no-install-recommends libicu72 libzip4 librabbitmq4 libssl3 libcurl4 libonig5 libpng16-16 libjpeg62-turbo libwebp7 \
    && rm -rf /var/lib/apt/lists/*
COPY --from=toolchain /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=toolchain /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
COPY infrastructure/platform/php.ini /usr/local/etc/php/conf.d/zz-platform.ini
WORKDIR /app
COPY --from=dependencies --chown=www-data:www-data /workspace/services/${SERVICE}-service/ /app/
COPY infrastructure/platform/apache.conf /etc/apache2/sites-available/000-default.conf
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
    && a2enmod rewrite headers \
    && printf '%s\n' 'export APACHE_RUN_USER=www-data' 'export APACHE_RUN_GROUP=www-data' 'export APACHE_PID_FILE=/tmp/apache2/apache2.pid' 'export APACHE_RUN_DIR=/tmp/apache2' 'export APACHE_LOCK_DIR=/tmp/apache2' 'export APACHE_LOG_DIR=/tmp/apache2' 'export LANG=C' > /etc/apache2/envvars \
    && mkdir -p /tmp/apache2 /app/var/cache /app/var/log /app/var/reporting-exports \
    && chown -R www-data:www-data /tmp/apache2 /app/var \
    && php -v
USER www-data
EXPOSE 8080
CMD ["apache2-foreground"]
