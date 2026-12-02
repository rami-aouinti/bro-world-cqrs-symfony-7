#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
bash scripts/platform-enterprise-up.sh reporting
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile reporting)
"${dc[@]}" up -d --wait rabbitmq billing-pdf-renderer
"${dc[@]}" stop reporting-payment-consumer
"${dc[@]}" exec -T reporting-service php bin/console messenger:setup-transports --no-interaction
"${dc[@]}" up -d --no-deps --force-recreate reporting-payment-consumer
