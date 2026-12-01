#!/usr/bin/env bash
# Read-only backup of the running legacy database, never stops or drops MySQL.
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
mkdir -p "$HOME/bro-world-backups"
destination="$HOME/bro-world-backups/legacy-$(date -u +%Y%m%dT%H%M%SZ).sql.gz"
temporary="$destination.partial"
trap 'rm -f "$temporary"' EXIT
docker compose -f docker-compose.yml exec -T mysql sh -ec \
  'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump --single-transaction --quick --set-gtid-purged=OFF --no-tablespaces -uroot "$MYSQL_DATABASE"' \
  | gzip -c > "$temporary"
gzip -t "$temporary"
test -s "$temporary"
mv "$temporary" "$destination"
echo "Backup: $destination (contains private legacy data; protect it)"
