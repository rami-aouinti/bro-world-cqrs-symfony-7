"""Read-only diagnostic projection and explicit, host-local worker restart."""
import argparse
import datetime as dt
import fcntl
import json
import os
from pathlib import Path
import re
import subprocess
import uuid
import time
from contextlib import ExitStack, contextmanager

PROJECT="bro-world-platform"
STATE=Path(os.environ.get("BRO_WORLD_COMPACT_STATE","/var/lib/bro-world-compact"))
NAME=re.compile(r"[a-z0-9][a-z0-9-]{0,100}\Z")
WORKER=re.compile(r"-(?:worker|consumer|outbox|relay)(?:-|$)")

def diagnostic(info):
    state=info.get("State",{})
    health=state.get("Health") or {}
    return {"exit_code":state.get("ExitCode"),"finished_at":state.get("FinishedAt"),
            "dead":bool(state.get("Dead")),"paused":bool(state.get("Paused")),
            "failing_streak":health.get("FailingStreak"),
            "health_checks":[{"start":r.get("Start"),"end":r.get("End"),"exit_code":r.get("ExitCode")}
                             for r in health.get("Log",[])[-5:]]}

def eligible(service):
    return isinstance(service,str) and bool(NAME.fullmatch(service)) and bool(WORKER.search(service)) and not service.endswith("-migrate")

def docker(*args):
    return subprocess.check_output(["docker",*args],text=True,timeout=90,stderr=subprocess.DEVNULL)

def find_container(service):
    ids=docker("ps","-aq","--filter","label=com.docker.compose.project="+PROJECT,
               "--filter","label=com.docker.compose.service="+service).split()
    if len(ids)!=1:
        raise RuntimeError("Exactly one container required")
    info=json.loads(docker("inspect",ids[0]))[0]
    labels=info.get("Config",{}).get("Labels",{})
    if labels.get("com.docker.compose.project")!=PROJECT or labels.get("com.docker.compose.service")!=service:
        raise RuntimeError("Container identity mismatch")
    if not info.get("State",{}).get("Running"):
        raise RuntimeError("Only running workers may be restarted; use deployment runbook for recovery")
    return info["Id"]

def append_audit(path,row):
    with open(path,"a",encoding="utf-8") as handle:
        handle.write(json.dumps(row,separators=(",",":"))+"\n")
        handle.flush()
        os.fsync(handle.fileno())

def audit_snapshot(state=STATE):
    path=state/"operations-audit.jsonl"
    try:
        # Keep the exported view bounded independently of host audit retention.
        with path.open("rb") as f:
            f.seek(0,2)
            offset=max(0,f.tell()-262144)
            f.seek(offset)
            if offset:
                f.readline()
            lines=f.readlines()[-100:]
        return {"available":True,"entries":[json.loads(line) for line in lines]}
    except FileNotFoundError:
        return {"available":True,"entries":[]}
    except (OSError,ValueError):
        return {"available":False,"entries":[]}

@contextmanager
def maintenance_locks(state):
    """Match continuous deployment's outer lock before its backend child lock."""
    with ExitStack() as stack:
        for name in ("operations.lock","continuous-deploy.lock","backend-deploy.lock","frontend-deploy.lock"):
            handle=stack.enter_context((state/name).open("a"))
            try:
                fcntl.flock(handle,fcntl.LOCK_EX|fcntl.LOCK_NB)
            except BlockingIOError:
                raise RuntimeError("Maintenance blocked: "+name) from None
        yield

def recovery_status(state):
    if not state.get("Running") or state.get("Restarting") or state.get("Paused") or state.get("Dead"):
        return "pending"
    health=(state.get("Health") or {}).get("Status")
    if health=="healthy":
        return "healthy"
    if health is None:
        return "running_unverified"
    return "pending"

def verify_recovery(ident,timeout=60):
    deadline=time.monotonic()+timeout
    while True:
        try:
            state=json.loads(docker("inspect",ident))[0]["State"]
            outcome=recovery_status(state)
            if outcome!="pending":
                return outcome
        except (OSError,ValueError,KeyError,IndexError,subprocess.SubprocessError):
            return "verification_unavailable"
        if time.monotonic()>=deadline:
            return "verification_timeout"
        time.sleep(3)

def restart_worker(service,confirmation,dry_run=False):
    if not eligible(service) or confirmation!="restart "+service:
        raise RuntimeError("Worker allowlist or exact confirmation failed")
    if not (STATE/"ready").is_file():
        raise RuntimeError("Compact production not ready")
    os.umask(0o077)
    with maintenance_locks(STATE):
        ident=find_container(service)
        if dry_run:
            print("Preflight passed; no restart executed. Confirm active work separately.")
            return
        path=STATE/"operations-audit.jsonl"
        op=str(uuid.uuid4())
        def record(status):
            append_audit(path,{"id":op,"action":"restart","service":service,"status":status,
                                "actor_uid":os.getuid(),"timestamp":dt.datetime.now(dt.timezone.utc).isoformat()})
        record("requested")
        try:
            docker("restart","--time","30",ident)
        except (OSError,subprocess.SubprocessError):
            record("failed_or_unknown")
            raise RuntimeError("Restart failed or outcome unknown; inspect on host")
        record("completed")
        outcome=verify_recovery(ident)
        record(outcome)
        print("Post-restart verification: "+outcome+". Verify queue processing separately.")
        if outcome not in ("healthy","running_unverified"):
            raise RuntimeError("Recovery not verified; inspect on host")

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument("service")
    parser.add_argument("--confirm",required=True)
    parser.add_argument("--dry-run",action="store_true")
    args=parser.parse_args()
    restart_worker(args.service,args.confirm,args.dry_run)

if __name__=="__main__":
    try:
        main()
    except (RuntimeError,OSError,ValueError,subprocess.SubprocessError) as e:
        raise SystemExit(str(e))
