#!/usr/bin/env python3
"""Read-only production snapshot; no Docker socket exposure to web applications."""
import argparse
import datetime as dt
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile
import shutil
import time

ROOT=Path(__file__).resolve().parents[1]
STATE=Path(os.environ.get("BRO_WORLD_COMPACT_STATE","/var/lib/bro-world-compact"))

def run(*args):
    return subprocess.check_output(args,cwd=ROOT,text=True,timeout=120)

def host_metrics():
    """Linux host counters; never expose raw environment or process arguments."""
    def cpu():
        values=list(map(int,Path("/proc/stat").read_text().splitlines()[0].split()[1:9]))
        return sum(values),values[3]+values[4]
    a,b=cpu()
    time.sleep(0.25)
    c,d=cpu()
    mem={}
    for line in Path("/proc/meminfo").read_text().splitlines():
        key,value=line.split(":",1)
        if key in ("MemTotal","MemAvailable","SwapTotal","SwapFree"):
            mem[key]=int(value.split()[0])*1024
    disk=shutil.disk_usage(ROOT)
    return {"cpu_percent":round(100*(1-(d-b)/max(1,c-a)),1),
            "cpu_count":os.cpu_count(),"load_1m":os.getloadavg()[0],
            "memory":{"total":mem["MemTotal"],"used":mem["MemTotal"]-mem["MemAvailable"]},
            "swap":{"total":mem["SwapTotal"],"used":mem["SwapTotal"]-mem["SwapFree"]},
            "disk":{"total":disk.total,"used":disk.used}}

def history():
    rows=[]
    for kind in ("backend-history","continuous-history"):
        for path in sorted((STATE/kind).glob("*/result.json"),reverse=True)[:50]:
            record=json.loads(path.read_text())
            rows.append({"id":path.parent.name,"kind":kind,
                         **{k:record[k] for k in ("status","family","sha","source","head") if k in record}})
    return sorted(rows,key=lambda x:x["id"],reverse=True)[:50]

def container_row(info):
    state=info["State"]
    return {"service":info["Config"]["Labels"]["com.docker.compose.service"],
            "running":state["Running"],"status":state["Status"],
            "health":state.get("Health",{}).get("Status","not-configured"),
            "restarts":info.get("RestartCount",0),"oom":state.get("OOMKilled",False),
            "started_at":state.get("StartedAt"),"image_id":info["Image"]}

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output",type=Path,help="write private JSON atomically")
    args=parser.parse_args()
    audit=subprocess.run([sys.executable,str(ROOT/"scripts/audit-deployment-images.py")],
                         capture_output=True,text=True,timeout=180,cwd=ROOT)
    try:
        integrity=json.loads(audit.stdout)
    except ValueError:
        raise RuntimeError("Image audit unavailable; no snapshot published")
    ids=run("docker","ps","-aq","--filter","label=com.docker.compose.project=bro-world-platform").split()
    containers=[container_row(i) for i in json.loads(run("docker","inspect",*ids))] if ids else []
    # Exclude intentionally stopped legacy databases and completed migration jobs from active alarms.
    active=[c for c in containers if c["running"] or c["status"]=="restarting" or c["oom"]]
    alerts=[{"service":c["service"],"status":c["status"],"health":c["health"],"oom":c["oom"],"restarts":c["restarts"]}
            for c in active if c["oom"] or c["status"]=="restarting" or c["health"]=="unhealthy"]
    report={"schema":1,"generated_at":dt.datetime.now(dt.timezone.utc).isoformat(),
            "integrity":integrity,"containers":containers,"alerts":alerts,"history":history(),
            "status":"attention" if alerts or audit.returncode else "ok"}
    try:
        report["resources"]=host_metrics()
    except (OSError,ValueError,KeyError):
        report["resources"]=None
    payload=json.dumps(report,indent=2)+"\n"
    if args.output:
        with tempfile.NamedTemporaryFile(mode="w",dir=args.output.parent,delete=False) as handle:
            handle.write(payload)
            tmp=Path(handle.name)
        tmp.replace(args.output)
    print(payload,end="")
    return int(report["status"]!="ok")

if __name__=="__main__":
    try:
        sys.exit(main())
    except Exception as error:
        print("Snapshot failed:",str(error),file=sys.stderr)
        sys.exit(2)
