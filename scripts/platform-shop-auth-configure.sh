#!/usr/bin/env bash
# Apply only to the existing localhost development realm. Never expose a wildcard frame ancestor.
set -euo pipefail
cd "$(dirname "$0")/.."
docker compose --env-file .env.microservices -f compose.microservices.yaml exec -T keycloak /bin/bash -s <<'KEYCLOAK'
set -euo pipefail
if [[ "${KC_HOSTNAME:-}" != "http://localhost:8081" ]]; then
  echo "Refusing to apply development-only frame settings to a non-local Keycloak." >&2
  exit 1
fi
config=$(mktemp)
rm -f "$config"
trap 'rm -f "$config"' EXIT
kcadm=/opt/keycloak/bin/kcadm.sh
"$kcadm" config credentials --config "$config" --server http://127.0.0.1:8080 --realm master --user "${KC_BOOTSTRAP_ADMIN_USERNAME:?}" --password "${KC_BOOTSTRAP_ADMIN_PASSWORD:?}" >/dev/null
"$kcadm" update realms/bro-world --config "$config" \
  -s 'registrationAllowed=true' \
  -s 'loginTheme=bro-world' \
  -s 'browserSecurityHeaders.xFrameOptions=""' \
  -s "browserSecurityHeaders.contentSecurityPolicy=frame-src 'self'; frame-ancestors 'self' http://localhost:5173; object-src 'none';"
echo "Local realm updated: registration, theme and trusted Shop frame."
KEYCLOAK
