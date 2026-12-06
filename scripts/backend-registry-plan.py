#!/usr/bin/env python3
"""Read Compose image families and produce a deployment plan; never executes Docker."""
import argparse
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PREFIX = "ghcr.io/rami-aouinti/bro-world-cqrs-symfony-7-"

def families(source):
    result = {}
    in_services = False
    service = None
    for line in source.splitlines():
        if line == "services:":
            in_services = True
            continue
        if not in_services:
            continue
        if line and not line.startswith((" ", "#")):
            break
        match = re.fullmatch(r"  ([a-z0-9-]+):\s*", line)
        if match:
            service = match[1]
        match = re.fullmatch(r"    image: bro-world/([a-z0-9-]+-service):local\s*", line)
        if match and service:
            result.setdefault(match[1], []).append(service)
    return result

def plan(source, releases):
    groups = families(source)
    overlay = {"services": {}}
    details = []
    for family, sha in sorted(releases.items()):
        if family not in groups or family not in groups[family]:
            raise ValueError("Unknown image family: "+family)
        if not isinstance(sha, str) or not re.fullmatch(r"[a-f0-9]{40}", sha):
            raise ValueError("Invalid commit SHA for "+family)
        members = groups[family]
        migrations = [s for s in members if s.endswith("-migrate")]
        runtime = [s for s in members if s not in migrations]
        image = PREFIX+family+":"+sha
        for member in members:
            overlay["services"][member] = {"image": image}
        details.append({"family":family,"sha":sha,"image":image,"runtime":runtime,"migrations":migrations})
    return {"families":details,"overlay":overlay}

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("release", nargs="+", help="service-name=40-character-commit-sha")
    parser.add_argument("--overlay", action="store_true", help="emit Compose override as JSON (valid YAML)")
    args = parser.parse_args()
    releases = {}
    try:
        for entry in args.release:
            name, sha = entry.split("=", 1)
            if name in releases:
                raise ValueError("Duplicate family: "+name)
            releases[name] = sha
        result = plan((ROOT / "compose.microservices.yaml").read_text(), releases)
    except ValueError as error:
        parser.error(str(error))
    print(json.dumps(result["overlay"] if args.overlay else result, indent=2))

if __name__ == "__main__":
    main()
