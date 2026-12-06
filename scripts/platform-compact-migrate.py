#!/usr/bin/env python3
"""Offline migration to mysql-shared; run during an explicit maintenance window."""
import hashlib
import json
import os
from pathlib import Path
import re
import runpy
import subprocess
import shutil
import sys

module = runpy.run_path(str(Path(__file__).with_name("platform-compact.py")))
compose, model = module["compose"], module["model"]
STATE = module["STATE"]
MANIFEST = STATE / "migration.json"
PROJECT = "bro-world-platform"

def run(args, **kw):
    return subprocess.run(args, check=True, **kw)

def output(args):
    return subprocess.check_output(args, text=True)

def active():
    ids = output(["docker", "ps", "-q", "--filter", "label=com.docker.compose.project=" + PROJECT]).split()
    result = {}
    if not ids:
        return result
    for c in json.loads(output(["docker", "inspect", *ids])):
        labels = c["Config"]["Labels"]
        n = labels["com.docker.compose.service"]
        if labels.get("com.docker.compose.oneoff", "").lower() == "true" or n in result:
            raise RuntimeError("Stop one-off or scaled services before migration")
        result[n] = c
    return result

def env(c):
    return dict(x.split("=", 1) for x in c["Config"]["Env"] if "=" in x)

def sqlcmd(cid, command):
    return ["docker", "exec", "-i", cid, "sh", "-ec",
            'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; exec ' + command]

def mysql(cid, sql, sensitive=False):
    try:
        return run(sqlcmd(cid, "mysql -uroot --batch --skip-column-names"),
                   input=sql, text=True, stdout=subprocess.PIPE,
                   stderr=subprocess.PIPE if sensitive else None).stdout
    except subprocess.CalledProcessError:
        if sensitive:
            raise RuntimeError("SQL credential provisioning failed; inspect securely") from None
        raise

def quote(value):
    return "'" + value.replace("'", "''") + "'"

def ident(value):
    if not re.fullmatch(r"[a-zA-Z0-9_]+", value):
        raise RuntimeError("Unsupported SQL identifier")
    return value

def tables(cid, db):
    return mysql(cid, "SELECT TABLE_NAME,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=" +
                 quote(db) + " ORDER BY TABLE_NAME;")

def counts(cid, db, manifest):
    queries = []
    for line in manifest.splitlines():
        table, kind = line.split("\t", 1)
        if kind == "BASE TABLE":
            ident(table)
            queries.append("SELECT COUNT(*) FROM " + chr(96) + db + chr(96) + "." +
                           chr(96) + table + chr(96) + ";")
    return mysql(cid, "\n".join(queries)) if queries else ""

def digest(path):
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()

def save(data):
    tmp = MANIFEST.with_suffix(".tmp")
    with tmp.open("w") as f:
        json.dump(data, f, indent=2)
        f.flush()
        os.fsync(f.fileno())
    os.replace(tmp, MANIFEST)

def load():
    return json.loads(MANIFEST.read_text())

