#!/bin/sh
# Full reconciliation on startup and every 30 minutes after completion.
set -eu
last_full=0
while true; do
    now=$(date +%s)
    if [ "$last_full" -eq 0 ] || [ "$now" -lt "$last_full" ] || [ "$((now-last_full))" -ge 1800 ]; then
        php bin/console app:catalog:pricing:observe --batch=100 --no-interaction
        last_full=$(date +%s)
    else
        php bin/console app:catalog:pricing:observe --batch=100 --targeted --no-interaction
    fi
    sleep 60
done
