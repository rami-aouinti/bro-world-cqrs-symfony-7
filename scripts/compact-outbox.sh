#!/bin/sh
# Compact outbox loop: preserve failures, limit idle polling, and avoid log spam.
set -u
delay=2
max=30
trap 'exit 0' TERM INT
while true; do
    if output=$(php bin/console "$@" --no-interaction 2>&1); then
        if printf '%s\n' "$output" | grep -Eq '^Published( enterprise events)?: [1-9][0-9]*[[:space:]]*$'; then
            printf '%s\n' "$output"
            delay=2
            sleep 2
        elif printf '%s\n' "$output" | grep -Eq '^Published( enterprise events)?: 0[[:space:]]*$'; then
            # Suppress only the exact known idle summary and Broadway deprecations
            # after a successful command. Keep unrelated warnings and messages.
            printf '%s\n' "$output" | awk '
                /^Published( enterprise events)?: 0[[:space:]]*$/ {next}
                /Deprecated: Broadway\\+EventStore\\+Dbal\\+DBALEventStore::/ && /Implicitly marking parameter/ {next}
                NF {print}
            '
            sleep "$delay"
            delay=$((delay * 2))
            [ "$delay" -le "$max" ] || delay=$max
        else
            # Unknown formats: keep all output and use a conservative fixed delay.
            printf '%s\n' "$output"
            delay=2
            sleep 15
        fi
    else
        printf '%s\n' "$output" >&2
        sleep "$delay"
        delay=$((delay * 2))
        [ "$delay" -le "$max" ] || delay=$max
    fi
done
