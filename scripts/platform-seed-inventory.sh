#!/usr/bin/env bash
# Development only. Run while checkout traffic and other stock writers are stopped.
set -euo pipefail
cd "$(dirname "$0")/.."
target="${1:-100}"
[[ "$target" =~ ^[1-9][0-9]{0,3}$ ]] || { echo 'Usage: bash scripts/platform-seed-inventory.sh [minimum-on-hand: 1..9999]' >&2; exit 2; }
api=http://localhost:8100
token=$(bash scripts/platform-token.sh)
tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT
# Collect product IDs first, using the public catalogue pagination.
page=1
while :; do
    body=$(curl -fsS --max-time 30 "$api/api/catalog/public/products?page=$page&limit=50")
    count=$(jq -er '.items|length' <<<"$body")
    (( count > 0 )) || break
    jq -er '.items[].id' <<<"$body" >>"$tmp"
    total=$(jq -er '.total' <<<"$body")
    (( page * 50 < total )) || break
    ((page+=1))
done
sort -u "$tmp" -o "$tmp"
auth=(-H "Authorization: Bearer $token" -H "Content-Type: application/json")
failed=0
while IFS= read -r id; do
    [[ "$id" =~ ^[0-9a-fA-F-]{36}$ ]] || { ((failed+=1)); continue; }
    if ! stock=$(curl -fsS --max-time 15 "$api/api/inventory/products/$id" "${auth[@]}"); then
        echo "Stock unavailable: $id" >&2; ((failed+=1)); continue
    fi
    if ! current=$(jq -er '.on_hand|select(type=="number" and .>=0 and floor==.)' <<<"$stock"); then
        echo "Invalid stock: $id" >&2; ((failed+=1)); continue
    fi
    if (( current >= target )); then continue; fi
    delta=$((target-current))
    if curl -fsS --max-time 15 -X POST "$api/api/inventory/products/$id/receive" "${auth[@]}" -d "$(jq -nc --argjson q "$delta" '{quantity:$q}')" >/dev/null; then
        echo "Received $delta units for $id"
    else
        echo "Receive failed or outcome unknown: $id (check stock before retry)" >&2; ((failed+=1))
    fi
done <"$tmp"
echo "Products inspected: $(wc -l <"$tmp"); failures: $failed"
(( failed == 0 ))
