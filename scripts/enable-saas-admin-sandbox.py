#!/usr/bin/env python3
"""Opt-in link between the two Compose projects; no public provider port."""
import fcntl
import json
import os
from pathlib import Path
import re
import subprocess
import sys

ROOT=Path(__file__).resolve().parents[1]
STATE=Path(os.environ.get("BRO_WORLD_COMPACT_STATE","/var/lib/bro-world-compact"))
DEMO=Path("/var/lib/bro-world-saas-sandbox")
NETWORK="bro-world-saas-admin-private"
OVERLAY=STATE/"saas-admin-sandbox.json"
DEMO_OVERLAY=DEMO/"admin-network.json"

def run(*args):
    return subprocess.check_output(args,text=True).strip()

def write(path,value):
    temp=path.with_suffix(".tmp")
    with temp.open("w") as f: json.dump(value,f,indent=2)
    temp.chmod(0o600)
    temp.replace(path)

def main():
    os.umask(0o077)
    os.chdir(ROOT)
    if not (STATE/"ready").is_file() or not (DEMO/"release.json").is_file():
        raise RuntimeError("Deploy compact production and standalone sandbox first")
    with (STATE/"backend-deploy.lock").open("a") as lock,(DEMO/"deploy.lock").open("a") as demo_lock:
        fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        fcntl.flock(demo_lock,fcntl.LOCK_EX|fcntl.LOCK_NB)
        entries=[line.partition("=")[2] for line in (DEMO/"sandbox.env").read_text().splitlines() if line.startswith("SAAS_SANDBOX_SECRET=")]
        if len(entries)!=1 or not re.fullmatch("[a-f0-9]{64}",entries[0]):
            raise RuntimeError("Dedicated sandbox secret invalid")
        secret=entries[0]
        if subprocess.run(["docker","network","inspect",NETWORK],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL).returncode:
            run("docker","network","create","--internal","--label","bro-world.purpose=saas-admin-sandbox",NETWORK)
        info=json.loads(run("docker","network","inspect",NETWORK))[0]
        if not info["Internal"] or info["Driver"]!="bridge" or info.get("Labels",{}).get("bro-world.purpose")!="saas-admin-sandbox":
            raise RuntimeError("Unexpected shared network")
        if any(c["Name"] not in ("bro-world-platform-integration-service-1","bro-world-saas-sandbox-shopware-sandbox-1") for c in info.get("Containers",{}).values()):
            raise RuntimeError("Unexpected network member")
        definition={"external":True,"name":NETWORK}
        write(DEMO_OVERLAY,{"services":{"shopware-sandbox":{"networks":{"sandbox":{},"saas-admin-private":{"aliases":["saas-demo-provider"]}}}},"networks":{"saas-admin-private":definition}})
        # Preserve default platform networking and keep secret limited to API container.
        write(OVERLAY,{"services":{"integration-service":{"environment":{"SAAS_SANDBOX_SECRET":secret},"networks":{"default":{},"saas-admin-private":{}}}},"networks":{"saas-admin-private":definition}})
        demo=["docker","compose","-p","bro-world-saas-sandbox","--env-file",str(DEMO/"sandbox.env"),"-f","compose.saas-sandbox.yaml","-f",str(DEMO/"release.json"),"-f",str(DEMO_OVERLAY),"--profile","dashboard"]
        prod=[sys.executable,"scripts/platform-compact.py","compose"]
        subprocess.run(demo+["config","--quiet"],check=True)
        subprocess.run(prod+["config","--quiet"],check=True)
        subprocess.run(demo+["up","-d","--no-build","--no-deps","--pull","never","--wait","--wait-timeout","120","shopware-sandbox"],check=True)
        subprocess.run(prod+["up","-d","--no-build","--no-deps","--pull","never","--wait","--wait-timeout","180","integration-service"],check=True)
        subprocess.run(prod+["exec","-T","integration-service","php","-r", "if (gethostbyname('saas-demo-provider')==='saas-demo-provider') exit(1); if (!preg_match('/^[a-f0-9]{64}$/D',getenv('SAAS_SANDBOX_SECRET')?:'')) exit(2); if (!@file_get_contents('http://saas-demo-provider:8080/health')) exit(3); echo 'Private sandbox link OK\\n';"],check=True)
        subprocess.run(demo+["stop","dashboard"],check=True)
        print("SUCCESS: native admin sandbox link enabled; standalone dashboard stopped.")

if __name__=="__main__":
    main()
