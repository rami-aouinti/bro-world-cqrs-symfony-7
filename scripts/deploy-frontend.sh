#!/usr/bin/env bash
# Deploy a verified pair of frontend images without rebuilding or touching backends.
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
tag="${1:-}"
[[ "$tag" =~ ^[0-9a-f]{40}$ ]] || { echo "Usage: bash scripts/deploy-frontend.sh <40-character commit SHA>" >&2; exit 2; }
for cmd in docker curl flock; do command -v "$cmd" >/dev/null || { echo "Missing command: $cmd" >&2; exit 2; }; done
umask 077
state=.production-generated/frontend-deploy
mkdir -p "$state"
exec 9>"$state/lock"
flock -n 9 || { echo "Another frontend deployment is running" >&2; exit 1; }
export FRONTEND_IMAGE_TAG="$tag"
base=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml)
registry=("${base[@]}" -f compose.frontend-registry.yaml --profile '*')
stamp="$(date -u +%Y%m%dT%H%M%SZ)-$$"
backup="$state/rollback-$stamp.yaml"
log(){ printf '%s %s\n' "$(date -u +%FT%TZ)" "$*" | tee -a "$state/history.log"; }
smoke(){
 local attempt path ok code
 for attempt in {1..15}; do
  ok=1
  for path in / /admin/; do
   code="$(curl -sS --max-time 5 -o /dev/null -w '%{http_code}' "http://127.0.0.1:5173$path" 2>/dev/null)" || code=000
   [[ "$code" == 200 ]] || ok=0
  done
  if [[ "$ok" == 1 ]]; then return 0; fi
  sleep 2
 done
 return 1
}
# Preserve exact currently running images even when the previous release was local.
declare -A old
for app in shop admin; do
 cid="$("${base[@]}" --profile '*' ps -q "$app")"
 [[ -n "$cid" ]] || { log "ABORT missing running $app"; exit 1; }
 [[ "$(docker inspect --format '{{.State.Running}}' "$cid")" == true ]] || { log "ABORT $app not running"; exit 1; }
 old[$app]="$(docker inspect --format '{{.Image}}' "$cid")"
 docker image tag "${old[$app]}" "bro-world/frontend-rollback-$app:$stamp"
done
printf 'services:\n  shop:\n    image: bro-world/frontend-rollback-shop:%s\n  admin:\n    image: bro-world/frontend-rollback-admin:%s\n' "$stamp" "$stamp" > "$backup"
log "START $tag backup=$backup"
# Validate the actual images after pull, before changing running containers.
if ! "${registry[@]}" pull shop admin; then log "ABORT image pull failed; existing containers unchanged"; exit 1; fi
for app in shop admin; do
 image="ghcr.io/rami-aouinti/bro-world-cqrs-symfony-7-$app:$tag"
 revision="$(docker image inspect --format '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$image")"
 [[ "$revision" == "$tag" ]] || { log "ABORT unexpected image revision for $app"; exit 1; }
done
rollback(){
 log "ROLLBACK $tag using $backup"
 if "${base[@]}" -f "$backup" --profile '*' up -d --no-build --no-deps --pull never shop admin && smoke; then
  log "ROLLBACK_OK $tag"
 else
  log "ROLLBACK_FAILED manual intervention required: $backup"
 fi
 exit 1
}
if ! "${registry[@]}" up -d --no-build --no-deps --pull never shop admin; then rollback; fi
if ! smoke; then rollback; fi
printf '%s\n' "$tag" > "$state/current.tmp"
mv "$state/current.tmp" "$state/current"
log "SUCCESS $tag"
"${registry[@]}" ps shop admin
