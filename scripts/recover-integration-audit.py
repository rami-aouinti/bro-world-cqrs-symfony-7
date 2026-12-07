#!/usr/bin/env python3
"""Repair published legacy Integration audit outbox IDs; dry run by default."""
import argparse
import datetime as dt
import json
import os
from pathlib import Path
import re
import subprocess
import uuid

CONTAINER = "bro-world-platform-mysql-shared-1"

def mysql(sql):
    return subprocess.run(
        ["docker", "exec", "-i", CONTAINER, "sh", "-ec",
         'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot --batch --skip-column-names --raw'],
        input=sql, text=True, capture_output=True, check=True
    ).stdout

def literal(value):
    return "CONVERT(UNHEX('" + str(value).encode().hex() + "') USING utf8mb4)"

def plan():
    rows = mysql("""SELECT JSON_OBJECT(
      'old_id',o.event_id,'record_id',o.record_id,'version',o.version,
      'status',o.status,'created_at',CAST(o.created_at AS CHAR),
      'published_at',CAST(o.published_at AS CHAR),'attempts',o.attempts,
      'available_at',CAST(o.available_at AS CHAR),'last_error',o.last_error,
      'audit_id',a.event_id)
      FROM integration_db.enterprise_outbox o
      LEFT JOIN cart_db.enterprise_audit_history a
      ON a.service='integration' AND a.record_id=o.record_id AND a.version=o.version
      WHERE SUBSTRING(o.event_id,15,1)='4' ORDER BY o.record_id,o.version;""")
    candidates = []
    skipped = 0
    for line in rows.splitlines():
        row = json.loads(line)
        if row["audit_id"] is not None:
            skipped += 1
            continue
        if uuid.UUID(row["old_id"]).version != 4 or str(uuid.UUID(row["record_id"])) != row["record_id"]:
            raise ValueError("Invalid UUID in source")
        if row["version"] < 1 or not re.fullmatch(r"[a-z_]{1,32}", row["status"]):
            raise ValueError("Invalid source event")
        if not row["published_at"]:
            raise ValueError("Unpublished legacy event; investigate separately")
        dt.datetime.strptime(row["created_at"], "%Y-%m-%d %H:%M:%S")
        row["new_id"] = str(uuid.uuid5(uuid.NAMESPACE_URL,
            f"bro-world:enterprise:integration:{row['record_id']}:{row['version']}"))
        candidates.append(row)
    return candidates, skipped

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--apply", action="store_true")
    parser.add_argument("--expected-count", type=int)
    args = parser.parse_args()
    rows, skipped = plan()
    print(f"Candidates: {len(rows)}; legacy rows already audited (preserved): {skipped}")
    for row in rows:
        print(row["record_id"], row["version"], row["old_id"], "->", row["new_id"])
    if not args.apply:
        print("Dry run: no changes.")
        return
    if args.expected_count != len(rows) or not rows:
        raise SystemExit("Expected count mismatch or no candidates; no changes.")
    os.umask(0o077)
    backup = Path("/root/backups")
    backup.mkdir(mode=0o700, exist_ok=True)
    path = backup / ("integration-audit-recovery-" + dt.datetime.now(dt.timezone.utc).strftime("%Y%m%dT%H%M%S%fZ") + ".json")
    with path.open("x") as stream:
        json.dump(rows, stream, indent=2)
        stream.flush()
        os.fsync(stream.fileno())
    print("Recovery mapping:", path, flush=True)
    sql = ["CREATE TEMPORARY TABLE integration_db.recovery_guard (id INT PRIMARY KEY);",
           "INSERT INTO integration_db.recovery_guard VALUES (1);",
           "START TRANSACTION;"]
    for row in rows:
        old, new, record, status, created, published = map(literal, [
            row["old_id"],row["new_id"],row["record_id"],row["status"],row["created_at"],row["published_at"]])
        version = int(row["version"])
        # Duplicate guard key aborts the mysql batch (no --force); disconnect rolls back.
        sql.append(f"""UPDATE integration_db.enterprise_outbox o
          SET o.event_id={new},o.published_at=NULL,o.available_at=UTC_TIMESTAMP(),o.last_error=NULL
          WHERE o.event_id={old} AND o.record_id={record} AND o.version={version}
          AND o.status={status} AND o.created_at={created} AND o.published_at={published}
          AND NOT EXISTS (SELECT 1 FROM cart_db.enterprise_audit_history a
             WHERE a.event_id IN ({old},{new}) OR
             (a.service='integration' AND a.record_id={record} AND a.version={version}))
          AND NOT EXISTS (SELECT 1 FROM cart_db.enterprise_inbox i WHERE i.event_id IN ({old},{new}));""")
        sql.append("INSERT INTO integration_db.recovery_guard SELECT 1 WHERE ROW_COUNT() <> 1;")
    sql.append("COMMIT;")
    try:
        mysql("\n".join(sql))
    except subprocess.CalledProcessError as exc:
        raise SystemExit("Recovery failed or commit result uncertain; inspect source and audit before retry. " + exc.stderr) from exc
    print(f"Requeued {len(rows)} canonical outbox events. Verify audit before touching DLQ.")

if __name__ == "__main__":
    main()
