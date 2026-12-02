#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
test -f .env.microservices
for key in CONFIGURATION_DB_ROOT_PASSWORD CONFIGURATION_DB_PASSWORD CONFIGURATION_APP_SECRET BLOG_DB_ROOT_PASSWORD BLOG_DB_PASSWORD BLOG_APP_SECRET; do
 grep -q "^${key}=." .env.microservices || printf '%s=%s\n' "$key" "$(openssl rand -hex 32)" >> .env.microservices
done
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile configuration --profile blog)
"${dc[@]}" build configuration-service
"${dc[@]}" up -d --wait mysql-configuration
# Prevent the old writer from changing the live row during the event-stream import.
"${dc[@]}" stop configuration-service
"${dc[@]}" run --rm --no-deps configuration-migrate
"${dc[@]}" up -d --wait --no-deps configuration-service
"${dc[@]}" build blog-service
"${dc[@]}" up -d --wait mysql-blog
"${dc[@]}" run --rm --no-deps blog-migrate
"${dc[@]}" up -d --wait --no-deps blog-service
"${dc[@]}" build shop
"${dc[@]}" build admin
"${dc[@]}" up -d --no-deps --force-recreate kong shop admin
echo 'Configuration: http://localhost:5173/admin/configuration'
