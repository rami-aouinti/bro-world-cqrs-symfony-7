#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
: "${CATALOG_ADMIN_TOKEN:?Supply a short-lived administrator access token}"
api="${CATALOG_API_URL:-http://localhost:8100}"
auth=(-H "Authorization: Bearer $CATALOG_ADMIN_TOKEN" -H 'Content-Type: application/json')
id=$(curl -fsS --max-time 30 -X POST "$api/api/catalog/products" "${auth[@]}" -d '{"name":"Lifecycle QA fixture","cents":1500,"currency":"EUR"}'|jq -er .id)
cleanup(){ curl -sS --max-time 15 -X POST "$api/api/catalog/products/$id/archive" "${auth[@]}" >/dev/null || true; }
trap cleanup EXIT
curl -fsS --max-time 30 -X PATCH "$api/api/catalog/products/$id/details" "${auth[@]}" -d '{"sku":"QA-LIFECYCLE","description":"Lifecycle integration fixture"}'
transition(){
 local action="$1" version
 version=$(curl -fsS --max-time 30 "$api/api/catalog/lifecycle/$id" "${auth[@]}" | jq -er .state.playhead)
 curl -fsS --max-time 30 -X POST "$api/api/catalog/lifecycle/$id" "${auth[@]}" -d "$(jq -nc --arg action "$action" --argjson version "$version" '{action:$action,reason:"QA fixture",version:$version}')" | jq -e .status
}
wait_status(){
 local expected="$1"
 for attempt in $(seq 1 30);do
  local code
  code=$(curl -sS --max-time 10 -o /dev/null -w '%{http_code}' "$api/api/catalog/public/products/$id")
  [[ "$code" == "$expected" ]] && return 0
  sleep 2
 done
 echo "Public projection did not reach HTTP $expected" >&2;return 1
}
transition submit
transition approve
transition publish
wait_status 200
transition suspend
wait_status 404
transition resume
wait_status 200
echo "Lifecycle smoke passed; fixture $id will be archived"
