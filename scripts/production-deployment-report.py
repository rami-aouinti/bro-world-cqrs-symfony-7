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
import fcntl
from infrastructure_traces import collect as collect_traces
from infrastructure_operations import diagnostic, audit_snapshot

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

def container_metrics():
    """One bounded Docker sample; no environment, mounts or command lines."""
    try:
        raw=subprocess.check_output(["docker","stats","--no-stream","--format","{{json .}}"],
                                    text=True,timeout=25,stderr=subprocess.DEVNULL)
        rows=[json.loads(line) for line in raw.splitlines() if line.strip()]
        prefix="bro-world-platform-"
        return {"available":True,"containers":[{"name":r["Name"],"cpu":r["CPUPerc"],
            "memory":r["MemUsage"],"memory_percent":r["MemPerc"]}
            for r in rows if r["Name"].startswith(prefix)]}
    except (OSError,ValueError,TypeError,KeyError,subprocess.SubprocessError):
        return {"available":False,"containers":[]}

def broker_bindings():
    """Actual broker exchange-to-queue bindings, not inferred producer identities."""
    try:
        raw=subprocess.check_output(["docker","exec","bro-world-platform-rabbitmq-1",
            "rabbitmqctl","-q","list_bindings","--timeout","15","--formatter","json",
            "source_name","destination_name","destination_kind","routing_key"],
            text=True,timeout=22,stderr=subprocess.DEVNULL)
        rows=json.loads(raw)
        if not isinstance(rows,list):
            raise ValueError("Invalid bindings")
        bindings=[{k:str(r[k]) for k in ("source_name","destination_name","destination_kind","routing_key")}
                  for r in rows if r["source_name"]]
        return {"available":True,"bindings":bindings[:500],"truncated":len(bindings)>500}
    except (OSError,ValueError,TypeError,KeyError,subprocess.SubprocessError):
        return {"available":False,"bindings":[]}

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

def infrastructure_graph():
    """Only allowlisted service names and Compose startup dependencies leave the host."""
    try:
        spec=importlib.util.spec_from_file_location("compact_model", ROOT/"scripts/platform-compact.py")
        compact=importlib.util.module_from_spec(spec)
        spec.loader.exec_module(compact)
        services=compact.model(compact=True)["services"]
        return {"available":True,"services":[{"id":name,"dependencies":sorted(
            target for target in (config.get("depends_on") or {}) if target in services)}
            for name,config in sorted(services.items())]}
    except (OSError,ValueError,TypeError,KeyError,RuntimeError,subprocess.SubprocessError):
        return {"available":False,"services":[]}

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
            frontend=family in ("shop","admin")
            candidate=candidates.get(family)
            if frontend:
                candidate=next(({"sha":w["sha"],"run_id":w["id"],"job_id":None}
                    for w in data["runs"] if w["workflow"]=="frontend-ci.yml"
                    and w["conclusion"]=="success"
                    and subprocess.run(["git","merge-base","--is-ancestor",w["sha"],head],cwd=ROOT,
                        stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL).returncode==0
                    and not run("git","diff","--name-only",w["sha"],head,"--","frontends",".github/workflows/frontend-ci.yml")),None)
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
                               "status":status,"kind":"frontend" if frontend else "backend","run_id":candidate["run_id"] if candidate else None,
                               "job_id":candidate["job_id"] if candidate else None})
        return {"generated_at":data["generated_at"],"stale":stale,"runs":data["runs"],
                "discovery_available":data.get("discovery") is not None,"comparison":comparison}
    except (OSError,ValueError,TypeError,KeyError,subprocess.SubprocessError):
        return None

def metric_history(report):
    """Five-minute buckets, seven days, atomic bounded local storage."""
    path=STATE/"deployment-metrics.json"
    now=int(dt.datetime.fromisoformat(report["generated_at"]).timestamp())
    bucket=now//300*300
    resources=report.get("resources") or {}
    broker=report.get("rabbitmq") or {}
    def pct(key):
        m=resources.get(key)
        return round(100*m["used"]/m["total"],1) if m and m["total"] else None
    point={"ts":bucket,"cpu":resources.get("cpu_percent"),"ram":pct("memory"),
           "swap":pct("swap"),"disk":pct("disk"),
           "ready":broker.get("ready") if broker.get("available") else None}
    with (STATE/"deployment-metrics.lock").open("a") as lock:
        fcntl.flock(lock,fcntl.LOCK_EX)
        try:
            old=json.loads(path.read_text())
        except (FileNotFoundError,ValueError):
            old=[]
        rows={p["ts"]:p for p in old if now-604800<=p["ts"]<=bucket}
        rows[bucket]=point
        result=[rows[k] for k in sorted(rows)][-2016:]
        with tempfile.NamedTemporaryFile(mode="w",dir=STATE,delete=False) as handle:
            json.dump(result,handle,separators=(",",":"))
            tmp=Path(handle.name)
        tmp.replace(path)
        return result

def expected_runtime(report):
    path=STATE/"expected-runtime.json"
    if not path.exists():
        return {"configured":False,"missing":[]}
    data=json.loads(path.read_text())
    if data.get("schema")!=1 or not isinstance(data.get("services"),list) or not all(isinstance(n,str) for n in data["services"]):
        raise ValueError("Invalid expected runtime registry")
    expected=set(data["services"])
    running={c["service"] for c in report["containers"] if c["running"]}
    return {"configured":True,"captured_at":data["captured_at"],
            "expected_count":len(expected),"missing":sorted(expected-running)}

