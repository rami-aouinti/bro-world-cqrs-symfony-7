#!/bin/sh
# Compact outbox loop: adaptive idle/error delay and bounded jitter.
set -u
delay=2
max=30
# Complete the current publication batch before stopping; interrupt idle sleep.
stopping=0
child=
phase=idle
shutdown() {
    stopping=1
    if [ "$phase" = sleep ] && [ -n "$child" ]; then
        kill -TERM "$child" 2>/dev/null || :
    fi
}
trap shutdown TERM INT
output_file=$(mktemp) || exit 1
trap 'rm -f "$output_file"' EXIT
wait_child() {
    # A trapped signal interrupts wait even if the child is still alive.
    while :; do
        wait "$child"
        result=$?
        if ! kill -0 "$child" 2>/dev/null; then
            break
        fi
    done
    child=
    return "$result"
}
# Independent random offsets prevent workers waking together after deployment.
jitter() {
    n=$(od -An -N1 -tu1 /dev/urandom | tr -d '[:space:]')
    [ "$stopping" -eq 0 ] || return 0
    phase=sleep
    sleep "$(($1 + n % 4))" &
    child=$!
    if [ "$stopping" -ne 0 ]; then kill -TERM "$child" 2>/dev/null || :; fi
    wait_child || :
    phase=idle
}
jitter 0
while [ "$stopping" -eq 0 ]; do
    phase=publish
    php bin/console "$@" --no-interaction >"$output_file" 2>&1 &
    child=$!
    wait_child
    result=$?
    phase=idle
    output=$(cat "$output_file")
    if [ "$result" -eq 0 ]; then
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
exit 0
