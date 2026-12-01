FROM php:8.4-cli-alpine
RUN apk add --no-cache ca-certificates sqlite-libs && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS sqlite-dev && (php -m | grep -qi '^pdo_sqlite$' || docker-php-ext-install pdo_sqlite) && apk del .build-deps
WORKDIR /app
COPY import.php /app/import.php
RUN mkdir -p /data && chown -R www-data:www-data /data
USER www-data
ENTRYPOINT ["php","/app/import.php"]
