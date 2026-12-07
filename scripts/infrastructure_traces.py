"""Bounded, allowlisted trace observations from structured Docker logs."""
import datetime as dt
import json
import math
import re
import subprocess
import uuid
import time

OPERATION = re.compile(r"[A-Za-z0-9_\\\\.:-]{1,200}\Z")

def parse_observation(line, service):
    try:
        # Docker may prefix timestamp or process output; accept JSON only.
        row=json.loads(line)
        if row.get("message")!="BW trace observation":
            return None
        c=row["context"]
        ident=str(uuid.UUID(c["correlation_id"]))
        kind=c["kind"]
        operation=c["operation"]
        duration=float(c["duration_ms"])
        timestamp=dt.datetime.fromisoformat(row["datetime"].replace("Z","+00:00"))
        if (kind not in ("http","cqrs","consumer","outbox") or not isinstance(operation,str) or
            not OPERATION.fullmatch(operation) or not math.isfinite(duration) or duration<0 or
            type(c["success"]) is not bool or timestamp.tzinfo is None):
            return None
        result = {"correlation_id":ident,"service":service,"kind":kind,
                "operation":operation,"duration_ms":round(duration,3),
                "success":c["success"],"timestamp":timestamp.isoformat()}
        if kind=="consumer":
            attempt=c.get("attempt")
            origin=c.get("correlation_origin")
            retry=c.get("retry")
            if type(attempt) is not int or not 1<=attempt<=100000 or origin not in ("local","propagated","event_id") or type(retry) is not bool:
                return None
            result.update(attempt=attempt,correlation_origin=origin,retry=retry)
        if kind=="outbox":
            result["correlation_origin"]="event_id"
        return result
    except (ValueError,TypeError,KeyError,AttributeError,OverflowError):
        return None

def collect(containers, limit=500):
    rows=[]
    candidates=[c for c in containers if c.get("running") and (c.get("service","").endswith("-service") or re.search(r"-(worker|consumer|outbox|relay)(?:-|$)",c.get("service",""))) and c.get("name")]
    candidates=sorted(candidates,key=lambda c:(not c["service"].endswith("-service"),c["name"]))
    # Rotate through workers rather than permanently excluding later names.
    if len(candidates)>30:
        offset=int(dt.datetime.now(dt.timezone.utc).timestamp()//60)%len(candidates)
        candidates=candidates[offset:]+candidates[:offset]
    failed=0
    attempted=0
    deadline=time.monotonic()+15
    tail_limited=False
    for c in candidates[:30]:
        remaining=deadline-time.monotonic()
        if remaining<=0:
            break
        attempted+=1
        try:
            p=subprocess.run(["docker","logs","--since","10m","--tail","200",c["name"]],
                capture_output=True,text=True,errors="replace",timeout=min(3,remaining))
            if p.returncode:
                failed+=1
                continue
            lines=(p.stdout+"\n"+p.stderr).splitlines()
            tail_limited=tail_limited or len(lines)>=200
            for line in lines:
                item=parse_observation(line,c["service"])
                if item:
                    rows.append(item)
        except (OSError,subprocess.SubprocessError):
            failed+=1
    rows.sort(key=lambda r:dt.datetime.fromisoformat(r["timestamp"]),reverse=True)
    return {"available":bool(candidates) and failed<attempted,
            "partial":failed>0 or attempted<len(candidates) or len(rows)>limit or tail_limited,
            "eligible_containers":len(candidates),"sampled_containers":attempted-failed,
            "window_minutes":10,"observations":rows[:limit]}
