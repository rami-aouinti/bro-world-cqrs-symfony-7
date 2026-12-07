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
import importlib.util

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

def rabbit_metrics():
    """Bounded, read-only broker query. A failed query is never reported as zero."""
    try:
        raw=subprocess.check_output(["docker","exec","bro-world-platform-rabbitmq-1",
            "rabbitmqctl","-q","list_queues","--timeout","15","--formatter","json",
            "name","messages_ready","messages_unacknowledged","consumers"],
            text=True,timeout=22,stderr=subprocess.DEVNULL)
        data=json.loads(raw)
        if not isinstance(data,list):
            raise ValueError("Invalid queue response")
        queues=[{"name":str(q["name"]),**{k:int(q[k]) for k in
            ("messages_ready","messages_unacknowledged","consumers")}} for q in data]
        if any(q[k]<0 for q in queues for k in ("messages_ready","messages_unacknowledged","consumers")):
            raise ValueError("Invalid counters")
        queues.sort(key=lambda q:(-q["messages_ready"],q["name"]))
        return {"available":True,"queue_count":len(queues),
                "ready":sum(q["messages_ready"] for q in queues),
                "unacknowledged":sum(q["messages_unacknowledged"] for q in queues),
                "consumers":sum(q["consumers"] for q in queues),"queues":queues[:200],
                "truncated":len(queues)>200}
    except (OSError,ValueError,TypeError,KeyError,subprocess.SubprocessError):
        return {"available":False,"reason":"Broker metrics unavailable"}

def topology(containers, integrity):
    spec=importlib.util.spec_from_file_location("planner",ROOT/"scripts/backend-registry-plan.py")
    planner=importlib.util.module_from_spec(spec)
    spec.loader.exec_module(planner)
    groups=planner.families((ROOT/"compose.microservices.yaml").read_text())
    groups.update({"shop":["shop"],"admin":["admin"]})
    observed={c["service"]:c for c in containers}
    active_families={f["family"] for f in integrity["families"]}
    return [{"family":family,"members":[{"service":n,
             "state":observed.get(n,{}).get("status","not-created"),
             "health":observed.get(n,{}).get("health","unknown")}
             for n in members if not n.endswith("-migrate")]}
            for family,members in sorted(groups.items()) if family in active_families]

def ci_snapshot(integrity):
    try:
        data=json.loads((STATE/"deployment-ci.json").read_text())
        if data.get("schema")!=1:
            return None
        age=(dt.datetime.now(dt.timezone.utc)-dt.datetime.fromisoformat(data["generated_at"])).total_seconds()
        head=run("git","rev-parse","HEAD").strip()
        stale=age>2700 or age<0 or head!=data["head"]
        candidates=(data.get("discovery") or {}).get("candidates",{})
        comparison=[]
        for row in integrity["families"]:
            family=row["family"]
            if family in ("shop","admin"):
                continue
            candidate=candidates.get(family)
            deployed=row.get("revision")
            sha=candidate["sha"] if candidate else None
            status="unknown"
            if not stale and sha and deployed and not row["problems"]:
                if sha==deployed:
                    status="current"
                elif subprocess.run(["git","merge-base","--is-ancestor",deployed,sha],
                                    cwd=ROOT,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL).returncode==0:
                    status="candidate"
                else:
                    status="review"
            comparison.append({"family":family,"deployed":deployed,"candidate":sha,
                               "status":status,"run_id":candidate["run_id"] if candidate else None,
                               "job_id":candidate["job_id"] if candidate else None})
        return {"generated_at":data["generated_at"],"stale":stale,"runs":data["runs"],
                "discovery_available":data.get("discovery") is not None,"comparison":comparison}
    except (OSError,ValueError,TypeError,KeyError,subprocess.SubprocessError):
        return None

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
    report["rabbitmq"]=rabbit_metrics()
    report["topology"]=topology(containers,integrity)
    report["ci"]=ci_snapshot(integrity)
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
