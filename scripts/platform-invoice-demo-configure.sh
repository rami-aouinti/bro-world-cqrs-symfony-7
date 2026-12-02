#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
touch .env.microservices
if [[ -n "${ORDER_INVOICE_POLICY_JSON:-}" ]] || grep -Eq '^[[:space:]]*(export[[:space:]]+)?ORDER_INVOICE_POLICY_JSON[[:space:]]*=' .env.microservices; then
    echo 'Existing invoice policy preserved (check it is nonempty).'
else
    printf '\n%s\n' "ORDER_INVOICE_POLICY_JSON='{\"seller\":{\"name\":\"Bro World Demo\",\"address\":\"Example Street 1\",\"postal_code\":\"50667\",\"city\":\"Cologne\",\"country\":\"DE\"},\"country\":\"DE\",\"tax_basis_points\":1900}'" >> .env.microservices
    echo 'Fictional development invoice policy configured.'
fi
