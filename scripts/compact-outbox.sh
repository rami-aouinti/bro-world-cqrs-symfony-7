#!/bin/sh
# Preserve the command's output and status; back off on idle and on errors.
set -u
delay=2
max=30
trap 'exit 0' TERM INT
while true; do
    if output=$(php bin/console "$@" --no-interaction 2>&1); then
        # Deprecation logs may follow or precede the publication summary.
        # Only known zero-result summaries qualify for idle backoff.
        if printf '%s\n' "$output" | grep -Eq '^Published( enterprise events)?: 0[[:space:]]*$'; then
            sleep "$delay"
            delay=$((delay * 2))
            [ "$delay" -le "$max" ] || delay=$max
        else
            printf '%s\n' "$output"
            delay=2
            # Unknown summary formats use a conservative fixed delay.
            sleep 15
        fi
    else
        printf '%s\n' "$output" >&2
        sleep "$delay"
        delay=$((delay * 2))
        [ "$delay" -le "$max" ] || delay=$max
    fi
done
