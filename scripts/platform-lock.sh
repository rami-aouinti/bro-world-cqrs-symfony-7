#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
docker build --target toolchain -f infrastructure/platform/Dockerfile -t bro-world/php84-toolchain .
for service in user catalog inventory order shipping; do
  docker run --rm --user "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer \
    -v "$PWD:/workspace" -w "/workspace/services/$service-service" bro-world/php84-toolchain \
    sh -ec 'if [ ! -f composer.lock ]; then composer update --no-install --no-scripts --no-interaction --prefer-dist; else composer validate --no-check-publish; fi'
done
echo 'Commit the five generated composer.lock files before publishing production images.'
