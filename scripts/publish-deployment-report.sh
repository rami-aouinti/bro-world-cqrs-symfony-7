#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
state="${BRO_WORLD_COMPACT_STATE:-/var/lib/bro-world-compact}"
dest="${DEPLOYMENT_REPORT_DIR:-/var/lib/bro-world-deployment}"
[[ -f "$state/ready" ]] || { echo "Compact production not ready" >&2; exit 2; }
install -d -m 0755 "$dest"
exec 9>"$state/deployment-report-publish.lock"
flock -n 9 || exit 2
tmp="$(mktemp "$dest/.report.XXXXXX")"
trap 'rm -f "$tmp"' EXIT
rc=0
python3 scripts/production-deployment-report.py --output "$tmp" >/dev/null || rc=$?
if (( rc > 1 )); then exit "$rc"; fi
python3 - "$tmp" <<'PY'
import json,sys
with open(sys.argv[1]) as f:
    data=json.load(f)
if data.get("schema")!=1 or data.get("status") not in ("ok","attention"):
    raise SystemExit("Invalid report")
PY
chmod 0644 "$tmp"
mv -f "$tmp" "$dest/deployment-report.json"
echo "Deployment snapshot published"
exit "$rc"
