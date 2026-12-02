#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
test -f .env.microservices
for key in NOTIFICATION_DB_ROOT_PASSWORD NOTIFICATION_DB_PASSWORD NOTIFICATION_APP_SECRET NOTIFICATION_MERCURE_PUBLISHER_KEY NOTIFICATION_MERCURE_SUBSCRIBER_KEY; do
 grep -q "^${key}=." .env.microservices || printf '%s=%s\n' "$key" "$(openssl rand -hex 32)" >> .env.microservices
done
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile notification)
"${dc[@]}" build notification-service
"${dc[@]}" up -d --wait mysql-notification mailpit mercure
"${dc[@]}" run --rm --no-deps notification-migrate
"${dc[@]}" up -d --wait --no-deps notification-service
"${dc[@]}" up -d --no-deps --force-recreate notification-worker kong
echo 'SMTP inbox: http://localhost:8025'
echo 'Mercure: http://localhost:3001/.well-known/mercure'
