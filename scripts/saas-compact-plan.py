#!/usr/bin/env python3
"""Generate and validate an opt-in SaaS overlay; never start containers."""
import argparse
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import tempfile

ROOT = Path(__file__).resolve().parents[1]
STATE = Path(os.environ.get("BRO_WORLD_COMPACT_STATE", "/var/lib/bro-world-compact"))
PREFIX = "ghcr.io/rami-aouinti/bro-world-cqrs-symfony-7-integration-service:"
FLAGS = ("SAAS_CUSTOMER_READ_ENABLED", "SAAS_REGISTRATION_ENABLED",
         "SAAS_INVITATION_ISSUE_ENABLED", "SAAS_INVITATION_WRITE_ENABLED",
         "SAAS_MEMBER_WRITE_ENABLED", "SAAS_CONNECTOR_DRAFT_ENABLED",
         "SAAS_CONNECTOR_TEST_ENABLED", "SAAS_CONNECTOR_LIFECYCLE_ENABLED",
         "SAAS_TENANT_SYNC_ENABLED", "SAAS_TENANT_SYNC_SCHEDULER_ENABLED",
         "SAAS_TENANT_SYNC_RECOVERY_ENABLED", "SAAS_TENANT_SYNC_METRICS_ENABLED")
VALUES = ("SAAS_DIRECTORY_ISSUER", "SAAS_DIRECTORY_CLIENT_ID",
          "SAAS_DIRECTORY_CLIENT_SECRET", "SAAS_CONNECTOR_ENCRYPTION_KEY",
          "SAAS_CONNECTOR_ALLOWED_HOSTS")
WORKERS = {
    "worker": ("exec php bin/console messenger:consume saas_tenant_sync --bus=messenger.bus.event.async --time-limit=3600 --memory-limit=128M --sleep=2 --no-interaction", None, "256m", 0.5, "90s"),
    "outbox": ("while true; do php bin/console integration:saas:sync:publish --no-interaction; sleep 15; done", None, "192m", 0.25, "30s"),
    "scheduler": ("while true; do php bin/console integration:saas:sync:schedules:tick --no-interaction; sleep 60; done", "SAAS_TENANT_SYNC_SCHEDULER_ENABLED", "192m", 0.25, "30s"),
    "recovery": ("while true; do php bin/console integration:saas:sync:recovery:tick --no-interaction; sleep 60; done", "SAAS_TENANT_SYNC_RECOVERY_ENABLED", "192m", 0.25, "30s"),
}

def overlay(image, compact_file):
    if not re.fullmatch(re.escape(PREFIX)+r"[a-f0-9]{40}@sha256:[a-f0-9]{64}", image):
        raise ValueError("Integration release must be pinned to commit and digest")
    env = {key: "\${"+key+":-0}" for key in FLAGS}
    env.update({key: "\${"+key+":-}" for key in VALUES})
    # Interpolation occurs in Compose, not in this script. No secret values saved.
    env = {k:v.replace("\\$", "$") for k,v in env.items()}
    services = {"integration-service": {"environment": env}}
    for name, (command, extra, memory, cpu, grace) in WORKERS.items():
        guard = '[ "$$SAAS_TENANT_SYNC_ENABLED" = 1 ]'
        if extra:
            guard += ' && [ "$$'+extra+'" = 1 ]'
        services["integration-saas-sync-"+name] = {
            "extends": {"file": str(compact_file), "service": "integration-results-consumer"},
            "image": image, "profiles": ["saas-sync"], "environment": env,
            "entrypoint": ["/bin/sh", "-ec"],
            "command": [guard+" || exit 0; "+command],
            "restart": "no", "mem_limit": memory, "cpus": cpu,
            "stop_grace_period": grace,
        }
    return {"services": services}

def compose(*args):
    return [sys.executable, str(ROOT/"scripts/platform-compact.py"), "compose", *args]

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--write", action="store_true", help="Save validated overlay, without starting services")
    args = parser.parse_args()
    if not (STATE/"ready").is_file():
        raise ValueError("Compact production is not ready")
    releases = json.loads((STATE/"registry-releases.json").read_text())
    image = releases["services"]["integration-service"]["image"]
    candidate = overlay(image, STATE/"compose.compact.yaml")
    os.umask(0o077)
    with tempfile.TemporaryDirectory(dir=STATE) as folder:
        path = Path(folder)/"saas.json"
        path.write_text(json.dumps(candidate, indent=2)+"\n")
        # Never print the resolved Compose model: it contains credentials.
        model = json.loads(subprocess.check_output(compose("-f",str(path),"config","--format","json"), text=True))
        services = model["services"]
        api = services["integration-service"]
        for name in WORKERS:
            worker = services["integration-saas-sync-"+name]
            if worker.get("image") != image or worker.get("build"):
                raise ValueError("Unexpected worker image or build definition")
            for key in ("DATABASE_HOST","DATABASE_NAME","DATABASE_USER","DATABASE_PASSWORD","MESSENGER_TRANSPORT_DSN"):
                if not api["environment"].get(key) or worker["environment"].get(key) != api["environment"][key]:
                    raise ValueError("Worker configuration mismatch: "+name+"/"+key)
            if worker["environment"]["DATABASE_HOST"] != "mysql-shared":
                raise ValueError("Worker must use shared database")
            if set(worker.get("depends_on",{})) - {"integration-service","rabbitmq","mysql-shared","keycloak"}:
                raise ValueError("Unexpected worker dependency")
        if args.write:
            target = STATE/"saas-sync-overlay.json"
            os.replace(path,target)
            print("Validated overlay saved:",target)
        else:
            print("Validated plan only. Use --write to save overlay.")
        print(json.dumps({"image":image,"workers":list(WORKERS),"started":False},indent=2))

if __name__ == "__main__":
    try:
        main()
    except (ValueError, KeyError, OSError, subprocess.CalledProcessError) as error:
        print("SaaS plan refused:",type(error).__name__,file=sys.stderr)
        sys.exit(1)
