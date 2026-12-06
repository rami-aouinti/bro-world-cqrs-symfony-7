#!/usr/bin/env python3
"""Read-only image audit; explicitly adopt verified running GHCR releases."""
import argparse
import fcntl
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import importlib.util

ROOT=Path(__file__).resolve().parents[1]
STATE=Path(os.environ.get("BRO_WORLD_COMPACT_STATE","/var/lib/bro-world-compact"))
PREFIX="ghcr.io/rami-aouinti/bro-world-cqrs-symfony-7-"

def run(*args):
    return subprocess.check_output(args,text=True,cwd=ROOT).strip()

def inspect(ref,image=False):
    return json.loads(run("docker",*(["image"] if image else []),"inspect",ref))[0]

def save(path,data):
    temp=path.with_suffix(".tmp")
    temp.write_text(json.dumps(data,indent=2)+"\n")
    temp.chmod(0o600)
    temp.replace(path)

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--adopt",action="store_true",help="persist verified currently running GHCR references; no container changes")
    args=parser.parse_args()
    os.umask(0o077)
    if not (STATE/"ready").is_file():
        raise RuntimeError("Compact production state not ready")
    spec=importlib.util.spec_from_file_location("planner",ROOT/"scripts/backend-registry-plan.py")
    planner=importlib.util.module_from_spec(spec)
    spec.loader.exec_module(planner)
    groups=planner.families((ROOT/"compose.microservices.yaml").read_text())
    groups.update({"shop":["shop"],"admin":["admin"]})
    paths=[STATE/"registry-releases.json",STATE/"frontend-releases.json"]
    with (STATE/"backend-deploy.lock").open("a") as lock, (STATE/"frontend-deploy.lock").open("a") as frontend_lock:
        fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        fcntl.flock(frontend_lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        configs=[json.loads(p.read_text()) if p.exists() else {"services":{}} for p in paths]
        ids=run("docker","ps","-q","--filter","label=com.docker.compose.project=bro-world-platform").splitlines()
        running={}
        for cid in ids:
            info=inspect(cid)
            name=info["Config"]["Labels"]["com.docker.compose.service"]
            if name in running:
                raise RuntimeError("Multiple running replicas: "+name)
            running[name]=info
        report=[]
        problems=0
        for family,members in sorted(groups.items()):
            active={n:running[n] for n in members if n in running}
            if not active:
                continue
            reasons=[]
            index=int(family in ("shop","admin"))
            configured=configs[index]["services"]
            if family not in active:
                reasons.append("API not running")
            if len({v["Image"] for v in active.values()})!=1:
                reasons.append("mixed running image IDs")
            pinned=None
            revision=None
            if not reasons:
                try:
                    image=inspect(next(iter(active.values()))["Image"],True)
                    revision=(image["Config"].get("Labels") or {}).get("org.opencontainers.image.revision","")
                    repo=PREFIX+family
                    if not re.fullmatch(r"[a-f0-9]{40}",revision):
                        raise RuntimeError("invalid OCI revision")
                    digests=[d for d in image.get("RepoDigests",[]) if d.startswith(repo+"@sha256:")]
                    if len(digests)!=1:
                        raise RuntimeError("missing or ambiguous registry digest")
                    pinned=repo+":"+revision+"@"+digests[0].split("@",1)[1]
                    if inspect(pinned,True)["Id"]!=image["Id"]:
                        raise RuntimeError("digest image mismatch")
                    for n,v in active.items():
                        expected=configured.get(n,{}).get("image")
                        if expected and inspect(expected,True)["Id"]!=v["Image"]:
                            raise RuntimeError("configured image differs: "+n)
                        if v["State"].get("Health",{}).get("Status","healthy")!="healthy":
                            raise RuntimeError("unhealthy: "+n)
                    if not index:
                        for n in members:
                            expected=configured.get(n,{}).get("image")
                            if not expected or expected.split("@",1)[0]!=pinned.split("@",1)[0]:
                                raise RuntimeError("backend release configuration differs: "+n)
                except (RuntimeError,subprocess.CalledProcessError,KeyError) as error:
                    reasons.append(str(error))
            if reasons:
                problems+=1
            elif args.adopt:
                for n in members:
                    configured[n]={"image":pinned}
            report.append({"family":family,"active":len(active),"revision":revision,"pinned":pinned,"problems":reasons})
        print(json.dumps({"families":report,"problem_families":problems,"adopt_requested":args.adopt},indent=2))
        if problems:
            raise RuntimeError("Image audit failed; no configuration adopted")
        if args.adopt:
            if not all(n in running for n in ("shop","admin")):
                raise RuntimeError("Both frontends must be running")
            for path,config in zip(paths,configs):
                save(path,config)
            print("Verified digest overlays persisted. No containers changed.")

if __name__=="__main__":
    try:
        main()
    except Exception as error:
        print("Image audit stopped:",str(error),file=sys.stderr)
        sys.exit(1)
