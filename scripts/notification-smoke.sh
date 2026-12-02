#!/usr/bin/env bash
set -euo pipefail
base="${NOTIFICATION_API_URL:-http://localhost:8100}"
: "${NOTIFICATION_TOKEN:?Set a Keycloak token with platform.admin role}"
auth="Authorization: Bearer $NOTIFICATION_TOKEN"
id="$(cat /proc/sys/kernel/random/uuid)"
payload='{"channel":"email","recipient":"notification-smoke@example.test","subject":"Notification smoke","body":"Local SMTP integration test"}'
test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/api/notifications")" = 401
curl -fsS -X PUT -H "$auth" -H 'Content-Type: application/json' -d "$payload" "$base/api/notifications/$id" | jq -e --arg id "$id" '.id==$id'
curl -fsS -X PUT -H "$auth" -H 'Content-Type: application/json' -d "$payload" "$base/api/notifications/$id" | jq -e --arg id "$id" '.id==$id'
test "$(curl -sS -o /dev/null -w '%{http_code}' -X PUT -H "$auth" -H 'Content-Type: application/json' -d '{"channel":"email","recipient":"notification-smoke@example.test","subject":"Changed","body":"Changed"}' "$base/api/notifications/$id")" = 409
for i in $(seq 1 30); do
 status="$(curl -fsS -H "$auth" "$base/api/notifications/$id" | jq -r .status)"
 if [ "$status" = sent ]; then break; fi
 if [ "$status" = failed ]; then exit 1; fi
 sleep 1
done
test "$status" = sent
echo "SMTP delivery accepted: $id"
push="$(cat /proc/sys/kernel/random/uuid)"
curl -fsS -X PUT -H "$auth" -H 'Content-Type: application/json' -d '{"channel":"push","recipient":"smoke-user","subject":"Test","body":"Mercure smoke"}' "$base/api/notifications/$push" | jq -e --arg id "$push" '.id==$id'
for i in $(seq 1 30); do
 status="$(curl -fsS -H "$auth" "$base/api/notifications/$push" | jq -r .status)"
 if [ "$status" = sent ]; then break; fi
 if [ "$status" = failed ]; then exit 1; fi
 sleep 1
done
test "$status" = sent
echo "Mercure delivery accepted: $push"
