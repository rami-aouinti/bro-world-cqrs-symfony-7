#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile fixtures)
runner=(run --rm -T --no-deps commerce-fixtures)
for arg in "$@"; do
    case "$arg" in --help|-h|--plan|--login|--login=*) exec "${dc[@]}" "${runner[@]}" "$@" </dev/null ;; esac
done

# One snapshot from the same published projection Checkout uses. The feed import
# mapping excludes manually created products. Bundles have separate stock rules.
"${dc[@]}" exec -T mysql-catalog sh -c 'export MYSQL_PWD="$MYSQL_PASSWORD"; exec mysql --batch --skip-column-names -u "$MYSQL_USER" "$MYSQL_DATABASE"' <<'SQL' | "${dc[@]}" "${runner[@]}" "$@"
SELECT p.id, p.cents, p.currency
FROM catalog_products p JOIN catalog_feed_products f ON f.product_id = p.id
WHERE f.source = 'dummyjson' AND p.status = 'published' AND p.cents > 0
  AND p.currency IN ('USD', 'EUR', 'GBP')
  AND NOT EXISTS (SELECT 1 FROM catalog_bundle_components b WHERE b.bundle_id = p.id)
ORDER BY p.id;
SQL
