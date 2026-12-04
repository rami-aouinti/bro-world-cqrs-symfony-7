#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml)
if [[ "${1:-}" == --production ]]; then
    dc=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml)
    shift
fi
args=()
if [[ "${1:-}" == --apply ]]; then args=(--apply); shift; fi
[[ $# == 0 ]] || exit 2
exec 9>/tmp/bro-world-enterprise-backfill.lock
flock -n 9 || exit 1
for service in cart marketing procurement loyalty support fraud recommendation; do
    echo "=== $service ==="
    "${dc[@]}" --profile "$service" exec -T "$service-service" php bin/console app:enterprise:backfill --no-interaction "${args[@]}"
done
