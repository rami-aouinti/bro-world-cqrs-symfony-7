#!/usr/bin/env python3
"""Plan or sequentially deploy explicitly approved backend image revisions."""
import argparse
import importlib.util
import json
import os
from pathlib import Path
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[1]
STATE = Path(os.environ.get("BRO_WORLD_COMPACT_STATE", "/var/lib/bro-world-compact"))
ORDER = ("configuration", "user", "catalog", "inventory", "procurement", "cart",
         "order", "payment", "shipping", "billing", "returns", "notification",
         "reporting", "loyalty", "recommendation", "marketing", "fraud",
         "support", "integration", "blog", "homepage")
BASELINE = "9d20cc0ec06d026ddecb1431dac327786d45df00"

def git(*args):
    return subprocess.check_output(["git", *args], cwd=ROOT, text=True).strip()

def build_definition(source, family):
    # Compare build inputs separately from runtime configuration.
    import re
    anchor = re.search(r"(?m)^x-build:.*\n(?:  [^\n]*\n)*", source)
    block = re.search(r"(?m)^  "+re.escape(family)+r":\s*\n(?:    [^\n]*\n)*", source)
    if not block:
        raise RuntimeError("Missing Compose service: "+family)
    build = re.search(r"(?m)^    build:([^\n]*)\n(?:      [^\n]*\n)*", block.group())
    if not build:
        raise RuntimeError("Missing build definition: "+family)
    return (anchor.group() if anchor and "<<: *build" in build.group() else "", build.group())

def changed(family, revision):
    paths = git("diff", "--name-only", revision, "HEAD", "--",
                "services/"+family, "packages", "infrastructure/platform",
                ".dockerignore").splitlines()
    old = git("show", revision+":compose.microservices.yaml")+"\n"
    new = (ROOT/"compose.microservices.yaml").read_text()
    if build_definition(old,family) != build_definition(new,family):
        paths.append("compose.microservices.yaml (build definition)")
    return paths

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("release", nargs="*", help="approved service-name=commit-sha overrides")
    parser.add_argument("--baseline", default=BASELINE, help="published baseline commit (default: first complete registry build)")
    parser.add_argument("--apply", action="store_true", help="deploy eligible families sequentially; stop on first failure")
    parser.add_argument("--plan", action="store_true", help="show plan only (default)")
    args = parser.parse_args()
    if args.apply and args.plan:
        parser.error("Choose --plan or --apply")
    os.chdir(ROOT)
    if git("status", "--porcelain", "--untracked-files=no"):
        raise RuntimeError("Tracked working tree changes; commit or restore before planning")
    spec = importlib.util.spec_from_file_location("planner", ROOT/"scripts/backend-registry-plan.py")
    planner = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(planner)
    source = (ROOT/"compose.microservices.yaml").read_text()
    groups = planner.families(source)
    if not (STATE/"ready").is_file():
        raise RuntimeError("Compact production state not ready")
    overrides = {}
    for value in args.release:
        name, sha = value.split("=", 1)
        if name in overrides:
            raise ValueError("Duplicate override: "+name)
        overrides[name] = sha
    planner.plan(source, overrides)
    selected = list(overrides) if overrides else [n+"-service" for n in ORDER if n+"-service" in groups]
    if not overrides:
        selected += sorted(set(groups)-set(selected))
    current = STATE/"registry-releases.json"
    deployed = json.loads(current.read_text())["services"] if current.exists() else {}
    active = set(subprocess.check_output([sys.executable, "scripts/platform-compact.py", "compose", "ps", "--services", "--filter", "status=running"], text=True).splitlines())
    rows = []
    eligible = []
    for family in selected:
        sha = overrides.get(family, args.baseline)
        detail = planner.plan(source, {family:sha})["families"][0]
        if subprocess.run(["git","merge-base","--is-ancestor",sha,"HEAD"],cwd=ROOT).returncode:
            raise RuntimeError("Revision not an ancestor of local HEAD: "+sha)
        changes = changed(family, sha)
        if family not in active:
            status = "inactive"
        elif not detail["migrations"]:
            status = "manual-no-migration-runner"
        elif changes:
            status = "blocked-newer-source"
        elif all(deployed.get(n,{}).get("image","").split("@",1)[0]==detail["image"] for n in groups[family]):
            status = "already-configured"
        else:
            status = "eligible-review-required"
            eligible.append((family,sha))
        rows.append({"family":family,"sha":sha,"status":status,"changed_paths":changes})
    print(json.dumps(rows,indent=2),flush=True)
    if not args.apply:
        print("Plan only. No containers changed.")
        return
    if not overrides:
        raise RuntimeError("Apply requires explicit approved service=SHA pairs; baseline is for planning only")
    if any(r["status"] not in ("eligible-review-required","already-configured") for r in rows):
        raise RuntimeError("At least one requested service is blocked; nothing deployed")
    for family,sha in eligible:
        if changed(family,sha):
            raise RuntimeError("Source changed during rollout: "+family)
        print("Deploying",family,sha,flush=True)
        subprocess.run([sys.executable,"scripts/deploy-microservices.py",family+"="+sha,"--apply"],check=True)
    print("Selected rollout complete. Previously completed services remain deployed if a later service fails.")

if __name__ == "__main__":
    try:
        main()
    except (ValueError,RuntimeError,subprocess.CalledProcessError) as error:
        print("Platform deployment stopped:",error,file=sys.stderr)
        sys.exit(1)
