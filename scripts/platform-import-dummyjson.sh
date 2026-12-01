#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
docker compose --env-file .env.microservices -f compose.microservices.yaml --profile feed run --rm --no-deps feed-import-service
