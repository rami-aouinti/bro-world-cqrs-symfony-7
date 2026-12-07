#!/usr/bin/env python3
"""Read GitHub CI metadata at a separate, low-frequency cadence."""
import datetime as dt
import fcntl
import importlib.util
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile

ROOT=Path(__file__).resolve().parents[1]
STATE=Path(os.environ.get("BRO_WORLD_COMPACT_STATE","/var/lib/bro-world-compact"))

def collect():
    spec=importlib.util.spec_from_file_location("discovery",ROOT/"scripts/discover-backend-releases.py")
    discovery=importlib.util.module_from_spec(spec)
    spec.loader.exec_module(discovery)
    runs=[]
    for workflow in ("microservices-images.yml","frontend-ci.yml"):
        response=discovery.api("/actions/workflows/"+workflow+"/runs?branch=main&per_page=5")
        for run in response["workflow_runs"]:
            runs.append({"workflow":workflow,"id":int(run["id"]),
                         "sha":run["head_sha"],"status":run["status"],
                         "conclusion":run.get("conclusion"),"created_at":run["created_at"]})
    candidates=None
    try:
        candidates=json.loads(subprocess.check_output([sys.executable,
            str(ROOT/"scripts/discover-backend-releases.py"),"--limit","3"],
            cwd=ROOT,text=True,timeout=150))
    except (subprocess.SubprocessError,ValueError):
        pass
    return {"schema":1,"generated_at":dt.datetime.now(dt.timezone.utc).isoformat(),
            "head":discovery.git("rev-parse","HEAD"),"runs":sorted(runs,key=lambda r:r["created_at"],reverse=True),
            "discovery":candidates}

def main():
    os.umask(0o077)
    if not (STATE/"ready").is_file():
        raise RuntimeError("Compact production not ready")
    with (STATE/"deployment-ci.lock").open("a") as lock:
        fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        result=collect()
        with tempfile.NamedTemporaryFile(mode="w",dir=STATE,delete=False) as handle:
            json.dump(result,handle,indent=2)
            tmp=Path(handle.name)
        tmp.replace(STATE/"deployment-ci.json")
        print("CI snapshot saved; candidate discovery:", "available" if result["discovery"] is not None else "unavailable")

if __name__=="__main__":
    try:
        main()
    except Exception as error:
        print("CI snapshot failed:",type(error).__name__,file=sys.stderr)
        sys.exit(1)
