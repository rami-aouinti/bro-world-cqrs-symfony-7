#!/usr/bin/env bash
# Deploy the existing Core installation; do not start optional commerce profiles.
set -euo pipefail
cd "$(dirname "$0")/.."
test -f .env.microservices || { echo "Existing .env.microservices required" >&2; exit 1; }
test -f .env.production || { echo "Copy .env.production.example to .env.production and edit" >&2; exit 1; }
export COMPOSE_PARALLEL_LIMIT=1 DOCKER_BUILDKIT=1
dc=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml)
"${dc[@]}" config --quiet
# Render the theme into a separate ignored directory. Never patch tracked source.
"${dc[@]}" config --format json | python3 -c '
import json,sys,shutil,re
from pathlib import Path
from urllib.parse import urlsplit
c=json.load(sys.stdin)["services"]
shop=c["catalog-service"]["environment"]["SHOP_PUBLIC_ORIGIN"]
auth=c["keycloak"]["environment"]["KC_HOSTNAME"]
for value in (shop,auth):
    u=urlsplit(value)
    if not re.fullmatch(r"https://[A-Za-z0-9.-]+",value) or not u.hostname:
        sys.exit("Expected HTTPS public origins without path or trailing slash")
if c["user-service"]["environment"]["OIDC_ISSUER"] != auth+"/realms/bro-world":
    sys.exit("OIDC_ISSUER must match KEYCLOAK_PUBLIC_URL")
target=Path(".production-generated/theme")
target.mkdir(parents=True,exist_ok=True)
shutil.copytree("infrastructure/platform/keycloak/themes/bro-world",target,dirs_exist_ok=True)
p=target/"login/resources/js/bro-world.js"
p.write_text(p.read_text().replace("http://localhost:5173",shop))
'
"${dc[@]}" build admin
"${dc[@]}" build shop
"${dc[@]}" up -d --no-deps keycloak
auth=$("${dc[@]}" config --format json | python3 -c 'import json,sys; print(json.load(sys.stdin)["services"]["keycloak"]["environment"]["KC_HOSTNAME"])')
curl -fsS --retry 30 --retry-all-errors --retry-delay 3 --max-time 10 "$auth/realms/bro-world/.well-known/openid-configuration" | python3 -c 'import json,sys; assert json.load(sys.stdin)["issuer"] == sys.argv[1]+"/realms/bro-world"' "$auth"
bash scripts/platform-production-auth.sh
"${dc[@]}" up -d --wait --no-deps user-service catalog-service inventory-service
"${dc[@]}" up -d --no-deps catalog-worker catalog-outbox inventory-worker inventory-outbox kong admin shop
"${dc[@]}" ps
