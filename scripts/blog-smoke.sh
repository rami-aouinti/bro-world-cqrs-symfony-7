#!/usr/bin/env bash
set -euo pipefail
api="${CATALOG_API_URL:-http://localhost:8100}"
curl -fsS "$api/api/blog/public/footer" | jq -e '(.pages|type)=="array" and (.settings|type)=="object" or (.settings==[])'
curl -fsS "$api/api/blog/public/pages/blog" | jq -e '.title=="Blog"'
test "$(curl -sS -o /dev/null -w '%{http_code}' "$api/api/blog/public/pages/terms")" = 404
test "$(curl -sS -o /dev/null -w '%{http_code}' "$api/api/blog/admin/pages")" = 401
echo 'Blog smoke passed (initial fixtures)'
