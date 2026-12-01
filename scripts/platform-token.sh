#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
set -a
source .env.microservices
set +a
curl --fail --silent --show-error \
  http://localhost:8081/realms/bro-world/protocol/openid-connect/token \
  --data-urlencode grant_type=client_credentials \
  --data-urlencode client_id=platform-cli \
  --data-urlencode "client_secret=$PLATFORM_CLI_SECRET" | jq -er .access_token
