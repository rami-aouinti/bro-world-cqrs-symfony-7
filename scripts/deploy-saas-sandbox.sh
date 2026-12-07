#!/usr/bin/env bash
# Standalone sandbox only; no production Compose services or volumes.
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
tag="${1:-}"
[[ "$tag" =~ ^[0-9a-f]{40}$ ]] || { echo "Usage: bash scripts/deploy-saas-sandbox.sh <validated commit SHA>" >&2; exit 2; }
umask 077
state=/var/lib/bro-world-saas-sandbox
mkdir -p "$state"
exec 9>"$state/deploy.lock"
flock -n 9 || { echo "Sandbox deployment already running"; exit 1; }
python3 scripts/deployment-safety.py
envfile="$state/sandbox.env"
if [[ ! -f "$envfile" ]]; then
  python3 - "$envfile" <<'PY'
import os,secrets,sys
with os.fdopen(os.open(sys.argv[1],os.O_WRONLY|os.O_CREAT|os.O_EXCL,0o600),"w") as f:
    f.write("SAAS_SANDBOX_SECRET="+secrets.token_hex(32)+"\n")
    f.write("SAAS_SANDBOX_READER_IMAGE=bro-world/unused-reader:local\n")
PY
fi
base=(docker compose --project-name bro-world-saas-sandbox --env-file "$envfile" -f compose.saas-sandbox.yaml --profile dashboard)
if [[ -f "$state/admin-network.json" ]]; then
  base+=(-f "$state/admin-network.json")
fi
candidate="$state/candidate.json"
current="$state/release.json"
python3 - "$tag" "$candidate" <<'PY'
import json,subprocess,sys
tag,path=sys.argv[1:]
services={}
for service,suffix in (("shopware-sandbox","saas-sandbox"),("dashboard","saas-dashboard")):
    repo="ghcr.io/rami-aouinti/bro-world-cqrs-symfony-7-"+suffix
    ref=repo+":"+tag
    subprocess.run(["docker","pull",ref],check=True)
    obj=json.loads(subprocess.check_output(["docker","image","inspect",ref]))[0]
    if obj["Config"].get("Labels",{}).get("org.opencontainers.image.revision")!=tag:
        raise SystemExit("Unexpected revision: "+service)
    digests=[x for x in obj.get("RepoDigests",[]) if x.startswith(repo+"@sha256:")]
    if len(digests)!=1:
        raise SystemExit("Missing or ambiguous digest: "+service)
    services[service]={"image":ref+"@"+digests[0].split("@",1)[1]}
with open(path,"w") as f: json.dump({"services":services},f,indent=2)
PY
smoke(){
  curl --fail --silent --show-error --retry 5 --retry-connrefused --max-time 10 http://127.0.0.1:8098/ >/dev/null &&
  curl --fail --silent --show-error --max-time 10 -H 'Origin: http://127.0.0.1:8098' -H 'X-Sandbox-Operator: 1' -H 'Content-Type: application/json' -d '{"tenant":"tenant-a"}' http://127.0.0.1:8098/api/catalog | python3 -c 'import json,sys; assert len(json.load(sys.stdin)["items"])==250'
}
rollback(){
  echo "Deployment failed; restoring previous release"
  if [[ -f "$current" ]]; then
    "${base[@]}" -f "$current" up -d --no-build --pull never --wait --wait-timeout 120 shopware-sandbox dashboard && smoke || echo "Rollback failed; inspect sandbox logs" >&2
  else
    "${base[@]}" -f "$candidate" stop dashboard shopware-sandbox || true
  fi
  exit 1
}
# Do not replace a manually installed stack without a known rollback release.
if [[ ! -f "$current" ]] && [[ -n "$("${base[@]}" ps -aq shopware-sandbox dashboard)" ]]; then
  echo "Existing unmanaged sandbox containers; aborting" >&2
  exit 1
fi
"${base[@]}" -f "$candidate" up -d --no-build --pull never --wait --wait-timeout 120 shopware-sandbox dashboard || rollback
smoke || rollback
mv "$candidate" "$current" || rollback
if [[ -f "$state/admin-network.json" ]]; then
  "${base[@]}" -f "$current" stop dashboard
fi
echo "SUCCESS $tag"
"${base[@]}" -f "$current" ps shopware-sandbox dashboard
