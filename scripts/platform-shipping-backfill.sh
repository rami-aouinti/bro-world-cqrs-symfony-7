#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
options=(--dry-run)
case "${1:---dry-run}" in
  --dry-run) ;;
  --apply) options=() ;;
  *) echo 'Usage: scripts/platform-shipping-backfill.sh [--dry-run|--apply]' >&2; exit 2 ;;
esac
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile commerce)
"${dc[@]}" exec -T order-service php bin/console app:order:export-legacy-shipments --no-interaction --no-ansi |
  "${dc[@]}" exec -T shipping-service php bin/console app:shipping:import-legacy-shipments --no-interaction --no-ansi "${options[@]}"
