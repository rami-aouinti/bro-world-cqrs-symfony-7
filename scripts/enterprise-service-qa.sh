#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
service="${1:-}"
case "$service" in billing|reporting|returns|marketing|cart|support|loyalty|recommendation|fraud|procurement) ;; *) echo 'Specify an enterprise service'; exit 2;; esac
docker build --target toolchain -f infrastructure/platform/Dockerfile -t bro-world/php84-toolchain .
docker run --rm --user "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer \
 -v "$PWD:/workspace" -w "/workspace/services/$service-service" bro-world/php84-toolchain sh -ec '
 if [ ! -f composer.lock ]; then composer update --no-scripts --no-interaction --prefer-dist; else composer install --no-scripts --no-interaction --prefer-dist; fi
 composer validate --no-check-publish
 find src migrations tests -name "*.php" -print0 | xargs -0 -n1 php -l
 php -r '\''require "vendor/autoload.php"; foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("config")) as $f) { if ($f->getExtension()==="yaml") Symfony\Component\Yaml\Yaml::parseFile($f->getPathname()); }'\''
 vendor/bin/phpunit --fail-on-warning --fail-on-risky
 vendor/bin/phpstan analyse --no-progress --memory-limit=512M
 '
