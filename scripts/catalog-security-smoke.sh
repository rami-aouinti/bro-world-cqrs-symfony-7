#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
api="${CATALOG_API_URL:-http://localhost:8100}"
token=$(bash scripts/platform-token.sh)
check(){
 local expected="$1" path="$2";shift 2
 local actual
 actual=$(curl -sS --max-time 30 -o /dev/null -w '%{http_code}' "$@" "$api$path")
 [[ "$actual" == "$expected" ]] || { echo "$path expected $expected got $actual" >&2;exit 1; }
}
check 200 /api/catalog/products -H "Authorization: Bearer $token"
check 403 /api/catalog/media/stats -H "Authorization: Bearer $token"
check 403 /api/catalog/lifecycle/00000000-0000-4000-8000-000000000001 -H "Authorization: Bearer $token"
check 403 /api/catalog/taxonomy/categories -H "Authorization: Bearer $token"
check 403 /api/catalog/taxonomy/brands -H "Authorization: Bearer $token"
check 200 /api/catalog/public/categories
check 200 /api/catalog/public/brands
check 401 /api/catalog/products -H 'Authorization: Bearer invalid-token'
check 404 /api/internal/catalog/metrics
echo 'Catalog security regression passed (machine token lacks administrator role)'
