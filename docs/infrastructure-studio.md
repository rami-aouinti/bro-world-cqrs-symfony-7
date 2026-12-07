# Infrastructure Studio
Admin route: /admin/system/workflow-studio.
Uses the existing protected deployment-report endpoint and host publisher. Run bash scripts/publish-deployment-report.sh on compact production after pulling the commit. Exit 1 means attention required and a report was published. No Docker socket in a web container, no schema migration.
Edges are effective Compose depends_on relationships (source depends on target), not runtime calls, RabbitMQ bindings or traces. All configured services and observed containers are included; optional/stopped services are not automatically incidents. Expected-runtime missing services are Down. Stale or failed snapshots become Unknown. Running without a health check is not Healthy. Dragging nodes changes presentation only.
The existing publisher cadence determines detection latency; the UI polls once per minute. No restart actions. Future work: broker bindings, tracing, metrics and incident history.
