#!/usr/bin/env bash
# Read-only migration inspection. Does not stop services or execute migrations.
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
if [[ $# -lt 1 ]]; then echo "Usage: bash scripts/backend-migration-preflight.sh service=commit-sha [...]" >&2; exit 2; fi
umask 077
state=.production-generated/backend-deploy
mkdir -p "$state"
tmp="$(mktemp -d "$state/preflight.XXXXXXXX")"
trap 'rm -rf -- "$tmp"' EXIT
python3 scripts/backend-registry-plan.py "$@" > "$tmp/plan.json"
python3 scripts/backend-registry-plan.py --overlay "$@" > "$tmp/compose.json"
base=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml -f "$tmp/compose.json" --profile '*')
python3 - "$tmp/plan.json" <<'PY' > "$tmp/families"
import json,sys
for row in json.load(open(sys.argv[1]))["families"]:
    print(row["family"], row["sha"], row["image"], *row["migrations"], sep=" ")
PY
while read -r family sha image migrations; do
  echo "=== $family @ $sha ==="
  docker pull "$image"
  revision="$(docker image inspect --format '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$image")"
  [[ "$revision" == "$sha" ]] || { echo "Image revision mismatch: $family" >&2; exit 1; }
  if [[ -z "$migrations" ]]; then echo "No Doctrine migration runner configured"; continue; fi
  for runner in $migrations; do
    "${base[@]}" run --rm --no-deps --pull never -T --entrypoint php "$runner" bin/console doctrine:migrations:status --no-interaction
    "${base[@]}" run --rm --no-deps --pull never -T --entrypoint php "$runner" bin/console doctrine:migrations:list --no-interaction
  done
done < "$tmp/families"
echo "Preflight complete. No migration executed."
