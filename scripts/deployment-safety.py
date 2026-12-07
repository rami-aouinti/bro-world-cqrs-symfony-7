#!/usr/bin/env python3
"""Conservative resource preflight; no container changes."""
import importlib.util
import json
from pathlib import Path
import sys

def evaluate(metrics):
    memory=metrics["memory"]
    disk=metrics["disk"]
    swap=metrics["swap"]
    checks=[
        ("available_memory",memory["total"]-memory["used"]>=512*1024**2),
        ("available_disk",disk["total"]-disk["used"]>=5*1024**3),
        ("swap_headroom",not swap["total"] or swap["used"]/swap["total"]<0.90),
        ("load_average",metrics["load_1m"]<2*max(1,metrics["cpu_count"] or 1)),
    ]
    return {"allowed":all(ok for _,ok in checks),
            "checks":[{"name":name,"passed":ok} for name,ok in checks]}

def main():
    spec=importlib.util.spec_from_file_location("report",Path(__file__).with_name("production-deployment-report.py"))
    report=importlib.util.module_from_spec(spec)
    spec.loader.exec_module(report)
    result=evaluate(report.host_metrics())
    print(json.dumps(result,indent=2))
    return 0 if result["allowed"] else 1

if __name__=="__main__":
    try:
        sys.exit(main())
    except Exception as error:
        print("Resource preflight unavailable:",type(error).__name__,file=sys.stderr)
        sys.exit(2)
