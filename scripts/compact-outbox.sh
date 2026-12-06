#!/bin/sh
# Compact outbox loop: adaptive idle/error delay and bounded jitter.
set -u
delay=2
max=30
trap 'exit 0' TERM INT
# Independent random offsets prevent workers waking together after deployment.
jitter() {
    n=$(od -An -N1 -tu1 /dev/urandom | tr -d '[:space:]')
    sleep "$(($1 + n % 4))"
}
jitter 0
while true; do
    if output=$(php bin/console "$@" --no-interaction 2>&1); then
        # Accept the explicit publication summaries used by domain outboxes.
        # If any summary is positive, work was done; never classify it as idle.
        if printf '%s\n' "$output" | grep -Eq '^Published( [a-z]+)*: [1-9][0-9]*[[:space:]]*$'; then
            printf '%s\n' "$output"
            delay=2
            jitter 2
        elif printf '%s\n' "$output" | grep -Eq '^Published( [a-z]+)*: 0[[:space:]]*$'; then
            printf '%s\n' "$output" | awk '
                /^Published( [a-z]+)*: 0[[:space:]]*$/ {next}
                /Deprecated: Broadway\\+EventStore\\+Dbal\\+DBALEventStore::/ && /Implicitly marking parameter/ {next}
                NF {print}
            '
            jitter "$delay"
            delay=$((delay * 2))
            [ "$delay" -le "$max" ] || delay=$max
        else
            printf '%s\n' "$output"
            delay=2
            jitter 15
        fi
    else
        printf '%s\n' "$output" >&2
        jitter "$delay"
        delay=$((delay * 2))
        [ "$delay" -le "$max" ] || delay=$max
    fi
done
