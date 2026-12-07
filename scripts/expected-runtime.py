#!/usr/bin/env python3
"""Manage an explicit expected-runtime baseline; never start or stop containers."""
import argparse
import fcntl
import json
import os
from pathlib import Path
import tempfile

STATE=Path(os.environ.get("BRO_WORLD_COMPACT_STATE","/var/lib/bro-world-compact"))

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--capture",action="store_true",help="replace baseline from reviewed published snapshot")
    parser.add_argument("--report",type=Path,default=Path("/var/lib/bro-world-deployment/deployment-report.json"))
    args=parser.parse_args()
    path=STATE/"expected-runtime.json"
    if not args.capture:
        print(path.read_text() if path.exists() else "No expected runtime baseline configured")
        return
    if not (STATE/"ready").is_file():
        raise SystemExit("Compact state not ready")
    import datetime as dt
    report=json.loads(args.report.read_text())
    age=(dt.datetime.now(dt.timezone.utc)-dt.datetime.fromisoformat(report["generated_at"])).total_seconds()
    if not 0<=age<=600 or report["integrity"]["problem_families"]!=0 or report["alerts"]:
        raise SystemExit("Capture requires a fresh snapshot with healthy application images")
    running={c["service"] for c in report["containers"] if c["running"]}
    configured={m["service"] for g in report["topology"] for m in g["members"]}
    names=sorted(running & configured)
    if not {"shop","admin","configuration-service"}<=set(names):
        raise SystemExit("Required application services missing")
    os.umask(0o077)
    with (STATE/"deployment-report-publish.lock").open("a") as lock:
        fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        with tempfile.NamedTemporaryFile(mode="w",dir=STATE,delete=False) as handle:
            json.dump({"schema":1,"captured_at":report["generated_at"],"services":names},handle,indent=2)
            tmp=Path(handle.name)
        tmp.replace(path)
    print("Expected application services:",len(names))

if __name__=="__main__":
    main()
