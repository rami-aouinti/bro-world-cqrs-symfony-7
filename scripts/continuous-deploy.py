#!/usr/bin/env python3
"""Discover approved backend candidates; apply only an explicitly reviewed manifest."""
import argparse
import datetime
import fcntl
import json
import os
from pathlib import Path
import re
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[1]
STATE = Path(os.environ.get("BRO_WORLD_COMPACT_STATE", "/var/lib/bro-world-compact"))

def run(*args, capture=False):
    return subprocess.check_output(args,cwd=ROOT,text=True,stdin=subprocess.DEVNULL) if capture else subprocess.run(args,cwd=ROOT,check=True,stdin=subprocess.DEVNULL)

def git(*args):
    return run("git",*args,capture=True).strip()

def save(path,data):
    temp=path.with_suffix(".tmp")
    temp.write_text(json.dumps(data,indent=2)+"\n")
    temp.chmod(0o600)
    temp.replace(path)

def discover(families):
    args=[sys.executable,"scripts/discover-backend-releases.py"]
    for family in families:
        args.extend(["--family",family])
    return json.loads(run(*args,capture=True))

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--family",action="append",default=[])
    parser.add_argument("--apply-manifest",type=Path,help="apply previously reviewed manifest; discover again before deployment")
    args=parser.parse_args()
    os.umask(0o077)
    if not (STATE/"ready").is_file():
        raise RuntimeError("Compact production state not ready")
    if git("status","--porcelain","--untracked-files=no"):
        raise RuntimeError("Tracked working tree has changes")
    history=STATE/"continuous-history"
    history.mkdir(exist_ok=True)
    with (STATE/"continuous-deploy.lock").open("a") as lock:
        fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        head=git("rev-parse","HEAD")
        stamp=datetime.datetime.now(datetime.timezone.utc).strftime("%Y%m%dT%H%M%SZ")+"-"+str(os.getpid())
        folder=history/stamp
        folder.mkdir()
        result={"head":head,"status":"started"}
        try:
            if args.apply_manifest:
                if args.family:
                    raise RuntimeError("Do not combine family selection and manifest application")
                approved=json.loads(args.apply_manifest.read_text())
                if approved["head"]!=head:
                    raise RuntimeError("Local HEAD changed; generate a new manifest")
                families=list(approved["releases"])
                if not families:
                    raise RuntimeError("No approved releases")
                found=discover(families)
            else:
                found=discover(args.family)
            current_path=STATE/"registry-releases.json"
            configured=json.loads(current_path.read_text())["services"] if current_path.exists() else {}
            active=set(run(sys.executable,"scripts/platform-compact.py","compose","ps","--services","--filter","status=running",capture=True).splitlines())
            releases={}
            skipped={}
            for family,entry in found["candidates"].items():
                sha=entry["sha"]
                if not re.fullmatch(r"[a-z0-9-]+-service",family) or not re.fullmatch(r"[a-f0-9]{40}",sha):
                    raise RuntimeError("Invalid candidate")
                current=configured.get(family,{}).get("image","")
                old=current.split("@",1)[0].rsplit(":",1)[-1]
                if family not in active:
                    skipped[family]="inactive"
                    continue
                if old==sha:
                    skipped[family]="already configured"
                    continue
                if re.fullmatch(r"[a-f0-9]{40}",old) and subprocess.run(["git","merge-base","--is-ancestor",old,sha],cwd=ROOT).returncode:
                    skipped[family]="downgrade or unknown ancestry"
                    continue
                releases[family]=sha
            manifest={"head":head,"releases":releases,"skipped":skipped,"discovery":found}
            save(folder/"manifest.json",manifest)
            print(json.dumps(manifest,indent=2),flush=True)
            print("Manifest:",folder/"manifest.json",flush=True)
            if not args.apply_manifest:
                result["status"]="planned"
                return
            if approved["releases"]!=releases:
                raise RuntimeError("Approved candidates differ from current discovery; regenerate manifest")
            pairs=[family+"="+sha for family,sha in releases.items()]
            run(sys.executable,"scripts/deploy-platform.py","--plan",*pairs)
            run("bash","scripts/backend-migration-preflight.sh",*pairs)
            if git("rev-parse","HEAD")!=head or git("status","--porcelain","--untracked-files=no"):
                raise RuntimeError("Repository changed during preflight")
            run(sys.executable,"scripts/deploy-platform.py","--apply",*pairs)
            result["status"]="success"
        except (Exception,KeyboardInterrupt):
            result["status"]="failed"
            raise
        finally:
            save(folder/"result.json",result)

if __name__=="__main__":
    try:
        main()
    except (Exception,KeyboardInterrupt) as error:
        print("Continuous deployment stopped:",type(error).__name__,str(error),file=sys.stderr)
        sys.exit(1)
