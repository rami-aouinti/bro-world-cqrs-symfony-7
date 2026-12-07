#!/usr/bin/env python3
"""Deploy compatible backend images, preserving active workers and rollback images."""
import argparse
import datetime
import fcntl
import importlib.util
import json
import os
import re
from pathlib import Path
import subprocess
import sys
import time

ROOT = Path(__file__).resolve().parents[1]
STATE = Path(os.environ.get("BRO_WORLD_COMPACT_STATE", "/var/lib/bro-world-compact"))
RELEASES = STATE / "registry-releases.json"

def run(args, capture=False):
    return subprocess.check_output(args, text=True).strip() if capture else subprocess.run(args, check=True)

def compose(*args):
    return [sys.executable, str(ROOT / "scripts/platform-compact.py"), "compose", *args]

def write(path, obj):
    temp = path.with_suffix(".tmp")
    temp.write_text(json.dumps(obj, indent=2)+"\n")
    temp.chmod(0o600)
    temp.replace(path)

def inspect(cid):
    return json.loads(run(["docker","inspect",cid], True))[0]

def wait_running(names, expected, timeout=180, stable_seconds=15):
    deadline = time.monotonic()+timeout
    stable_since = None
    baseline = None
    while time.monotonic()<deadline:
        ok = True
        observed = {}
        for name in names:
            cid = run(compose("ps","-q",name), True)
            if not cid:
                ok = False
                continue
            info = inspect(cid)
            status = info["State"]
            observed[name] = (info["Id"], info.get("RestartCount",0), status.get("StartedAt"))
            if status.get("OOMKilled") or status.get("Restarting") or not status["Running"] or info["Image"] != expected[name] or status.get("Health",{}).get("Status","healthy") != "healthy":
                ok = False
        if ok and len(observed)==len(names):
            if observed != baseline or stable_since is None:
                baseline = observed
                stable_since = time.monotonic()
            if time.monotonic()-stable_since >= stable_seconds:
                return
        else:
            baseline = None
            stable_since = None
        time.sleep(3)
    raise RuntimeError("Containers did not become ready")

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("release", help="one service-name=40-character-commit-sha")
    parser.add_argument("--apply", action="store_true", help="actually replace active containers")
    args = parser.parse_args()
    os.chdir(ROOT)
    os.umask(0o077)
    spec = importlib.util.spec_from_file_location("planner", ROOT/"scripts/backend-registry-plan.py")
    planner = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(planner)
    family, sha = args.release.split("=",1)
    row = planner.plan((ROOT/"compose.microservices.yaml").read_text(), {family:sha})
    detail = row["families"][0]
    if not (STATE/"ready").is_file():
        raise RuntimeError("Compact production state not ready")
    with (STATE/"backend-deploy.lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        active = {}
        for name in detail["runtime"]:
            cid = run(compose("ps","-q",name),True)
            if cid:
                info = inspect(cid)
                if info["State"]["Running"]:
                    active[name] = info["Image"]
        if family not in active:
            raise RuntimeError("Main service is not running")
        print(json.dumps({"image":detail["image"],"active":list(active),"inactive":sorted(set(detail["runtime"])-set(active)),"migrations":detail["migrations"]},indent=2),flush=True)
        if not args.apply:
            print("Plan only. Use --apply after reviewing release compatibility.")
            return
        run([sys.executable, str(ROOT/"scripts/deployment-safety.py")])
        if not detail["migrations"]:
            raise RuntimeError("This first rollout requires a Doctrine migration runner")
        run(["docker","pull",detail["image"]])
        image = json.loads(run(["docker","image","inspect",detail["image"]],True))[0]
        if image["Config"]["Labels"].get("org.opencontainers.image.revision") != sha:
            raise RuntimeError("OCI revision mismatch")
        repository = detail["image"].rsplit(":",1)[0]
        digests = sorted(d for d in image.get("RepoDigests",[]) if d.startswith(repository+"@sha256:"))
        if len(digests)!=1:
            raise RuntimeError("Expected exactly one registry digest for candidate")
        pinned = detail["image"]+"@"+digests[0].split("@",1)[1]
        if json.loads(run(["docker","image","inspect",pinned],True))[0]["Id"] != image["Id"]:
            raise RuntimeError("Pinned image does not match inspected candidate")
        for member in row["overlay"]["services"].values():
            member["image"] = pinned
        for name, old_id in active.items():
            try:
                run(["docker","image","inspect",old_id],True)
            except subprocess.CalledProcessError:
                raise RuntimeError("Missing rollback image for "+name+": "+old_id)
        stamp = datetime.datetime.now(datetime.timezone.utc).strftime("%Y%m%dT%H%M%SZ")+"-"+str(os.getpid())
        folder = STATE/"backend-history"/stamp
        folder.mkdir(parents=True)
        overlay = folder/"candidate.json"
        write(overlay,row["overlay"])
        for runner in detail["migrations"]:
            output = run(compose("-f",str(overlay),"run","--rm","--no-deps","--pull","never","-T","--entrypoint","php",runner,"bin/console","doctrine:migrations:status","--no-interaction","--no-ansi"),True)
            print(output,flush=True)
            import re
            if not re.search(r"\|\s*New\s*\|\s*0\s*\|",output) or not re.search(r"\|\s*Executed Unavailable\s*\|\s*0\s*\|",output):
                raise RuntimeError("Pending or unavailable migrations, or unrecognized status; refusing release")
        previous = json.loads(RELEASES.read_text()) if RELEASES.exists() else {"services":{}}
        write(folder/"previous.json",previous)
        backup = {"services":{}}
        for name, old_id in active.items():
            tag = "bro-world/backend-rollback-"+name+":"+stamp
            run(["docker","image","tag",old_id,tag])
            backup["services"][name] = {"image":tag}
        write(folder/"rollback.json",backup)
        workers = [n for n in active if n!=family]
        candidate = json.loads(json.dumps(previous))
        candidate["services"].update(row["overlay"]["services"])
        try:
            if workers:
                run(compose("stop",*workers))
            run(compose("-f",str(overlay),"up","-d","--no-build","--no-deps","--pull","never",family))
            wait_running([family],{family:image["Id"]})
            if workers:
                run(compose("-f",str(overlay),"up","-d","--no-build","--no-deps","--pull","never",*workers))
                wait_running(workers,{n:image["Id"] for n in workers})
            write(RELEASES,candidate)
            write(folder/"result.json",{"status":"success","family":family,"sha":sha,"image":pinned,"image_id":image["Id"]})
            print("SUCCESS",family,sha)
        except (Exception, KeyboardInterrupt):
            print("Deployment failed; restoring previous images",file=sys.stderr)
            # Restore configuration as well as running images.
            restored = json.loads(json.dumps(previous))
            restored["services"].update(backup["services"])
            if len(set(active.values())) == 1:
                for runner in detail["migrations"]:
                    restored["services"][runner] = backup["services"][family]
            write(RELEASES,restored)
            try:
                run(compose("-f",str(folder/"rollback.json"),"up","-d","--no-build","--no-deps","--pull","never",*active))
                wait_running(list(active),active)
                write(folder/"result.json",{"status":"rolled_back","family":family,"sha":sha})
            except Exception:
                write(folder/"result.json",{"status":"rollback_failed","family":family,"sha":sha})
                print("Manual recovery required:",folder,file=sys.stderr)
                raise
            raise

if __name__ == "__main__":
    try:
        main()
    except (Exception, KeyboardInterrupt) as error:
        print("Deployment aborted:",type(error).__name__,file=sys.stderr)
        if isinstance(error,(RuntimeError,ValueError)):
            print(str(error),file=sys.stderr)
        sys.exit(1)
