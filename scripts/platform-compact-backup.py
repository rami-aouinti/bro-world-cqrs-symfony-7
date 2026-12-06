#!/usr/bin/env python3
"""Online transactional backup of business schemas on compact MySQL."""
import argparse
import datetime
import fcntl
import gzip
import hashlib
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys
import tempfile

ROOT = Path(os.environ.get("BRO_WORLD_BACKUP_DIR", "/var/lib/bro-world-compact/daily-backups"))
CONTAINER = "bro-world-platform-mysql-shared-1"
STATE = Path(os.environ.get("BRO_WORLD_COMPACT_STATE", "/var/lib/bro-world-compact"))

def cmd(command):
    return ["docker", "exec", CONTAINER, "sh", "-ec",
            'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; exec ' + command]

def query(sql):
    return subprocess.check_output(cmd("mysql -uroot -N -B -e " + "'" + sql.replace("'", "'\"'\"'") + "'"), text=True)

def checksum(path):
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()

def verify(folder):
    manifest = json.loads((folder / "manifest.json").read_text())
    path = folder / "business.sql.gz"
    if checksum(path) != manifest["sha256"]:
        raise RuntimeError("Backup checksum mismatch")
    with gzip.open(path, "rb") as f:
        while f.read(1024 * 1024):
            pass
    print("Verified", folder.name)

def backup(retention):
    if not (STATE / "ready").exists():
        raise RuntimeError("Compact migration has not been activated")
    ROOT.mkdir(mode=0o700, parents=True, exist_ok=True)
    with (ROOT / ".lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        schemas = query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME NOT IN ('mysql','sys','performance_schema','information_schema') ORDER BY SCHEMA_NAME").splitlines()
        if not schemas or any(not re.fullmatch(r"[a-zA-Z0-9_]+", s) for s in schemas):
            raise RuntimeError("Unexpected schema names")
        migration = json.loads((STATE / "migration.json").read_text())
        expected = {v["database"] for v in migration["backups"].values()}
        if not expected.issubset(schemas):
            raise RuntimeError("Missing migrated business schemas")
        non_innodb = query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA NOT IN ('mysql','sys','performance_schema','information_schema') AND TABLE_TYPE='BASE TABLE' AND ENGINE <> 'InnoDB'").strip()
        if non_innodb != "0":
            raise RuntimeError("Non-InnoDB tables require a separate consistency plan")
        now = datetime.datetime.now(datetime.timezone.utc)
        stamp = now.strftime("%Y%m%dT%H%M%SZ")
        final = ROOT / stamp
        if final.exists():
            raise RuntimeError("Backup destination already exists")
        with tempfile.TemporaryDirectory(prefix=".partial-", dir=ROOT) as temp:
            folder = Path(temp)
            dest = folder / "business.sql.gz"
            command = "mysqldump -uroot --single-transaction --quick --routines --events --triggers --hex-blob --no-tablespaces --set-gtid-purged=OFF --databases " + " ".join(schemas)
            with subprocess.Popen(cmd(command), stdout=subprocess.PIPE) as process:
                try:
                    with gzip.open(dest, "wb", compresslevel=3) as f:
                        shutil.copyfileobj(process.stdout, f)
                finally:
                    process.stdout.close()
                if process.wait():
                    raise RuntimeError("mysqldump failed")
            manifest = {"created_at": now.isoformat(), "schemas": schemas, "sha256": checksum(dest), "bytes": dest.stat().st_size}
            (folder / "manifest.json").write_text(json.dumps(manifest, indent=2) + "\n")
            verify(folder)
            # Atomic publication on the same filesystem.
            folder.rename(final)
        print("Backup created:", final)
        cutoff = now - datetime.timedelta(days=retention)
        for folder in ROOT.iterdir():
            if folder == final or folder.is_symlink() or not folder.is_dir() or not re.fullmatch(r"\d{8}T\d{6}Z", folder.name):
                continue
            created = datetime.datetime.strptime(folder.name, "%Y%m%dT%H%M%SZ").replace(tzinfo=datetime.timezone.utc)
            if created < cutoff and (folder / "manifest.json").is_file() and (folder / "business.sql.gz").is_file():
                shutil.rmtree(folder)
                print("Expired backup removed:", folder.name)

if __name__ == "__main__":
    os.umask(0o077)
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--retention-days", type=int, default=14)
    parser.add_argument("--verify", type=Path)
    args = parser.parse_args()
    if args.retention_days < 1:
        parser.error("Retention must be at least one day")
    try:
        verify(args.verify) if args.verify else backup(args.retention_days)
    except (RuntimeError, OSError, subprocess.SubprocessError, ValueError) as exc:
        print("Backup failed:", type(exc).__name__, file=sys.stderr)
        if isinstance(exc, RuntimeError):
            print(str(exc), file=sys.stderr)
        sys.exit(1)
