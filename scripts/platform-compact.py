#!/usr/bin/env python3
"""Generate and validate compact Compose from the existing production model."""
import json
import os
from pathlib import Path
import re
import secrets
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[1]
STATE = Path(os.environ.get("BRO_WORLD_COMPACT_STATE", "/var/lib/bro-world-compact"))
BASE = ROOT / "compose.microservices.yaml"
CONFIG = STATE / "compose.compact.yaml"
ENV = STATE / "compact.env"
TUNING = STATE / "compact-tuning.json"

def compose(compact=False):
    cmd = ["docker", "compose", "--project-directory", str(ROOT), "-p", "bro-world-platform",
           "--env-file", str(ROOT / ".env.microservices"), "--env-file", str(ROOT / ".env.production")]
    if compact:
        cmd += ["--env-file", str(ENV)]
    cmd += ["-f", str(CONFIG if compact else BASE), "-f", str(ROOT / "compose.production.yaml")]
    if compact:
        cmd += ["-f", str(TUNING)]
        releases = STATE / "registry-releases.json"
        if releases.is_file():
            cmd += ["-f", str(releases)]
        frontend = STATE / "frontend-releases.json"
        if frontend.is_file():
            cmd += ["-f", str(frontend)]
        sandbox = STATE / "saas-admin-sandbox.json"
        if sandbox.is_file():
            cmd += ["-f", str(sandbox)]
    return cmd + ["--profile", "*"]

def guarded_compose(args):
    # Production is pull-only. Keep build definitions for model generation, but
    # never let Compose implicitly rebuild a registry-tagged image.
    # Require explicit local development Compose outside this wrapper.
    args = list(args)
    index = 0
    while index < len(args):
        arg = args[index]
        if arg in ("-f", "--file"):
            index += 2
        elif arg.startswith("--file="):
            index += 1
        else:
            break
    if index >= len(args):
        raise RuntimeError("Missing Compose command")
    command = args[index]
    if command not in ("config", "ps", "logs", "exec", "top", "images", "stats",
                       "events", "port", "ls", "pull", "up", "run", "start",
                       "stop", "restart", "kill", "wait", "version"):
        raise RuntimeError("Unsupported production Compose command: " + command)
    if command in ("up", "run"):
        tail = args[index+1:]
        if any(a == "--build" or a.startswith("--build=") for a in tail):
            raise RuntimeError("Production is pull-only; --build is forbidden")
        # Compose run builds only when explicitly requested with --build.
        # Unlike up, run does not support --no-build.
        if command == "up" and "--no-build" not in tail:
            args.insert(index+1, "--no-build")
    return args

def model(compact=False):
    return json.loads(subprocess.check_output(compose(compact) + ["config", "--format", "json"]))

def write(path, content):
    with open(path, "w") as f:
        f.write(content)
    path.chmod(0o600)

