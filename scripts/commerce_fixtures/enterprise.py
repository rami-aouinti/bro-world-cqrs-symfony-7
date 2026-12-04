"""Seed only supported enterprise demo APIs; no direct database writes."""
import argparse
import fcntl
import hashlib
import json
import os
import signal
import sys
import uuid
from pathlib import Path
from urllib.parse import urlencode

from identity import API, local_client, local_key, request
from business import seed_business

PROBES = ("cart", "marketing", "procurement", "loyalty", "recommendation", "support", "fraud")
PAGES = (
    ("about", "company", "About Bro World", "A fictional commerce platform for technical demonstrations."),
    ("delivery", "service", "Delivery information", "Explore simulated shipping and tracking. No real goods are shipped."),
    ("returns", "service", "Returns and refunds", "Explore the simulated return and refund workflow."),
    ("help", "service", "Demo help centre", "Use a fictional customer account to explore the platform."),
    ("catalog", "company", "Discover our catalogue", "Explore sample products imported for demonstration."),
    ("roadmap", "company", "Demo roadmap", "A draft describing future platform improvements."),
)

def fixture_id(kind, number):
    return str(uuid.uuid5(uuid.NAMESPACE_URL, f"bro-world:enterprise-fixture:{kind}:{number}"))

def page_payload(index, entry):
    slug, category, title, description = entry
    return {"slug": "demo-" + slug, "category": category, "title": title,
            "description": description, "position": 100 + index, "published": index < 5}

def seed(args, key):
    report = {"probes": {}, "pages_created": 0, "pages_preserved": 0,
              "notifications_verified": 0, "configuration_read": False}
    with local_client(key) as (master, credentials, operator):
        request("GET", API + "/configuration/admin/shop", token=operator)
        report["configuration_read"] = True
        if args.business:
            report["business"] = seed_business(args.business, master, operator)
        for service in PROBES:
            request("GET", f"http://{service}-service:8080/health/ready")
            for number in range(1, args.probes + 1):
                identity = fixture_id(service, number)
                url = f"{API}/{service}/admin/probes/{identity}"
                row = request("GET", url, token=operator, missing=True)
                if row is None:
                    request("PUT", url, token=operator)
                    row = request("GET", url, token=operator)
                if row["id"] != identity:
                    raise RuntimeError("Probe verification failed: " + service)
            report["probes"][service] = args.probes
            print(f"{service}: {args.probes} probes verified", flush=True)
        for index, entry in enumerate(PAGES):
            payload = page_payload(index, entry)
            url = API + "/blog/admin/pages"
            existing = request("GET", url + "?" + urlencode({"q": payload["slug"]}), token=operator)
            if any(row.get("slug") == payload["slug"] for row in existing["items"]):
                report["pages_preserved"] += 1
            else:
                if existing["total"] > len(existing["items"]):
                    raise RuntimeError("Ambiguous page search; refusing duplicate creation")
                request("POST", url, payload, operator)
                report["pages_created"] += 1
        # The admin-only API requires the temporary operator. Its subject changes
        # on each run, so verify prior deterministic jobs using a read-only snapshot.
        existing_jobs = dict(line.rstrip("\n").split("\t") for line in sys.stdin if line.strip())
        for number in range(1, args.notifications + 1):
            identity = fixture_id("email", number)
            payload = {"recipient": f"bw-fixture-{number:05d}@example.invalid",
                       "subject": "Bro World demo notification", "body": "Fictional test email. No action required."}
            expected = hashlib.sha256(("email" + json.dumps(payload, separators=(",", ":"))).encode()).hexdigest()
            if identity in existing_jobs:
                if existing_jobs[identity] != expected:
                    raise RuntimeError("Existing notification fixture has different payload")
            else:
                url = f"{API}/notifications/{identity}"
                request("PUT", url, {"channel": "email", **payload}, operator)
                row = request("GET", url, token=operator)
                if row["id"] != identity:
                    raise RuntimeError("Notification verification failed")
            report["notifications_verified"] += 1
    print(json.dumps(report, indent=2))

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--apply", action="store_true")
    parser.add_argument("--probes", type=int, default=5)
    parser.add_argument("--notifications", type=int, default=0)
    parser.add_argument("--business", type=int, default=0, help="Business records per service, using existing fixture customers")
    args = parser.parse_args()
    if not 0 <= args.business <= 20:
        parser.error("Use 0–20 business records per service.")
    if not 1 <= args.probes <= 30 or not 0 <= args.notifications <= 20:
        parser.error("Use 1–30 probes and 0–20 notifications.")
    if not args.apply:
        print(json.dumps({"mode": "dry-run", "probes": {s: args.probes for s in PROBES},
                          "pages": [page_payload(i, p)["slug"] for i, p in enumerate(PAGES)],
                          "notifications": args.notifications, "business_per_service": args.business, "configuration": "read-only"}, indent=2))
        return
    if args.notifications and os.environ.get("ENTERPRISE_MAILPIT_CONFIRMED") != "1":
        raise RuntimeError("Notifications require confirmed Mailpit SMTP.")
    os.umask(0o077)
    directory = Path("/data")
    with (directory / "seed.lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        seed(args, local_key(directory))

if __name__ == "__main__":
    signal.signal(signal.SIGTERM, lambda signum, frame: sys.exit(128 + signum))
    try:
        main()
    except (RuntimeError, ValueError, OSError) as exc:
        sys.exit(f"Enterprise fixtures stopped: {exc}")
