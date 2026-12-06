#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml)
compact=0
state="${BRO_WORLD_COMPACT_STATE:-/var/lib/bro-world-compact}"
if [[ "${1:-}" == --production ]]; then
    dc=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml)
    if [[ -f "$state/ready" ]]; then
        dc=(python3 scripts/platform-compact.py compose)
        compact=1
    elif [[ -f "$state/migration.json" ]]; then
        # Do not execute jobs during an offline migration.
        python3 -c 'import json,sys; sys.exit(0 if json.load(open(sys.argv[1]))["phase"] == "rolled_back" else 1)' "$state/migration.json" || exit 0
    fi
    shift
fi
[[ $# == 0 ]] || exit 2
exec 9>/tmp/bro-world-enterprise-outbox.lock
flock -n 9 || exit 0
failed=0
execute() {
    local profile="$1" service="$2" command="$3"
    local args=()
    if [[ "$compact" == 0 && -n "$profile" ]]; then
        args=(--profile "$profile")
    fi
    "${dc[@]}" "${args[@]}" exec -T "$service" php bin/console "$command" --no-interaction || failed=1
}
for service in cart marketing procurement loyalty support fraud recommendation; do
    execute "$service" "$service-service" app:enterprise:outbox
done
execute procurement procurement-service app:procurement:publish-receipts
# Skip the legacy availability relay only when the persistent replacement
# is actually running. Fall back to the original relay if it is unavailable.
persistent_running=false
if [[ "$compact" == 1 ]]; then
    if [[ "$(docker inspect --format '{{.State.Running}} {{json .Config.Cmd}}' bro-world-platform-inventory-adjustment-results-outbox-1 2>/dev/null || true)" == 'true ["app:inventory:integration-relay","--no-interaction"]' ]]; then
        persistent_running=true
    fi
fi
if [[ "$persistent_running" == false ]]; then
    execute "" inventory-service app:inventory:publish-availability
fi
execute returns returns-service app:returns:publish-support
exit "$failed"
