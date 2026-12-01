#!/usr/bin/env bash
set -euo pipefail
api="${CATALOG_API_URL:-http://localhost:8100}"
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
check() {
 local expected="$1" path="$2" actual
 actual=$(curl -sS --max-time 30 -o "$tmp/body" -w '%{http_code}' "$api$path")
 if [[ "$actual" != "$expected" ]]; then echo "$path expected $expected got $actual" >&2; exit 1; fi
}
check 200 '/api/catalog/public/products?limit=1'
jq -e '(.items|type)=="array" and (.total|type)=="number" and (.facets|type)=="object"' "$tmp/body"
id=$(jq -r '.items[0].id // empty' "$tmp/body")
if [[ -n "$id" ]]; then
 check 200 "/api/catalog/public/products/$id"
 jq -e --arg id "$id" '.id==$id and (.canonical_path|startswith("/products/"))' "$tmp/body"
fi
check 200 '/api/catalog/public/suggestions?q=iph'
jq -e '(.items|type)=="array" and (.items|length)<=8' "$tmp/body"
check 200 '/api/catalog/public/sitemap.xml'
grep -q '<urlset' "$tmp/body"
check 200 '/api/catalog/public/robots.txt'
grep -q 'Sitemap:' "$tmp/body"
check 404 '/api/catalog/public/products/not-a-uuid'
check 401 '/api/catalog/products'
check 401 '/api/catalog/media/stats'
check 401 '/api/catalog/lifecycle/00000000-0000-4000-8000-000000000001'
echo 'Public catalog smoke passed'
