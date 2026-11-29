#!/bin/sh
set -u
trap 'exit 0' TERM INT
while true; do
    failed=0
    php bin/console app:feeds:schedule || failed=1
    php bin/console app:webhooks:deliver || failed=1
    if [ "${FEED_MESSENGER:-0}" = 1 ]; then
        php bin/console app:feeds:dispatch || failed=1
    else
        php bin/console app:feeds:process || failed=1
    fi
    if [ "${AUTO_FRAUD:-0}" = 1 ]; then
        php bin/console app:fraud:process --limit=100 || failed=1
    fi
    for command in app:catalog:publish app:search:consume app:reporting:publish app:reporting:consume; do
        php bin/console "$command" --limit=100 || failed=1
    done
    if [ -n "${ELASTICSEARCH_URL:-}" ]; then
        php bin/console app:search:elastic:sync --limit=100 || failed=1
    fi
    if [ -n "${MERCURE_URL:-}" ]; then
        php bin/console app:live:publish || failed=1
    fi
    if [ -n "${CLICKHOUSE_URL:-}" ]; then
        php bin/console app:warehouse:sync || failed=1
    fi
    if [ "$failed" -eq 1 ]; then
        sleep 10
    else
        sleep 5
    fi
done
