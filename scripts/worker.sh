#!/bin/sh
set -u
trap 'exit 0' TERM INT
while true; do
    failed=0
    for command in app:catalog:publish app:search:consume app:reporting:publish app:reporting:consume; do
        php bin/console "$command" --limit=100 || failed=1
    done
    if [ "$failed" -eq 1 ]; then
        sleep 10
    else
        sleep 5
    fi
done
