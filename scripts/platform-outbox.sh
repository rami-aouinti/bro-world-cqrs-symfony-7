#!/bin/sh
set -eu
command="$1"
trap 'exit 0' TERM INT
while :; do
    php bin/console "$command" --no-interaction &
    child=$!
    trap 'kill -TERM "$child" 2>/dev/null || true; wait "$child" || true; exit 0' TERM INT
    wait "$child"
    sleep 1
done
