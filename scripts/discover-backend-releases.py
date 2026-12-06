#!/usr/bin/env python3
"""Read GitHub Actions metadata; never pull or deploy containers."""
import argparse
import importlib.util
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
REPO = "rami-aouinti/bro-world-cqrs-symfony-7"
API = "https://api.github.com/repos/"+REPO
GATE = "05e828b9d120b38c982232119d7be6c9f8847c0c"

def git(*args):
    return subprocess.check_output(["git",*args],cwd=ROOT,text=True).strip()

def ancestor(a,b):
    return subprocess.run(["git","merge-base","--is-ancestor",a,b],cwd=ROOT).returncode == 0

def api(path):
    headers = {"Accept":"application/vnd.github+json","User-Agent":"bro-world-release-discovery","X-GitHub-Api-Version":"2022-11-28"}
    token = os.environ.get("GH_TOKEN") or os.environ.get("GITHUB_TOKEN")
    if token:
        headers["Authorization"] = "Bearer "+token
    with urllib.request.urlopen(urllib.request.Request(API+path,headers=headers),timeout=30) as response:
        return json.load(response)

def load(name, filename):
    spec = importlib.util.spec_from_file_location(name,ROOT/"scripts"/filename)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--limit",type=int,default=10,help="number of recent completed workflow runs to inspect (1-30)")
    parser.add_argument("--family",action="append",default=[])
    args=parser.parse_args()
    if not 1<=args.limit<=30:
        parser.error("limit must be between 1 and 30")
    planner=load("planner","backend-registry-plan.py")
    deploy=load("deploy","deploy-platform.py")
    groups=planner.families((ROOT/"compose.microservices.yaml").read_text())
    selected=set(args.family or groups)
    if selected-set(groups):
        parser.error("unknown family: "+", ".join(sorted(selected-set(groups))))
    selected.discard("feed-import-service")
    candidates={}
    runs=api("/actions/workflows/microservices-images.yml/runs?branch=main&status=completed&per_page="+str(args.limit))["workflow_runs"]
    for run in runs:
        sha=run["head_sha"]
        if not re.fullmatch(r"[a-f0-9]{40}",sha) or run.get("head_branch")!="main":
            continue
        if not ancestor(GATE,sha) or not ancestor(sha,"HEAD"):
            continue
        jobs=api("/actions/runs/"+str(run["id"])+"/attempts/"+str(run["run_attempt"])+"/jobs?per_page=100")["jobs"]
        for job in jobs:
            match=re.match(r"publish \(([a-z0-9-]+),",job["name"])
            if not match or job["conclusion"]!="success":
                continue
            family=match.group(1)
            if family not in selected or family in candidates:
                continue
            if not any(step["name"]=="Symfony PHPUnit quality gate" and step["conclusion"]=="success" for step in job.get("steps",[])):
                continue
            if deploy.changed(family,sha):
                continue
            candidates[family]={"sha":sha,"run_id":run["id"],"job_id":job["id"],"release":family+"="+sha}
        if selected <= candidates.keys():
            break
    print(json.dumps({"candidates":candidates,"not_found":sorted(selected-candidates.keys()),"excluded":["feed-import-service"],"note":"Bounded discovery only; preflight and approval required before deployment."},indent=2))

if __name__=="__main__":
    try:
        main()
    except Exception as error:
        print("Discovery failed:",type(error).__name__,file=sys.stderr)
        sys.exit(1)
