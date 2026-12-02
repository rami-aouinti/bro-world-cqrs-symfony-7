#!/bin/sh
set -eu
command="$1"
trap 'exit 0' TERM INT
while :; do
  php bin/console "$command" --no-interaction || true
  sleep 2
done
