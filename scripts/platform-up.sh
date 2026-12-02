#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
if [[ ! -f .env.microservices ]]; then
    for service in USER CATALOG INVENTORY; do
        for suffix in APP_SECRET DB_ROOT_PASSWORD DB_PASSWORD OIDC_SECRET; do
            printf '%s_%s=%s\n' "$service" "$suffix" "$(openssl rand -hex 32)"
        done
    done > .env.microservices
    for name in RABBITMQ_PASSWORD KEYCLOAK_DB_PASSWORD KEYCLOAK_ADMIN_PASSWORD PLATFORM_CLI_SECRET; do
        printf '%s=%s\n' "$name" "$(openssl rand -hex 32)" >> .env.microservices
    done
fi
scripts/platform-lock.sh
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml)
"${dc[@]}" build user-service catalog-service inventory-service shipping-service
"${dc[@]}" up -d --wait mysql-user mysql-catalog mysql-inventory rabbitmq redis elasticsearch keycloak-db
"${dc[@]}" up -d keycloak
# Ensure all bindings and schemas exist before any HTTP writes or publishers.
for service in user catalog inventory; do
    "${dc[@]}" run --rm --no-deps "$service-migrate"
done
"${dc[@]}" up -d --wait
echo 'Kong http://localhost:8100 | Keycloak http://localhost:8081'
