#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 2 ]]; then
    echo "Usage: $0 FROM_UTC_DATE TO_UTC_DATE_EXCLUSIVE" >&2
    exit 2
fi

cd "$(dirname "$0")/.."
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile commerce --profile reporting)
if ! payment=$("${dc[@]}" exec -T payment-service php -d display_errors=stderr bin/console --no-interaction app:payment:reporting "$1" "$2"); then
    echo 'Could not export Payment totals.' >&2
    exit 2
fi
if ! reporting=$("${dc[@]}" exec -T reporting-service php -d display_errors=stderr bin/console --no-interaction app:reporting:payment-summary "$1" "$2"); then
    echo 'Could not export Reporting totals.' >&2
    exit 2
fi
diff -u --label Payment --label Reporting <(printf '%s\n' "$payment") <(printf '%s\n' "$reporting")
printf 'Daily totals match for [%s, %s) UTC.\n' "$1" "$2"
