#!/usr/bin/env python3
"""Fail on advisories or any abandoned dependency outside the reviewed legacy list."""
import json
import sys
from datetime import date

LEGACY = {
    "broadway/broadway",
    "broadway/broadway-bundle",
    "broadway/event-store-dbal",
    "broadway/uuid-generator",
}
REVIEW_BY = date(2027, 3, 1)

def main():
    report = json.load(sys.stdin)
    if not isinstance(report, dict) or "advisories" not in report or "abandoned" not in report:
        raise SystemExit("Unexpected Composer audit report")
    advisories, abandoned = report["advisories"], report["abandoned"]
    if not isinstance(advisories, (dict, list)) or not isinstance(abandoned, (dict, list)):
        raise SystemExit("Unexpected Composer audit schema")
    if advisories:
        print(json.dumps(advisories, indent=2))
        raise SystemExit("Security advisories are not permitted")
    if not isinstance(abandoned, dict) and abandoned:
        raise SystemExit("Unexpected abandoned package report")
    names = set(abandoned)
    unexpected = names - LEGACY
    if unexpected:
        raise SystemExit("Unreviewed abandoned packages: " + ", ".join(sorted(unexpected)))
    if names and date.today() >= REVIEW_BY:
        raise SystemExit("Legacy Broadway review expired")
    for name in sorted(names):
        print(f"::warning::Abandoned dependency {name}; review before {REVIEW_BY}")
    print("Dependency security gate passed; known legacy debt reported separately")

if __name__ == "__main__":
    main()
