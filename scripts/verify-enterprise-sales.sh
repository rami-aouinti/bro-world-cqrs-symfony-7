#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
compose=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml --profile '*')
"${compose[@]}" config --quiet
for service in catalog-service order-service billing-service reporting-service returns-service; do
  echo "== $service =="
  "${compose[@]}" run --rm --no-deps "$service" php bin/console lint:yaml config/ --parse-tags
  "${compose[@]}" run --rm --no-deps "$service" php bin/console lint:container
done
echo 'Container configuration verified. Run PHPUnit and frontend tests in a development environment with dev dependencies.'