def migrate(check_only=False):
    if MANIFEST.exists() or (STATE / "ready").exists():
        raise RuntimeError("Existing migration state; inspect before retrying")
    old, new = model(), model(True)
    names = sorted(n for n, s in old["services"].items()
                   if n.startswith("mysql-") and s.get("image", "").startswith("mysql:"))
    running = active()
    if not names or not set(names).issubset(running) or set(running) - set(old["services"]):
        missing = sorted(set(names) - set(running))
        unknown = sorted(set(running) - set(old["services"]))
        print("Missing MySQL services:", ", ".join(missing) or "none")
        print("Unknown active services:", ", ".join(unknown) or "none")
        raise RuntimeError("Preflight blocked: resolve the listed services before migration")
    if check_only:
        print("Service inventory OK:", len(names), "MySQL services")
        return
    if PROJECT + "_mysql-shared-data" in output(["docker", "volume", "ls", "-q"]).splitlines():
        raise RuntimeError("Shared volume already exists; refusing to overwrite")
    sources = {}
    estimated_bytes = 0
    for n in names:
        e = env(running[n])
        db, user, password = ident(e["MYSQL_DATABASE"]), ident(e["MYSQL_USER"]), e["MYSQL_PASSWORD"]
        if not password or "\n" in password or "\r" in password or not e.get("MYSQL_ROOT_PASSWORD"):
            raise RuntimeError("Unsupported or missing credentials: " + n)
        for service in new["services"].values():
            v = service.get("environment", {})
            if v.get("DATABASE_NAME") == db and v.get("DATABASE_HOST") == "mysql-shared":
                if v.get("DATABASE_USER") != user or v.get("DATABASE_PASSWORD") != password:
                    raise RuntimeError("Application credential mismatch: " + n)
        cid = running[n]["Id"]
        if int(mysql(cid, "SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA=" + quote(db) + ";").strip()):
            raise RuntimeError("Scheduled MySQL events require manual maintenance planning: " + db)
        estimated_bytes += int(mysql(cid, "SELECT COALESCE(SUM(DATA_LENGTH+INDEX_LENGTH),0) FROM information_schema.TABLES WHERE TABLE_SCHEMA=" + quote(db) + ";").strip())
        sources[n] = (db, user, password)
    if len({v[0] for v in sources.values()}) != len(names) or len({v[1] for v in sources.values()}) != len(names):
        raise RuntimeError("Duplicate database or application user")
    # Conservative disk headroom for logical dumps and restored data, not a guarantee.
    docker_root = Path(output(["docker", "info", "--format", "{{.DockerRootDir}}"]).strip())
    if shutil.disk_usage(STATE).free < estimated_bytes * 2 + 1024**3 or shutil.disk_usage(docker_root).free < estimated_bytes * 2 + 1024**3:
        raise RuntimeError("Insufficient estimated free disk space for backup and restore")
    apps = sorted(set(running) - set(names))
    data = {"phase": "stopping", "active": sorted(running), "applications": apps, "backups": {}}
    backup = STATE / "backups"
    backup.mkdir(mode=0o700, exist_ok=False)
    save(data)
    run(compose() + ["stop", "-t", "60", *apps])
    if set(active()) != set(names):
        raise RuntimeError("Unexpected running services after stop")
    data["phase"] = "backup"
    save(data)
    for n in names:
        db, _, _ = sources[n]
        cid = running[n]["Id"]
        path = backup / (db + ".sql")
        before = tables(cid, db)
        before_counts = counts(cid, db, before)
        with path.open("xb") as f:
            run(sqlcmd(cid, "mysqldump -uroot --single-transaction --quick --routines --events --triggers --hex-blob --no-tablespaces --set-gtid-purged=OFF --databases " + db), stdout=f)
            f.flush()
            os.fsync(f.fileno())
        if path.stat().st_size == 0:
            raise RuntimeError("Empty backup: " + db)
        data["backups"][n] = {"database": db, "sha256": digest(path), "tables": before, "row_counts": before_counts}
        save(data)
        run(compose() + ["stop", "-t", "60", n])
        print("Backed up and stopped", n, flush=True)
    data["phase"] = "restore"
    save(data)
    run(compose(True) + ["up", "-d", "--no-deps", "--no-build", "--wait", "--wait-timeout", "300", "mysql-shared"])
    target = active()["mysql-shared"]["Id"]
    for n in names:
        db, user, password = sources[n]
        record = data["backups"][n]
        path = backup / (db + ".sql")
        if digest(path) != record["sha256"]:
            raise RuntimeError("Backup checksum mismatch")
        # SQL quoting with NO_BACKSLASH_ESCAPES, and exact database grant pattern.
        grant_db = db.replace("_", r"\_")
        mysql(target, "SET SESSION sql_mode='NO_BACKSLASH_ESCAPES'; CREATE USER " +
              quote(user) + "@'%' IDENTIFIED BY " + quote(password) + "; GRANT ALL PRIVILEGES ON " +
              chr(96) + grant_db + chr(96) + ".* TO " + quote(user) + "@'%';", sensitive=True)
        with path.open("rb") as f:
            run(sqlcmd(target, "mysql -uroot"), stdin=f)
        if tables(target, db) != record["tables"]:
            raise RuntimeError("Table manifest mismatch: " + db)
        if counts(target, db, record["tables"]) != record["row_counts"]:
            raise RuntimeError("Row count mismatch: " + db)
        query = "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME IN (" + ",".join(
            quote(v[0]) for v in sources.values()) + ") ORDER BY SCHEMA_NAME;"
        visible = run(["docker", "exec", "-i", target, "sh", "-ec",
             'IFS= read -r MYSQL_PWD; export MYSQL_PWD; exec mysql -h127.0.0.1 -u"$1" "$2" -Nse "$3"',
             "sh", user, db, query], input=password + "\n", text=True, stdout=subprocess.PIPE).stdout
        if visible.splitlines() != [db]:
            raise RuntimeError("Application user isolation mismatch: " + user)
        print("Restored and verified", db, flush=True)
    data["phase"] = "restored"
    save(data)
    print("Restore complete; applications remain stopped. Review backups before start.")

def start():
    data = load()
    if data["phase"] != "restored" or set(active()) != {"mysql-shared"}:
        raise RuntimeError("Restore is not ready")
    # Once any application starts, old data may be stale.
    data["phase"] = "writes_possible"
    save(data)
    (STATE / "ready").touch(mode=0o600)
    run(compose(True) + ["up", "-d", "--no-build", "--wait", "--wait-timeout", "600", *data["applications"]])

def rollback():
    data = load()
    if data["phase"] in ("writes_possible", "rolled_back"):
        raise RuntimeError("Rollback blocked: reconcile any new writes manually")
    if "mysql-shared" in active():
        run(compose(True) + ["stop", "-t", "60", "mysql-shared"])
    run(compose() + ["up", "-d", "--no-build", "--wait", "--wait-timeout", "600", *data["active"]])
    data["phase"] = "rolled_back"
    save(data)

if __name__ == "__main__":
    os.umask(0o077)
    try:
        if sys.argv[1:] == ["migrate", "--maintenance-confirmed"]:
            migrate()
        elif sys.argv[1:] == ["preflight"]:
            migrate(check_only=True)
        elif sys.argv[1:] == ["start"]:
            start()
        elif sys.argv[1:] == ["rollback"]:
            rollback()
        else:
            raise RuntimeError("Usage: platform-compact-migrate.py preflight | migrate --maintenance-confirmed | start | rollback")
    except (RuntimeError, OSError, subprocess.CalledProcessError) as e:
        print("Migration operation failed:", type(e).__name__, file=sys.stderr)
        if isinstance(e, RuntimeError):
            print(str(e), file=sys.stderr)
        sys.exit(1)
