#!/usr/bin/env bash
# Source from deployment scripts after changing to the repository root.
# Fail closed if compact infrastructure exists but its wrapper cannot run.
deployment_compose_init() {
 local compact state
 state="${BRO_WORLD_COMPACT_STATE:-/var/lib/bro-world-compact}"
 compact="$(docker ps -a --filter label=com.docker.compose.project=bro-world-platform --filter label=com.docker.compose.service=mysql-shared --format '{{.ID}}')" || return 1
 if [[ -n "$compact" || -f "$state/ready" ]]; then
  [[ -f "$state/ready" && -f "$state/compose.compact.yaml" && -f "$state/compact.env" && -f "$state/compact-tuning.json" ]] || {
   echo "Compact infrastructure detected but configuration is not ready; refusing deployment." >&2
   return 1
  }
  base=(python3 scripts/platform-compact.py compose)
  echo "Deployment Compose: compact (mysql-shared)" >&2
 else
  base=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml --profile '*')
  echo "Deployment Compose: standard" >&2
 fi
}
