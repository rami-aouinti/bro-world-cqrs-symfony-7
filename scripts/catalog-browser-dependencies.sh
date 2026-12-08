#!/usr/bin/env bash
# CI-only: start real public storefront dependencies in the isolated runner.
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
test -f .env.microservices
services=(blog marketing configuration homepage)
apis=()
dbs=()
for service in "${services[@]}"; do
  prefix="${service^^}"
  for suffix in APP_SECRET DB_ROOT_PASSWORD DB_PASSWORD; do
    key="${prefix}_${suffix}"
    if ! grep -Eq "^$key=." .env.microservices; then
      printf '%s=%s\n' "$key" "$(openssl rand -hex 32)" >> .env.microservices
    fi
  done
  apis+=("$service-service")
  dbs+=("mysql-$service")
done
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile media --profile blog --profile marketing --profile configuration --profile homepage)
"${dc[@]}" build "${apis[@]}"
"${dc[@]}" up -d --wait --wait-timeout 180 "${dbs[@]}"
for service in "${services[@]}"; do
  "${dc[@]}" run --rm --no-deps "$service-migrate"
done
"${dc[@]}" up -d --no-deps --wait --wait-timeout 180 "${apis[@]}"
# Refresh Kong DNS after new services join the network.
"${dc[@]}" up -d --no-deps --force-recreate kong
for endpoint in blog/public/footer marketing/public/newsletter/status configuration/public/shop homepage/public; do
  curl -fsS --retry 20 --retry-all-errors --retry-delay 2 --max-time 10 "http://localhost:8100/api/$endpoint" -o /dev/null
done
