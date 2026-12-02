#!/usr/bin/env bash
set -euo pipefail
service="${1:-}"
case "$service" in billing|reporting|returns|marketing|cart|support|loyalty|recommendation|fraud|procurement) ;; *) exit 2;; esac
: "${ENTERPRISE_ADMIN_TOKEN:?Provide a platform.admin bearer token}"
base="${ENTERPRISE_API_URL:-http://localhost:8100}/api/$service/admin/probes"
id="$(cat /proc/sys/kernel/random/uuid)"
auth="Authorization: Bearer $ENTERPRISE_ADMIN_TOKEN"
test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/$id")" = 401
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "$auth" "$base/$id")" = 404
first="$(curl -fsS -X PUT -H "$auth" "$base/$id" | jq -cS .)"
second="$(curl -fsS -X PUT -H "$auth" "$base/$id" | jq -cS .)"
test "$first" = "$second"
test "$first" = "$(curl -fsS -H "$auth" "$base/$id" | jq -cS .)"
echo "CQRS probe OK: $service / $id"
