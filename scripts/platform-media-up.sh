#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
test -f .env.microservices || { echo 'Run platform-up.sh first'; exit 1; }
for name in CATALOG_S3_ACCESS_KEY CATALOG_S3_SECRET_KEY; do
  if ! grep -q "^${name}=" .env.microservices; then
    printf '%s=%s\n' "$name" "$(openssl rand -hex 24)" >> .env.microservices
  fi
done
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile media)
"${dc[@]}" up -d rustfs
"${dc[@]}" up -d --wait mysql-catalog
"${dc[@]}" build catalog-service
"${dc[@]}" build shop
"${dc[@]}" build admin
"${dc[@]}" run --rm --no-deps catalog-migrate
"${dc[@]}" up -d --no-deps --force-recreate catalog-service catalog-worker catalog-outbox catalog-media-worker shop admin
"${dc[@]}" up -d --no-deps --force-recreate kong
echo 'Media enabled. Upload from Admin product detail.'
