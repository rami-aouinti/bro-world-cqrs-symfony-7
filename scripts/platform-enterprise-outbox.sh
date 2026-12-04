#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml)
if [[ "${1:-}" == --production ]]; then
    dc=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml)
    shift
fi
[[ $# == 0 ]] || exit 2
exec 9>/tmp/bro-world-enterprise-outbox.lock
flock -n 9 || exit 0
failed=0
for service in cart marketing procurement loyalty support fraud recommendation; do
    "${dc[@]}" --profile "$service" exec -T "$service-service" php bin/console app:enterprise:outbox --no-interaction || failed=1
done
"${dc[@]}" --profile procurement exec -T procurement-service php bin/console app:procurement:publish-receipts --no-interaction || failed=1
"${dc[@]}" exec -T inventory-service php bin/console app:inventory:publish-availability --no-interaction || failed=1
"${dc[@]}" --profile returns exec -T returns-service php bin/console app:returns:publish-support --no-interaction || failed=1
exit "$failed"
