#!/usr/bin/env python3
"""Read-only activation checks; never print secrets or start containers."""
import importlib.util
import ipaddress
import json
import re
import socket
import subprocess
import sys
from pathlib import Path

spec = importlib.util.spec_from_file_location("plan", Path(__file__).with_name("saas-compact-plan.py"))
plan = importlib.util.module_from_spec(spec)
spec.loader.exec_module(plan)

def main():
    checks = {}
    path = plan.STATE / "saas-sync-overlay.json"
    if not path.is_file():
        raise ValueError("Generate the validated overlay first")
    release = json.loads((plan.STATE/"registry-releases.json").read_text())["services"]["integration-service"]["image"]
    overlay = json.loads(path.read_text())
    checks["overlay_matches_release"] = overlay == plan.overlay(release, plan.STATE/"compose.compact.yaml")
    model = json.loads(subprocess.check_output(plan.compose("-f",str(path),"config","--format","json"), text=True))
    services = model["services"]
    env = services["integration-service"]["environment"]
    key = env.get("SAAS_CONNECTOR_ENCRYPTION_KEY") or ""
    platform = env.get("INTEGRATION_CREDENTIAL_KEY") or ""
    checks["distinct_valid_keys"] = bool(re.fullmatch(r"[a-fA-F0-9]{64}",key) and re.fullmatch(r"[a-fA-F0-9]{64}",platform) and key.lower()!=platform.lower())
    hosts = [h.strip().lower() for h in (env.get("SAAS_CONNECTOR_ALLOWED_HOSTS") or "").split(",")]
    checks["exact_public_hostnames"] = all(len(h)<=253 and "." in h and all(re.fullmatch(r"[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?",label) for label in h.split(".")) and not re.fullmatch(r"[0-9.]+",h) for h in hosts)
    # Runtime provider policy independently validates and pins DNS on every request.
    public = checks["exact_public_hostnames"]
    if public:
        for host in hosts:
            try:
                ips = socket.getaddrinfo(host,443,socket.AF_INET,socket.SOCK_STREAM)
                public = public and bool(ips) and all(ipaddress.ip_address(row[4][0]).is_global for row in ips)
            except OSError:
                public = False
    checks["host_dns_public_ipv4"] = public
    checks["flags_binary"] = all(env.get(flag) in ("0","1") for flag in plan.FLAGS)
    checks["sync_still_disabled"] = all(env.get(flag)=="0" for flag in ("SAAS_TENANT_SYNC_ENABLED","SAAS_TENANT_SYNC_SCHEDULER_ENABLED","SAAS_TENANT_SYNC_RECOVERY_ENABLED","SAAS_TENANT_SYNC_METRICS_ENABLED"))
    checks["worker_images_pinned"] = all(services["integration-saas-sync-"+name]["image"]==release for name in plan.WORKERS)
    checks["image_local"] = subprocess.run(["docker","image","inspect",release],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL).returncode==0
    checks["resource_safety"] = subprocess.run([sys.executable,str(plan.ROOT/"scripts/deployment-safety.py")],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL).returncode==0
    print(json.dumps({"preflight_passed":all(checks.values()),"checks":checks,"activation_authorized":False,"started":False},indent=2))
    return 0 if all(checks.values()) else 1

if __name__ == "__main__":
    try:
        sys.exit(main())
    except (ValueError, KeyError, OSError, subprocess.CalledProcessError) as error:
        print("SaaS preflight refused:",type(error).__name__,file=sys.stderr)
        sys.exit(1)
