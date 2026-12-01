#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
test -f .env.microservices
grep -q '^GRAFANA_ADMIN_PASSWORD=.' .env.microservices || printf 'GRAFANA_ADMIN_PASSWORD=%s\n' "$(openssl rand -hex 24)" >> .env.microservices
docker compose --env-file .env.microservices -f compose.microservices.yaml --profile monitoring up -d --no-deps prometheus grafana
echo 'Prometheus http://localhost:9090 | Grafana http://localhost:3000 (admin; password in .env.microservices)'
