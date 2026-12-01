#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
test -f .env.microservices
umask 077
for key in ORDER_DB_ROOT_PASSWORD ORDER_DB_PASSWORD ORDER_APP_SECRET PAYMENT_DB_ROOT_PASSWORD PAYMENT_DB_PASSWORD PAYMENT_APP_SECRET COMMERCE_INTERNAL_SECRET; do
  grep -q "^${key}=" .env.microservices || printf '%s=%s\n' "$key" "$(openssl rand -hex 32)" >> .env.microservices
done
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile commerce)
"${dc[@]}" build order-service payment-service shop admin
"${dc[@]}" up -d --wait mysql-order mysql-payment
for s in order payment; do "${dc[@]}" run --rm --no-deps "$s-migrate"; done
"${dc[@]}" up -d --wait --no-deps order-service payment-service
"${dc[@]}" up -d --no-deps order-payment-consumer payment-outbox
"${dc[@]}" up -d --no-deps shop admin
"${dc[@]}" up -d --no-deps --force-recreate kong
