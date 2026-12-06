#!/usr/bin/env python3
"""Emit a GitHub Actions matrix from the platform build definitions."""
import argparse
import json
import re
import subprocess
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
def inventory():
    source = (ROOT / "compose.microservices.yaml").read_text()
    names = re.findall(r"^      args: \{SERVICE: ([a-z0-9-]+)\}$", source, re.M)
    rows = [{"service": n+"-service", "context": ".", "file": "infrastructure/platform/Dockerfile", "target": "runtime", "args": "SERVICE="+n} for n in sorted(set(names))]
    rows.append({"service": "feed-import-service", "context": "services/feed-import-service", "file": "services/feed-import-service/Dockerfile", "target": "", "args": ""})
    return rows

def select(rows, paths, all_services=False):
    shared = any(p.startswith(("packages/", "infrastructure/platform/")) or p in (".dockerignore", "compose.microservices.yaml", "scripts/ci-microservices-matrix.py", ".github/workflows/microservices-images.yml") for p in paths)
    return [r for r in rows if all_services or shared or any(p.startswith("services/"+r["service"]+"/") for p in paths)]

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--before", default="")
    parser.add_argument("--head", default="HEAD")
    parser.add_argument("--all", action="store_true")
    args = parser.parse_args()
    paths = []
    full = args.all or not args.before or not args.before.strip("0")
    if not full:
        try:
            paths = subprocess.check_output(["git", "diff", "--name-only", "-z", args.before, args.head], cwd=ROOT).decode().split("\0")
        except subprocess.CalledProcessError:
            full = True
    rows = select(inventory(), paths, full)
    print(json.dumps({"include": rows}, separators=(",", ":")))

if __name__ == "__main__":
    main()
