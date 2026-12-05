#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
dc=(docker compose --env-file .env.microservices)
if [[ -f .env.production ]]; then dc+=(--env-file .env.production); fi
dc+=(-f compose.microservices.yaml)
if [[ -f .env.production ]]; then dc+=(-f compose.production.yaml); fi
dc+=(--profile '*')
"${dc[@]}" config --format json | python3 -c '
import json,sys,re
s=json.load(sys.stdin)["services"]
for name,key in [("marketing-service","MARKETING_NEWSLETTER_CLIENT_SECRET"),("notification-service","NOTIFICATION_NEWSLETTER_CLIENT_SECRET")]:
 v=s[name]["environment"].get(key,"")
 if not re.fullmatch(r"[a-fA-F0-9]{64}",v):sys.exit("Expected 64 hex characters in "+key)
 print(v)
' | "${dc[@]}" exec -T keycloak bash -ec '
read -r marketing
read -r notification
k=/opt/keycloak/bin/kcadm.sh
cfg=$(mktemp); rm -f "$cfg"; trap "rm -f \"$cfg\"" EXIT
"$k" config credentials --config "$cfg" --server http://127.0.0.1:8080 --realm master --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD" >/dev/null
provision(){
 local client=$1 role=$2 secret=$3 id
 if ! "$k" get "roles/$role" -r bro-world --config "$cfg" >/dev/null 2>&1; then
  "$k" create roles -r bro-world --config "$cfg" -s "name=$role" >/dev/null
 fi
 id=$("$k" get clients -r bro-world --config "$cfg" -q "clientId=$client" --fields id --format csv --noquotes)
 if [[ -z "$id" ]]; then
  id=$("$k" create clients -r bro-world --config "$cfg" -s "clientId=$client" -s enabled=true -s protocol=openid-connect -s publicClient=false -s standardFlowEnabled=false -s directAccessGrantsEnabled=false -s serviceAccountsEnabled=true -s fullScopeAllowed=true -i)
 fi
 printf "{\"secret\":\"%s\"}\n" "$secret" | "$k" update "clients/$id" -r bro-world --config "$cfg" -f - >/dev/null
 if ! "$k" get "clients/$id/protocol-mappers/models" -r bro-world --config "$cfg" | grep -q bro-world-api-audience; then
  printf "%s\n" "{\"name\":\"bro-world-api-audience\",\"protocol\":\"openid-connect\",\"protocolMapper\":\"oidc-audience-mapper\",\"config\":{\"included.custom.audience\":\"bro-world-api\",\"access.token.claim\":\"true\",\"introspection.token.claim\":\"true\"}}" | "$k" create "clients/$id/protocol-mappers/models" -r bro-world --config "$cfg" -f - >/dev/null
 fi
 "$k" add-roles -r bro-world --config "$cfg" --uusername "service-account-$client" --rolename "$role"
 echo "Configured $client: $role"
}
provision newsletter-marketing newsletter.notify "$marketing"
provision newsletter-consent newsletter.consent.check "$notification"
'
