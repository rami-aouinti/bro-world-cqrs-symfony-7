#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
dc=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml)
shop=$("${dc[@]}" config --format json | python3 -c 'import json,sys; print(json.load(sys.stdin)["services"]["catalog-service"]["environment"]["SHOP_PUBLIC_ORIGIN"])')
"${dc[@]}" exec -T keycloak bash -s -- "$shop" <<'KEYCLOAK'
set -euo pipefail
shop=$1
kcadm=/opt/keycloak/bin/kcadm.sh
config=$(mktemp)
rm -f "$config"
trap 'rm -f "$config"' EXIT
"$kcadm" config credentials --config "$config" --server http://127.0.0.1:8080 --realm master --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD" >/dev/null
id=$("$kcadm" get clients --config "$config" -r bro-world -q clientId=platform-web --fields id --format csv --noquotes)
test -n "$id"
"$kcadm" update "clients/$id" --config "$config" -r bro-world -s "rootUrl=$shop" -s "baseUrl=$shop" -s "redirectUris=[\"$shop/*\"]" -s "webOrigins=[\"$shop\"]" -s "attributes.\"post.logout.redirect.uris\"=$shop/*"
"$kcadm" update realms/bro-world --config "$config" -s sslRequired=external -s 'browserSecurityHeaders.xFrameOptions=""' -s "browserSecurityHeaders.contentSecurityPolicy=frame-src 'self'; frame-ancestors 'self' $shop; object-src 'none';"
echo "Production realm updated."
KEYCLOAK
