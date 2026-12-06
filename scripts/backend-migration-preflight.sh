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
source scripts/deployment-compose.sh
deployment_compose_init
base=("${base[@]}" -f "$tmp/compose.json")
python3 - "$tmp/plan.json" <<'PY' > "$tmp/families"
import json,sys
for row in json.load(open(sys.argv[1]))["families"]:
    print(row["family"], row["sha"], row["image"], *row["migrations"], sep=" ")
PY
expected="$(wc -l < "$tmp/families")"
checked=0
blocked=0
while read -r -u 3 family sha image migrations; do
  checked=$((checked+1))
  echo "=== $family @ $sha ==="
  docker pull "$image" </dev/null
  revision="$(docker image inspect --format '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$image")"
  [[ "$revision" == "$sha" ]] || { echo "Image revision mismatch: $family" >&2; exit 1; }
  if [[ -z "$migrations" ]]; then echo "No Doctrine migration runner configured"; blocked=$((blocked+1)); continue; fi
  for runner in $migrations; do
    status="$("${base[@]}" run --rm --no-deps --pull never -T --entrypoint php "$runner" bin/console doctrine:migrations:status --no-interaction --no-ansi </dev/null)"
    printf '%s\n' "$status"
    if ! grep -Eq '\|[[:space:]]*New[[:space:]]*\|[[:space:]]*0[[:space:]]*\|' <<< "$status" || ! grep -Eq '\|[[:space:]]*Executed Unavailable[[:space:]]*\|[[:space:]]*0[[:space:]]*\|' <<< "$status"; then
      echo "BLOCKED: $family / $runner requires migration review" >&2
      blocked=$((blocked+1))
    fi
    "${base[@]}" run --rm --no-deps --pull never -T --entrypoint php "$runner" bin/console doctrine:migrations:list --no-interaction </dev/null
  done
done 3< "$tmp/families"
[[ "$checked" -eq "$expected" ]] || { echo "Incomplete preflight: $checked/$expected" >&2; exit 1; }
echo "Preflight inspected $checked/$expected families; blocked checks: $blocked. No migration executed."
[[ "$blocked" -eq 0 ]]