def monitoring_alerts(report):
    result=[]
    for a in report["alerts"]:
        result.append({"severity":"critical" if a["oom"] or a["health"]=="unhealthy" else "warning",
                       "source":"container","subject":a["service"],"message":a["status"]+" / "+a["health"]})
    for f in report["integrity"]["families"]:
        for problem in f["problems"]:
            result.append({"severity":"warning","source":"integrity","subject":f["family"],"message":str(problem)})
    broker=report["rabbitmq"]
    if not broker["available"]:
        result.append({"severity":"warning","source":"rabbitmq","subject":"RabbitMQ","message":"Metrics unavailable"})
    else:
        for q in broker["queues"]:
            if q["messages_ready"] and q["name"].endswith("_failed"):
                result.append({"severity":"warning","source":"rabbitmq","subject":q["name"],
                               "message":str(q["messages_ready"])+" messages in failure queue"})
    missing=set(report.get("expected_runtime",{}).get("missing",[]))
    for name in sorted(missing):
        result.append({"severity":"critical","source":"expected-runtime","subject":name,
                       "message":"Expected application service not running"})
    for g in report["topology"]:
        for m in g["members"]:
            if m["state"]!="running" and m["service"] not in missing:
                result.append({"severity":"info","source":"topology","subject":m["service"],
                               "message":"Configured member: "+m["state"]+"; verify intended activation"})
    return result

def incident_history(report):
    """Persist bounded observed incidents. Unknown broker data never closes broker incidents."""
    path=STATE/"infrastructure-incidents.json"
    now=report["generated_at"]
    try:
        previous=json.loads(path.read_text())
        if not isinstance(previous,list):
            raise ValueError("Invalid history")
    except FileNotFoundError:
        previous=[]
    except (OSError,ValueError):
        return {"available":False,"incidents":[]}
    current={}
    for a in report.get("monitoring_alerts",[]):
        if a["severity"] not in ("critical","warning"):
            continue
        key=json.dumps([a["source"],a["subject"]],separators=(",",":"))
        current[key]=a
    broker=report.get("rabbitmq",{})
    if broker.get("available"):
        for q in broker.get("queues",[]):
            if q["messages_ready"]>=100 and q["consumers"]==0:
                a={"source":"queue-backlog","subject":q["name"],"severity":"warning",
                   "message":"At least 100 ready messages and no registered consumers; verify polling workers"}
                current[json.dumps([a["source"],a["subject"]],separators=(",",":"))]=a
    active={row["key"]:row for row in previous if row.get("resolved_at") is None}
    result=[row for row in previous if row.get("resolved_at") is not None]
    for key,a in current.items():
        row=active.pop(key,{"key":key,"first_seen":now})
        result.append({**row,**a,"last_seen":now,"resolved_at":None,"observation":"present"})
    for key,row in active.items():
        uncertain=(row["source"] in ("rabbitmq","queue-backlog") and
                   (not broker.get("available") or broker.get("truncated"))) or (
                   row["source"]=="expected-runtime" and not report.get("expected_runtime",{}).get("configured"))
        result.append({**row,"observation":"unknown"} if uncertain else
                      {**row,"resolved_at":now,"observation":"cleared"})
    result.sort(key=lambda r:(r["resolved_at"] is None,r["last_seen"]),reverse=True)
    result=result[:500]
    try:
        with tempfile.NamedTemporaryFile(mode="w",dir=path.parent,delete=False) as handle:
            json.dump(result,handle)
            tmp=Path(handle.name)
        tmp.replace(path)
    except OSError:
        return {"available":False,"incidents":[]}
    return {"available":True,"incidents":result}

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
            "name":info.get("Name","").lstrip("/"),"running":state["Running"],"status":state["Status"],
            "health":state.get("Health",{}).get("Status","not-configured"),
            "restarts":info.get("RestartCount",0),"oom":state.get("OOMKilled",False),
            "started_at":state.get("StartedAt"),"image_id":info["Image"],"diagnostics":diagnostic(info)}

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
    report["broker_bindings"]=broker_bindings()
    report["container_metrics"]=container_metrics()
    report["topology"]=topology(containers,integrity)
    report["infrastructure_graph"]=infrastructure_graph()
    report["ci"]=ci_snapshot(integrity)
    report["expected_runtime"]=expected_runtime(report)
    report["monitoring_alerts"]=monitoring_alerts(report)
    if any(a["severity"] in ("critical","warning") for a in report["monitoring_alerts"]):
        report["status"]="attention"
    report["metrics_history"]=metric_history(report)
    report["incident_history"]=incident_history(report)
    report["trace_observations"]=collect_traces(containers)
    report["operations_audit"]=audit_snapshot(STATE)
    payload=json.dumps(report,separators=(",",":"),allow_nan=False)+"\n"
    if len(payload.encode("utf-8"))>2097152:
        report["trace_observations"]["observations"]=[]
        report["trace_observations"]["partial"]=True
        report["trace_observations"]["available"]=False
        payload=json.dumps(report,separators=(",",":"),allow_nan=False)+"\n"
    if len(payload.encode("utf-8"))>2097152:
        raise RuntimeError("Snapshot exceeds API size limit")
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