def prepare():
    os.umask(0o077)
    STATE.mkdir(mode=0o700, parents=True, exist_ok=True)
    if not ENV.exists():
        write(ENV, "COMPACT_MYSQL_ROOT_PASSWORD=" + secrets.token_hex(32) + "\n")
    if (STATE / "migration.json").exists() and not (STATE / "ready").exists():
        raise RuntimeError("Migration is in progress or rolled back; inspect state before regenerating")
    persistent_inventory = (STATE / "inventory-persistent").is_file()
    smart_pricing = (STATE / "catalog-smart-pricing").is_file()
    original = model()
    names = sorted(n for n, s in original["services"].items()
                   if n.startswith("mysql-") and s.get("image", "").startswith("mysql:"))
    if not names:
        raise RuntimeError("No dedicated databases")
    services, volumes = BASE.read_text().split("\nvolumes:", 1)
    for name in names:
        services, count = re.subn(r"(?ms)^  " + re.escape(name) + r":\n.*?(?=^  [A-Za-z0-9_-]+:\s*$|\Z)", "", services)
        if count != 1:
            raise RuntimeError("Unexpected service layout: " + name)
    names_re = "|".join(map(re.escape, names))
    services = re.sub(r"(?m)(DATABASE_HOST: |ADMINER_DEFAULT_SERVER: )(?:" + names_re + r")$", r"\1mysql-shared", services)
    services = re.sub(r"(?m)^( {6})(?:" + names_re + r"):(?= )", r"\1mysql-shared:", services)
    services = re.sub(r"(?m)^      interval: (5|10)s$", "      interval: 60s", services)
    parts = re.split(r"(?m)(^  [A-Za-z0-9_-]+:[ \t]*\n)", services)
    for i in range(1, len(parts), 2):
        name = parts[i].strip().rstrip(":")
        if name not in original["services"]:
            continue
        block = parts[i+1].rstrip() + "\n"
        if "    logging:" not in block:
            block += "    logging: {driver: json-file, options: {max-size: '10m', max-file: '3'}}\n"
        if name.endswith("-outbox"):
            match = re.search(r"php bin/console ([A-Za-z0-9:_-]+) --no-interaction", block)
            if not match:
                match = re.search(r'command: \["([A-Za-z0-9:_-]+)"\]', block)
            if not match or re.search(r"(?m)^    volumes:", block):
                raise RuntimeError("Unexpected outbox layout: " + name)
            command = match.group(1)
            block = re.sub(r"(?m)^    (entrypoint|command):.*\n", "", block)
            block += '    entrypoint: ["/bin/sh", "/opt/bro-world/compact-outbox.sh"]\n'
            block += '    command: ["' + command + '"]\n'
            block += "    volumes:\n      - ./scripts/compact-outbox.sh:/opt/bro-world/compact-outbox.sh:ro\n"
            if persistent_inventory and name in ("inventory-outbox", "inventory-adjustment-results-outbox"):
                block = re.sub(r"(?m)^    (entrypoint|command|stop_grace_period):.*\n", "", block)
                block += '    entrypoint: ["php", "bin/console"]\n'
                persistent_command = '["app:inventory:outbox", "--watch", "--no-interaction"]' if name == "inventory-outbox" else '["app:inventory:integration-relay", "--no-interaction"]'
                block += "    command: " + persistent_command + "\n"
                block += "    stop_grace_period: 120s\n"
        if '"messenger:consume"' in block:
            # Symfony Messenger sleep is in seconds; only change idle polling.
            if '"--sleep=1"' in block:
                block = block.replace('"--sleep=1"', '"--sleep=2"')
            elif '"--sleep=' not in block:
                block = block.replace('"--no-interaction"]', '"--sleep=2", "--no-interaction"]')
        if smart_pricing and name == "catalog-pricing-observer":
            if re.search(r"(?m)^    volumes:", block):
                raise RuntimeError("Unexpected catalog pricing observer volumes")
            block = re.sub(r"(?m)^    (entrypoint|command):.*\n", "", block)
            block += '    entrypoint: ["/bin/sh", "/opt/bro-world/catalog-pricing-observer.sh"]\n'
            block += '    command: []\n'
            block += "    volumes:\n      - ./scripts/catalog-pricing-observer.sh:/opt/bro-world/catalog-pricing-observer.sh:ro\n"
        if name == "cart-recovery-worker":
            # Disabled recovery needs no Symfony bootstrap.
            old_loop = "while true; do php bin/console app:cart:recover"
            new_loop = 'while true; do if [ "$${CART_RECOVERY_ENABLED:-0}" != 1 ]; then sleep 60; continue; fi; php bin/console app:cart:recover'
            new_loop = new_loop.replace('"', '\\"')
            if block.count(old_loop) != 1:
                raise RuntimeError("Unexpected cart recovery worker layout")
            block = block.replace(old_loop, new_loop)
        if name in ("catalog-media-worker", "catalog-export-worker"):
            block = block.replace("sleep 5; done", "sleep 15; done")
            if (STATE / "catalog-batch-jobs").is_file():
                command = "app:catalog:media:process" if name == "catalog-media-worker" else "app:catalog:export:process"
                limit = 5 if name == "catalog-media-worker" else 3
                old_command = command + " --no-interaction"
                if block.count(old_command) != 1:
                    raise RuntimeError("Unexpected catalog batch worker layout: " + name)
                block = block.replace(old_command, command + " --limit=" + str(limit) + " --no-interaction")
            if (STATE / "catalog-persistent-workers").is_file():
                command = "app:catalog:media:process" if name == "catalog-media-worker" else "app:catalog:export:process"
                limit = 5 if name == "catalog-media-worker" else 3
                block = re.sub(r"(?m)^    (entrypoint|command|stop_grace_period):.*\n", "", block)
                block += '    entrypoint: ["php", "bin/console"]\n'
                block += '    command: ["' + command + '", "--watch", "--limit=' + str(limit) + '", "--no-interaction"]\n'
                block += "    stop_grace_period: 120s\n"
        parts[i+1] = block
    shared = """
  mysql-shared:
    image: mysql:8.0.33
    environment:
      MYSQL_ROOT_PASSWORD: ${COMPACT_MYSQL_ROOT_PASSWORD:?set compact root secret}
      MYSQL_ROOT_HOST: localhost
    command: ["--innodb-buffer-pool-size=256M", "--innodb-log-buffer-size=16M", "--max-connections=150", "--performance-schema=OFF", "--table-open-cache=1000", "--thread-cache-size=16", "--tmp-table-size=16M", "--max-heap-table-size=16M", "--skip-name-resolve=ON"]
    volumes: [mysql-shared-data:/var/lib/mysql]
    healthcheck:
      test: ["CMD-SHELL", "mysqladmin ping -h127.0.0.1 --silent && MYSQL_PWD=$$MYSQL_ROOT_PASSWORD mysql -uroot -Nse 'SELECT 1'"]
      interval: 30s
      timeout: 10s
      retries: 10
      start_period: 60s
    restart: unless-stopped
    logging: {driver: json-file, options: {max-size: '10m', max-file: '3'}}
"""
    write(CONFIG, "".join(parts).rstrip() + "\n" + shared + "\nvolumes:" + volumes.rstrip() + "\n  mysql-shared-data:\n")
    tuning = {"services": {}}
    mysql_service_names = {n.removeprefix("mysql-") for n in names}
    for n, service in original["services"].items():
        build = service.get("build", {})
        if isinstance(build, dict) and build.get("args", {}).get("SERVICE") in mysql_service_names:
            # Limit only HTTP application containers; never apply to CLI workers.
            tuning["services"][n] = {"volumes": [
                str(ROOT / "infrastructure/platform/apache-compact.conf") +
                ":/etc/apache2/conf-enabled/zz-compact.conf:ro"]}
    if "prometheus" in original["services"]:
        source = ROOT / "infrastructure/platform/monitoring/prometheus.yml"
        monitor = STATE / "prometheus.compact.yml"
        config = source.read_text().replace("scrape_interval: 30s", "scrape_interval: 60s")
        audit_key = STATE / "audit-metrics.key"
        audit_enabled = (STATE / "audit-monitoring").is_file()
        if audit_enabled:
            if not audit_key.is_file() or audit_key.is_symlink() or audit_key.stat().st_mode & 0o077:
                raise RuntimeError("Audit metrics credential missing or insecure")
            if not re.fullmatch(r"[a-f0-9]{64}", audit_key.read_text()):
                raise RuntimeError("Invalid Audit metrics credential format")
            if audit_key.stat().st_uid != 65534:
                raise RuntimeError("Audit credential must be owned by Prometheus uid 65534")
            job = """  - job_name: bro-world-audit
    metrics_path: /metrics
    authorization:
      type: Bearer
      credentials_file: /run/secrets/audit_metrics_key
    static_configs:
      - targets: ['audit-metrics-web:8080']

"""
            if config.count("\nrule_files:") != 1:
                raise RuntimeError("Unexpected Prometheus configuration layout")
            config = config.replace("\nrule_files:", "\n" + job + "rule_files:")
            config += "  - /etc/prometheus/audit.rules.yml\n"
        webhook_key = STATE / "webhook-metrics.key"
        webhook_enabled = (STATE / "webhook-monitoring").is_file()
        if webhook_enabled:
            if not webhook_key.is_file() or webhook_key.is_symlink() or webhook_key.stat().st_mode & 0o077:
                raise RuntimeError("Webhook metrics credential missing or insecure")
            if not re.fullmatch(r"[a-f0-9]{64}", webhook_key.read_text()):
                raise RuntimeError("Invalid Webhook metrics credential format")
            if webhook_key.stat().st_uid != 65534:
                raise RuntimeError("Webhook credential must be owned by Prometheus uid 65534")
            job = """  - job_name: bro-world-webhook
    scrape_interval: 30s
    metrics_path: /metrics
    authorization:
      type: Bearer
      credentials_file: /run/secrets/webhook_metrics_key
    static_configs:
      - targets: ['webhook-metrics-web:8080']

"""
            if config.count("\nrule_files:") != 1:
                raise RuntimeError("Unexpected Prometheus configuration layout")
            config = config.replace("\nrule_files:", "\n" + job + "rule_files:")
        if (STATE / "platform-audit-monitoring").is_file():
            if not audit_enabled:
                raise RuntimeError("Platform Audit monitoring requires Audit monitoring")
            if config.count("\nrule_files:") != 1:
                raise RuntimeError("Unexpected Prometheus configuration layout")
            job = """  - job_name: bro-world-platform-audit
    static_configs:
      - targets: ['bro-world-domain-exporter:9100']
    metric_relabel_configs:
      - source_labels: [__name__]
        regex: 'bro_world_platform_(audit|documents)_.*|node_textfile_.*'
        action: keep

"""
            config = config.replace("\nrule_files:", "\n" + job + "rule_files:")
        if (STATE / "platform-webhook-monitoring").is_file():
            if not webhook_enabled:
                raise RuntimeError("Platform Webhook monitoring requires Webhook monitoring")
            if config.count("\nrule_files:") != 1:
                raise RuntimeError("Unexpected Prometheus configuration layout")
            job = """  - job_name: bro-world-platform-webhook
    static_configs:
      - targets: ['bro-world-domain-exporter:9100']
    metric_relabel_configs:
      - source_labels: [__name__]
        regex: 'bro_world_platform_webhook_.*'
        action: keep

"""
            config = config.replace("\nrule_files:", "\n" + job + "rule_files:")
        if (STATE / "platform-webhook-monitoring").is_file():
            config += "  - /etc/prometheus/webhook.rules.yml\n"
        if (STATE / "platform-documents-monitoring").is_file():
            if not (STATE / "platform-audit-monitoring").is_file():
                raise RuntimeError("Documents monitoring requires the existing Platform Audit exporter scrape")
            config += "  - /etc/prometheus/documents.rules.yml\n"
        # Explicit marker; retain already configured Identity installations as well.
        identity_key = STATE / "identity-metrics.key"
        identity_enabled = (STATE / "identity-monitoring").is_file() or identity_key.is_file()
        if identity_enabled:
            if not identity_key.is_file() or identity_key.is_symlink() or identity_key.stat().st_mode & 0o077:
                raise RuntimeError("Identity metrics credential missing or insecure")
            if not re.fullmatch(r"[a-f0-9]{64}", identity_key.read_text()):
                raise RuntimeError("Invalid Identity metrics credential format")
            if identity_key.stat().st_uid != 65534:
                raise RuntimeError("Identity credential must be owned by Prometheus uid 65534")
            if config.count("\nrule_files:") != 1:
                raise RuntimeError("Unexpected Prometheus configuration layout")
            job = """  - job_name: bro-world-identity
    scrape_interval: 30s
    metrics_path: /metrics
    authorization:
      type: Bearer
      credentials_file: /run/secrets/identity_metrics_key
    static_configs:
      - targets: ['identity-metrics-web:8080']

  - job_name: bro-world-platform-identity
    static_configs:
      - targets: ['bro-world-domain-exporter:9100']
    metric_relabel_configs:
      - source_labels: [__name__]
        regex: 'bro_world_platform_identity_.*'
        action: keep

"""
            config = config.replace("\nrule_files:", "\n" + job + "rule_files:")
            config += "  - /etc/prometheus/identity.rules.yml\n"
        write(monitor, config)
        monitor.chmod(0o644)
        tuning["services"]["prometheus"] = {"volumes": [
            str(monitor) + ":/etc/prometheus/prometheus.yml:ro"]}
        if audit_enabled:
            tuning["networks"] = {"audit-monitoring": {"external": True, "name": "bro-world-audit-monitoring"}}
            prom = tuning["services"]["prometheus"]
            prom["networks"] = {**original["services"]["prometheus"].get("networks", {"default": None}), "audit-monitoring": None}
            prom["volumes"] += [
                str(audit_key) + ":/run/secrets/audit_metrics_key:ro",
                str(ROOT / "infrastructure/platform/monitoring/audit.rules.yml") + ":/etc/prometheus/audit.rules.yml:ro"]
            if "grafana" in original["services"]:
                tuning["services"].setdefault("grafana", {}).setdefault("volumes", []).append(
                    str(ROOT / "infrastructure/platform/monitoring/grafana/audit.json") + ":/var/lib/grafana/dashboards/audit.json:ro")
        if webhook_enabled:
            tuning.setdefault("networks", {})["webhook-monitoring"] = {"external": True, "name": "bro-world-webhook-monitoring"}
            prom = tuning["services"]["prometheus"]
            prom.setdefault("networks", dict(original["services"]["prometheus"].get("networks", {"default": None})))["webhook-monitoring"] = None
            prom["volumes"].append(str(webhook_key) + ":/run/secrets/webhook_metrics_key:ro")
            if (STATE / "platform-webhook-monitoring").is_file():
                prom["volumes"].append(str(ROOT / "infrastructure/platform/monitoring/webhook.rules.yml") + ":/etc/prometheus/webhook.rules.yml:ro")
            if "grafana" in original["services"]:
                tuning["services"].setdefault("grafana", {}).setdefault("volumes", []).append(
                    str(ROOT / "infrastructure/platform/monitoring/grafana/webhook.json") + ":/var/lib/grafana/dashboards/webhook.json:ro")
        if (STATE / "platform-documents-monitoring").is_file():
            tuning["services"]["prometheus"]["volumes"].append(str(ROOT / "infrastructure/platform/monitoring/documents.rules.yml") + ":/etc/prometheus/documents.rules.yml:ro")
            if "grafana" in original["services"]:
                tuning["services"].setdefault("grafana", {}).setdefault("volumes", []).append(str(ROOT / "infrastructure/platform/monitoring/grafana/documents.json") + ":/var/lib/grafana/dashboards/documents.json:ro")
        if identity_enabled:
            tuning.setdefault("networks", {})["identity-monitoring"] = {"external": True, "name": "bro-world-identity-monitoring"}
            prom = tuning["services"]["prometheus"]
            prom.setdefault("networks", dict(original["services"]["prometheus"].get("networks", {"default": None})))["identity-monitoring"] = None
            prom["volumes"].extend([
                str(identity_key) + ":/run/secrets/identity_metrics_key:ro",
                str(ROOT / "infrastructure/platform/monitoring/identity.rules.yml") + ":/etc/prometheus/identity.rules.yml:ro"])
            if "grafana" in original["services"]:
                volumes = tuning["services"].setdefault("grafana", {}).setdefault("volumes", [])
                for dashboard in ("identity.json", "platform-identity.json"):
                    volumes.append(str(ROOT / "infrastructure/platform/monitoring/grafana" / dashboard) + ":/var/lib/grafana/dashboards/" + dashboard + ":ro")
    rabbit_tls = STATE / "rabbitmq-tls.json"
    if rabbit_tls.is_file():
        settings = json.loads(rabbit_tls.read_text())
        node = settings["hostname"]
        if not re.fullmatch(r"[a-zA-Z0-9][a-zA-Z0-9-]{0,62}", node):
            raise RuntimeError("Invalid RabbitMQ hostname")
        tls = Path("/opt/bro-world/runtime/rabbitmq/tls")
        for filename in ("server.key", "server.crt", "ca.crt", "90-tls.conf"):
            if not (tls / filename).is_file() or (tls / filename).is_symlink():
                raise RuntimeError("RabbitMQ TLS file missing or invalid: " + filename)
        rabbit = tuning["services"].setdefault("rabbitmq", {})
        rabbit["hostname"] = node
        rabbit.setdefault("environment", {})["RABBITMQ_NODENAME"] = "rabbit@" + node
        rabbit.setdefault("volumes", []).extend([
            str(tls / "server.key") + ":/run/rabbitmq-tls/server.key:ro",
            str(tls / "server.crt") + ":/run/rabbitmq-tls/server.crt:ro",
            str(tls / "ca.crt") + ":/run/rabbitmq-tls/ca.crt:ro",
            str(tls / "90-tls.conf") + ":/etc/rabbitmq/conf.d/90-tls.conf:ro"])
        tuning.setdefault("networks", {})["webhook-broker"] = {"external": True, "name": "bro-world-webhook-broker"}
        rabbit["networks"] = {**original["services"]["rabbitmq"].get("networks", {"default": None}),
                              "webhook-broker": {"aliases": ["rabbitmq-webhook"]}}
    write(TUNING, json.dumps(tuning, indent=2) + "\n")
    compact = model(True)
    expected = (set(original["services"]) - set(names)) | {"mysql-shared"}
    if set(compact["services"]) != expected:
        raise RuntimeError("Unexpected compact service set")
    for n, old in original["services"].items():
        if n in names:
            continue
        new = compact["services"][n]
        for k, v in old.get("environment", {}).items():
            target = "mysql-shared" if k in ("DATABASE_HOST", "ADMINER_DEFAULT_SERVER") and v in names else v
            if new.get("environment", {}).get(k) != target:
                raise RuntimeError("Unexpected environment change: " + n + "/" + k)
        deps = {("mysql-shared" if k in names else k) for k in old.get("depends_on", {})}
        if set(new.get("depends_on", {})) != deps:
            raise RuntimeError("Unexpected dependency change: " + n)
    print("Validated compact model:", len(names), "MySQL services -> 1.")

if __name__ == "__main__":
    try:
        if sys.argv[1:] == ["prepare"]:
            prepare()
        elif len(sys.argv) > 2 and sys.argv[1] == "compose":
            if sys.argv[2] not in ("config", "ps", "logs") and not (STATE / "ready").exists():
                raise RuntimeError("Migration not ready. Follow compact migration procedure.")
            subprocess.run(compose(True) + guarded_compose(sys.argv[2:]), check=True)
        else:
            raise RuntimeError("Usage: platform-compact.py prepare | compose [args]")
    except KeyboardInterrupt:
        sys.exit(130)
    except (RuntimeError, OSError, subprocess.CalledProcessError) as e:
        print("Compact operation failed:", type(e).__name__, file=sys.stderr)
        if isinstance(e, RuntimeError):
            print(str(e), file=sys.stderr)
        sys.exit(1)
