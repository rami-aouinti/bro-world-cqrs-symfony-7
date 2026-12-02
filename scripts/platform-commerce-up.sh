#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
test -f .env.microservices
umask 077
for key in ORDER_DB_ROOT_PASSWORD ORDER_DB_PASSWORD ORDER_APP_SECRET PAYMENT_DB_ROOT_PASSWORD PAYMENT_DB_PASSWORD PAYMENT_APP_SECRET SHIPPING_DB_ROOT_PASSWORD SHIPPING_DB_PASSWORD SHIPPING_APP_SECRET COMMERCE_INTERNAL_SECRET SHIPMENT_WEBHOOK_SECRET; do
  grep -q "^${key}=" .env.microservices || printf '%s=%s\n' "$key" "$(openssl rand -hex 32)" >> .env.microservices
done
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile commerce)
"${dc[@]}" build inventory-service order-service payment-service shipping-service shop admin
"${dc[@]}" up -d --wait mysql-order mysql-payment mysql-shipping
for s in order payment shipping; do
  "${dc[@]}" run --rm --no-deps "$s-service" php bin/console lint:container
  "${dc[@]}" run --rm --no-deps "$s-migrate"
done
"${dc[@]}" up -d --wait --no-deps inventory-service order-service payment-service shipping-service
"${dc[@]}" up -d --no-deps inventory-worker inventory-outbox order-worker order-outbox order-checkout-recovery order-payment-consumer order-shipment-consumer payment-outbox order-integration-outbox shipping-worker shipping-outbox shipping-integration-outbox
"${dc[@]}" up -d --no-deps shop admin
"${dc[@]}" up -d --no-deps --force-recreate kong
