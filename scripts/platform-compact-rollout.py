#!/usr/bin/env python3
"""Sequential rollout of running compact outbox workers, without rebuilding."""
import argparse
import fcntl
import json
import os
from pathlib import Path
import runpy
import subprocess
import time

module = runpy.run_path(str(Path(__file__).with_name("platform-compact.py")))
state = module["STATE"]
compose = module["compose"]
model = module["model"]

def run():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--apply", action="store_true")
    parser.add_argument("--observe", type=int, default=10)
    parser.add_argument("services", nargs="*")
    args = parser.parse_args()
    if args.observe < 5:
        parser.error("Observation must be at least five seconds")
    if not (state / "ready").exists():
        raise RuntimeError("Compact migration not ready")
    valid = {name for name in model(True)["services"] if name.endswith("-outbox")}
    services = args.services or sorted(valid)
    if not services or set(services) - valid or len(set(services)) != len(services):
        raise RuntimeError("Specify unique compact outbox services")
    dc = compose(True)
    def inspect(name):
        ids = subprocess.check_output(dc + ["ps", "-q", name], text=True).split()
        if len(ids) != 1:
            raise RuntimeError("Expected one running container: " + name)
        data = json.loads(subprocess.check_output(["docker", "inspect", ids[0]]))[0]
        if data["State"]["Status"] != "running":
            raise RuntimeError("Container is not running: " + name)
        return data
    print("Sequential restart plan:", ", ".join(services), flush=True)
    if not args.apply:
        return
    with (state / "rollout.lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        for name in services:
            inspect(name)
        for name in services:
            print("Restarting", name, flush=True)
            before = inspect(name)
            subprocess.run(dc + ["restart", "-t", "60", name], check=True)
            after = inspect(name)
            if after["State"]["StartedAt"] == before["State"]["StartedAt"]:
                raise RuntimeError("Restart not observed: " + name)
            time.sleep(args.observe)
            checked = inspect(name)
            if (checked["State"]["StartedAt"] != after["State"]["StartedAt"]
                    or checked["RestartCount"] != after["RestartCount"]
                    or checked["State"].get("OOMKilled")
                    or checked["State"].get("Health", {}).get("Status") == "unhealthy"):
                raise RuntimeError("Worker unstable: " + name)
            print("Running:", name, flush=True)

if __name__ == "__main__":
    os.umask(0o077)
    try:
        run()
    except (RuntimeError, OSError, subprocess.SubprocessError) as exc:
        print("Rollout stopped:", exc, flush=True)
        raise SystemExit(1)
