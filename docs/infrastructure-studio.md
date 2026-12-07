# Infrastructure Studio
Admin route: /admin/system/workflow-studio.
Uses the existing protected deployment-report endpoint and host publisher. Run bash scripts/publish-deployment-report.sh on compact production after pulling the commit. Exit 1 means attention required and a report was published. No Docker socket in a web container, no schema migration.
Edges are effective Compose depends_on relationships (source depends on target), not runtime calls, RabbitMQ bindings or traces. All configured services and observed containers are included; optional/stopped services are not automatically incidents. Expected-runtime missing services are Down. Stale or failed snapshots become Unknown. Running without a health check is not Healthy. Dragging nodes changes presentation only.
The existing publisher cadence determines detection latency; the UI polls once per minute. No restart actions. Future work: broker bindings, tracing, metrics and incident history.

Event Bus mode shows actual RabbitMQ exchange-to-destination bindings, capped at 500. Default exchange bindings are excluded. Queue counters are bounded by the existing queue snapshot. Broker nodes have unknown health; binding presence is not a health probe. Docker stats is a bounded host sample. Fullscreen is an in-app view. No new dependencies.

Incident history retains up to 500 observed alerts locally on the host. A queue with at least 100 ready messages and no registered consumers raises an advisory, not proof of worker failure. Missing or truncated broker snapshots cannot clear prior broker incidents. Simulation is frontend-only and never changes container state. The history is not a continuous audit log; snapshot cadence limits detection accuracy.

Business Workflows mode contains six curated route groups verified against Messenger YAML and Compose consumer commands. Green edges require an exact observed exchange, queue and routing-key match in a fresh broker snapshot. Queue-to-worker edges are declared configuration only; they do not prove a running subscription. No transaction traces or unverified publisher identities are shown.
