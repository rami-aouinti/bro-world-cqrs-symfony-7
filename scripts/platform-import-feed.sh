#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
[[ "${FIXTURE_CONFIRM_PUBLIC_DEMO:-}" == YES ]] || { echo 'Set FIXTURE_CONFIRM_PUBLIC_DEMO=YES only on a demo catalog; imports publish products.' >&2; exit 2; }
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml)
if [[ -f .env.production ]]; then dc=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml); fi
exec "${dc[@]}" --profile feed run --rm -T --no-deps feed-import-service "$@"
