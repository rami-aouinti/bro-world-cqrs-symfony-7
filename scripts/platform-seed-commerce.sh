#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile fixtures)
runner=(run --rm -T --no-deps -e FIXTURE_PUBLIC_DEMO=0 -e FIXTURE_EXPECTED_ISSUER= commerce-fixtures)
if [[ "${1:-}" == --public-demo ]]; then
    shift
    test -f .env.production || { echo "Missing .env.production" >&2; exit 2; }
    dc=(docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml --profile fixtures --profile commerce --profile returns)
    issuer=$("${dc[@]}" config --format json | python3 -c 'import json,sys; c=json.load(sys.stdin)["services"]; issuer=c["catalog-service"]["environment"]["OIDC_ISSUER"]; assert issuer==c["keycloak"]["environment"]["KC_HOSTNAME"]+"/realms/bro-world"; assert issuer.startswith("https://"); print(issuer)')
    [[ "${FIXTURE_CONFIRM_PUBLIC_DEMO:-}" == "YES" ]] || { echo "Demo data only: set FIXTURE_CONFIRM_PUBLIC_DEMO=YES explicitly; never use on real customer data." >&2; exit 2; }
    runner=(run --rm -T --no-deps -e FIXTURE_PUBLIC_DEMO=1 -e "FIXTURE_EXPECTED_ISSUER=$issuer" commerce-fixtures)
fi

# Only the fixture runner receives the override. Keep passwords out of argv and traces.
case "${1:-}" in
    --running-admin)
        set +x
        mapfile -d '' -t bootstrap < <("${dc[@]}" exec -T keycloak /bin/bash -c \
            'printf "%s\0%s\0" "${KC_BOOTSTRAP_ADMIN_USERNAME:?}" "${KC_BOOTSTRAP_ADMIN_PASSWORD:?}"')
        (( ${#bootstrap[@]} == 2 )) || { echo "Could not read the running Keycloak bootstrap settings. Use --ask-admin." >&2; exit 1; }
        export FIXTURE_ADMIN_USERNAME="${bootstrap[0]}" FIXTURE_ADMIN_PASSWORD="${bootstrap[1]}"
        unset bootstrap
        shift ;;
    --ask-admin)
        set +x
        IFS= read -r -p 'Keycloak master admin username [admin]: ' FIXTURE_ADMIN_USERNAME </dev/tty
        IFS= read -rs -p 'Keycloak master admin password: ' FIXTURE_ADMIN_PASSWORD </dev/tty
        printf '\n' >/dev/tty
        [[ -n "$FIXTURE_ADMIN_PASSWORD" ]] || { echo 'A password is required.' >&2; exit 2; }
        export FIXTURE_ADMIN_USERNAME="${FIXTURE_ADMIN_USERNAME:-admin}" FIXTURE_ADMIN_PASSWORD
        shift ;;
esac
for arg in "$@"; do
    case "$arg" in --help|-h|--plan|--check-auth|--login|--login=*) exec "${dc[@]}" "${runner[@]}" "$@" </dev/null ;; esac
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
