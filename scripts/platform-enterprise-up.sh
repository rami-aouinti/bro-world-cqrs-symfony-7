#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
test -f .env.microservices || { echo 'Run platform-up.sh first'; exit 1; }
service="${1:-}"
case "$service" in billing|reporting|returns|marketing|cart|support|loyalty|recommendation|fraud|procurement) ;; *) echo 'Specify an enterprise service'; exit 2;; esac
prefix="${service^^}"
for suffix in APP_SECRET DB_ROOT_PASSWORD DB_PASSWORD; do
 key="${prefix}_${suffix}"
 grep -q "^${key}=." .env.microservices || printf '%s=%s\n' "$key" "$(openssl rand -hex 32)" >> .env.microservices
done
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile "$service")
"${dc[@]}" build "$service-service"
"${dc[@]}" up -d --wait mysql-"$service"
"${dc[@]}" run --rm --no-deps "$service-migrate"
"${dc[@]}" up -d --wait --no-deps "$service-service"
"${dc[@]}" up -d --no-deps --force-recreate kong
"${dc[@]}" exec -T "$service-service" php -r 'echo file_get_contents("http://127.0.0.1:8080/health/live"), PHP_EOL, file_get_contents("http://127.0.0.1:8080/health/ready"), PHP_EOL;'
