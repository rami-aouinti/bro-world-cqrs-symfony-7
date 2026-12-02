#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

usage='Usage: ./scripts/platform-browser-up.sh [--demo]'
case "${1:-}" in
    --help|-h) printf '%s\n' "$usage"; exit 0 ;;
    ''|--demo) ;;
    *) printf '%s\n' "$usage" >&2; exit 2 ;;
esac
if (( $# > 1 )); then
    printf '%s\n' "$usage" >&2
    exit 2
fi

docker compose version >/dev/null
docker info --format '{{.ServerVersion}}' >/dev/null
umask 077
env_file=.env.microservices
touch "$env_file"

# Keep existing credentials so previously initialized volumes remain usable.
secrets=(RABBITMQ_PASSWORD KEYCLOAK_DB_PASSWORD KEYCLOAK_ADMIN_PASSWORD PLATFORM_CLI_SECRET
    COMMERCE_INTERNAL_SECRET SHIPMENT_WEBHOOK_SECRET USER_OIDC_SECRET CATALOG_OIDC_SECRET
    INVENTORY_OIDC_SECRET)
services=(user catalog inventory order payment shipping)
for service in "${services[@]}"; do
    prefix="${service^^}"
    secrets+=("${prefix}_APP_SECRET" "${prefix}_DB_ROOT_PASSWORD" "${prefix}_DB_PASSWORD")
done
for key in "${secrets[@]}"; do
    if ! grep -Eq "^[[:space:]]*(export[[:space:]]+)?${key}[[:space:]]*=" "$env_file" &&
        [[ -z "${!key:-}" ]]; then
        secret=$(openssl rand -hex 32)
        printf '\n%s=%s\n' "$key" "$secret" >> "$env_file"
    fi
done

if [[ "${1:-}" == --demo ]]; then
    bash scripts/platform-invoice-demo-configure.sh
fi

dc=(docker compose --env-file "$env_file" -f compose.microservices.yaml --profile commerce)
apis=()
databases=()
for service in "${services[@]}"; do
    apis+=("$service-service")
    databases+=("mysql-$service")
done
workers=(catalog-worker catalog-outbox inventory-worker inventory-outbox
    order-payment-consumer order-shipment-consumer order-integration-outbox
    payment-outbox payment-reconciliation shipping-worker shipping-outbox shipping-integration-outbox)

"${dc[@]}" build "${apis[@]}" admin shop
"${dc[@]}" up -d --wait "${databases[@]}" rabbitmq redis elasticsearch keycloak
for service in "${services[@]}"; do
    "${dc[@]}" run --rm --no-deps "$service-migrate"
done
"${dc[@]}" up -d --wait "${apis[@]}" "${workers[@]}" admin shop

# Compose starts Keycloak before it can serve realm discovery.
curl -fsS --retry 30 --retry-all-errors --retry-delay 2 --max-time 5 \
    http://localhost:8081/realms/bro-world/.well-known/openid-configuration >/dev/null

if [[ "${1:-}" == --demo ]]; then
    "${dc[@]}" --profile feed build feed-import-service
    scripts/platform-import-dummyjson.sh
fi

printf '%s\n' 'Boutique  http://localhost:5173/' \
    'Admin     http://localhost:5173/admin/' \
    'Keycloak  http://localhost:8081/'
