#!/usr/bin/env python3
"""Restore a single backend family from its most recent successful release."""
import argparse
import datetime
import fcntl
import importlib.util
import json
import os
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[1]
def load(name, filename):
    spec = importlib.util.spec_from_file_location(name, ROOT/"scripts"/filename)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module

def read(path):
    return json.loads(path.read_text())

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--list", action="store_true")
    parser.add_argument("--service")
    parser.add_argument("--plan", action="store_true")
    parser.add_argument("--apply", metavar="DEPLOYMENT_ID", help="restore the exact reviewed deployment")
    args = parser.parse_args()
    if args.apply and (args.plan or args.list):
        parser.error("Choose plan, list or apply")
    os.chdir(ROOT)
    os.umask(0o077)
    deploy = load("deploy", "deploy-microservices.py")
    planner = load("planner", "backend-registry-plan.py")
    state = deploy.STATE
    if not (state/"ready").is_file():
        raise RuntimeError("Compact production state not ready")
    groups = planner.families((ROOT/"compose.microservices.yaml").read_text())
    with (state/"backend-deploy.lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        history = state/"backend-history"
        entries = []
        for folder in sorted(history.glob("*"), reverse=True):
            if (folder/"result.json").is_file():
                record = read(folder/"result.json")
                entries.append((folder, record))
        if args.list:
            print(json.dumps([{"id":p.name, **r} for p,r in entries if not args.service or r.get("family")==args.service], indent=2))
            return
        family = args.service
        if family not in groups:
            parser.error("Specify a known --service")
        recent = next(((p,r) for p,r in entries if r.get("family")==family), None)
        if not recent or recent[1].get("status")!="success":
            raise RuntimeError("Most recent operation is not a successful deployment; manual review required")
        folder, record = recent
        if args.apply and args.apply!=folder.name:
            raise RuntimeError("Deployment history changed; review a new plan")
        detail = planner.plan((ROOT/"compose.microservices.yaml").read_text(), {family:record["sha"]})["families"][0]
        if not detail["migrations"]:
            raise RuntimeError("No migration safety runner")
        current = read(deploy.RELEASES)
        detail["image"] = record.get("image",detail["image"])
        if any(current["services"].get(n,{}).get("image")!=detail["image"] for n in groups[family]):
            raise RuntimeError("Current release does not match history")
        saved = read(folder/"rollback.json")["services"]
        active = {}
        for name in detail["runtime"]:
            cid = deploy.run(deploy.compose("ps","-q",name),True)
            if cid:
                info = deploy.inspect(cid)
                if info["State"]["Running"]:
                    active[name] = info["Image"]
        if family not in active or set(active)!=set(saved):
            raise RuntimeError("Active services differ from saved rollout; manual review required")
        def image_id(ref):
            return deploy.run(["docker","image","inspect","--format","{{.Id}}",ref],True)
        live_id=image_id(detail["image"])
        if any(v!=live_id for v in active.values()):
            raise RuntimeError("Running images differ from expected release")
        old_ids={name:image_id(saved[name]["image"]) for name in active}
        if len(set(old_ids.values()))!=1:
            raise RuntimeError("Previous family used mixed images; manual review required")
        old_ref=saved[family]["image"]
        if old_ids[family]==live_id:
            raise RuntimeError("Previous image equals current image")
        target={"services":{n:{"image":old_ref} for n in groups[family]}}
        print(json.dumps({"deployment_id":folder.name,"family":family,"current":detail["image"],"restore":old_ref,"active":list(active),"migration_runners":detail["migrations"]},indent=2),flush=True)
        if not args.apply:
            print("Plan only. No containers changed.")
            return
        stamp=datetime.datetime.now(datetime.timezone.utc).strftime("%Y%m%dT%H%M%SZ")+"-"+str(os.getpid())
        audit=history/stamp
        audit.mkdir()
        overlay=audit/"rollback-target.json"
        deploy.write(overlay,target)
        deploy.write(audit/"previous.json",current)
        for runner in detail["migrations"]:
            output=deploy.run(deploy.compose("-f",str(overlay),"run","--rm","--no-deps","--pull","never","-T","--entrypoint","php",runner,"bin/console","doctrine:migrations:status","--no-interaction","--no-ansi"),True)
            print(output,flush=True)
            if not all(re.search(r"\|\s*"+field+r"\s*\|\s*0\s*\|",output) for field in ("New","Executed Unavailable")):
                deploy.write(audit/"result.json",{"status":"rollback_blocked","family":family,"source":folder.name})
                raise RuntimeError("Migration compatibility check failed")
        workers=[n for n in active if n!=family]
        candidate=json.loads(json.dumps(current))
        candidate["services"].update(target["services"])
        def up(config,names):
            deploy.run(deploy.compose("-f",str(config),"up","-d","--no-build","--no-deps","--pull","never",*names))
        restore=audit/"recovery.json"
        deploy.write(restore,{"services":{n:{"image":detail["image"]} for n in groups[family]}})
        try:
            if workers:
                deploy.run(deploy.compose("stop",*workers))
            up(overlay,[family])
            deploy.wait_running([family],old_ids)
            if workers:
                up(overlay,workers)
                deploy.wait_running(workers,old_ids)
            deploy.write(deploy.RELEASES,candidate)
            deploy.write(audit/"result.json",{"status":"manual_rollback_success","family":family,"source":folder.name})
            print("ROLLBACK SUCCESS",family)
        except (Exception,KeyboardInterrupt):
            deploy.write(deploy.RELEASES,current)
            try:
                up(restore,[family])
                deploy.wait_running([family],active)
                if workers:
                    up(restore,workers)
                    deploy.wait_running(workers,active)
                status="manual_rollback_recovered"
            except Exception:
                status="manual_rollback_recovery_failed"
            deploy.write(audit/"result.json",{"status":status,"family":family,"source":folder.name})
            raise

if __name__=="__main__":
    try:
        main()
    except (Exception,KeyboardInterrupt) as error:
        print("Rollback stopped:",type(error).__name__,str(error),file=sys.stderr)
        sys.exit(1)
