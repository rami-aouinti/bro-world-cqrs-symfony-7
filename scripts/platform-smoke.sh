#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
set -a
source .env.microservices
set +a
token=""
for attempt in $(seq 1 60); do
    token=$(curl -fsS http://localhost:8081/realms/bro-world/protocol/openid-connect/token \
      --data-urlencode grant_type=client_credentials --data-urlencode client_id=platform-cli \
      --data-urlencode "client_secret=$PLATFORM_CLI_SECRET" 2>/dev/null | jq -r '.access_token // empty' || true)
    [[ -n "$token" ]] && break
    sleep 2
done
[[ -n "$token" ]] || { echo 'Keycloak token unavailable' >&2; exit 1; }
api=http://localhost:8100
auth=(-H "Authorization: Bearer $token" -H "Content-Type: application/json")
unauth=$(curl -sS -o /dev/null -w '%{http_code}' "$api/api/catalog/products")
[[ "$unauth" == 401 ]] || { echo "Expected 401; got $unauth"; exit 1; }
curl -fsS -X PUT "$api/api/users/me" "${auth[@]}" -d '{"display_name":"Platform Smoke"}' | jq -e '.display_name=="Platform Smoke"'
id=$(curl -fsS -X POST "$api/api/catalog/products" "${auth[@]}" -d '{"name":"Platform smoke","cents":1000,"currency":"EUR"}' | jq -er .id)
for attempt in $(seq 1 30); do
    if curl -fsS "$api/api/inventory/products/$id" "${auth[@]}" >/dev/null 2>&1; then break; fi
    sleep 1
done
curl -fsS "$api/api/inventory/products/$id" "${auth[@]}" | jq -e '.on_hand==0'
curl -fsS -X POST "$api/api/inventory/products/$id/receive" "${auth[@]}" -d '{"quantity":10}'
for attempt in $(seq 1 30); do
    if curl -fsS "$api/api/inventory/products/$id" "${auth[@]}" | jq -e '.on_hand==10' >/dev/null; then echo "Smoke succeeded for $id"; exit 0; fi
    sleep 1
done
echo 'Inventory projection did not converge' >&2
exit 1
