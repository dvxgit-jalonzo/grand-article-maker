#!/usr/bin/env bash
# Keeps visitors on a working internet line when the site has two (README.md, "Two internet lines").
# A connector whose line fails 2 checks in a row is stopped, so Cloudflare uses only the other one.
# When the line answers again the connector starts with fresh connections.
# The lines come from TUNNEL_LINES: "compose-service=network-device ...".
set -u
cd "$(dirname "$0")/.." || exit 1
: "${TUNNEL_LINES:?Set it to: service=device service=device}"
state="${WATCHDOG_STATE:-${XDG_RUNTIME_DIR:-/tmp}/rp-journal-tunnel-watchdog}"
mkdir -p "$state"
dc() { docker compose -f docker-compose.prod.yml --profile tunnel "$@"; }

# When the site itself was taken down on purpose, leave everything alone.
running=$(dc ps --status running --services) || exit 1
is_running() { grep -qx "$1" <<< "$running"; }
is_running web || exit 0

online() { # $1 = network device
    curl -s -o /dev/null --interface "$1" --max-time 6 https://1.1.1.1/cdn-cgi/trace ||
        curl -s -o /dev/null --interface "$1" --max-time 6 https://www.gstatic.com/generate_204
}

for line in $TUNNEL_LINES; do
    { online "${line#*=}" && echo up || echo down; } > "$state/${line%%=*}.now" &
done
wait

total=0 dead=0
for line in $TUNNEL_LINES; do
    svc=${line%%=*}
    fails=$(cat "$state/$svc.fails" 2>/dev/null || echo 0)
    if [ "$(cat "$state/$svc.now")" = up ]; then
        [ "$fails" -ge 1 ] && echo "$svc: ${line#*=} is online again"
        fails=0
    else
        fails=$((fails + 1))
        echo "$svc: ${line#*=} has no internet (check $fails)"
    fi
    echo "$fails" > "$state/$svc.fails"
    total=$((total + 1))
    [ "$fails" -ge 2 ] && dead=$((dead + 1))
done

for line in $TUNNEL_LINES; do
    svc=${line%%=*}
    # With every line down, stopping helps no one: keep all connectors ready to reconnect.
    if [ "$(cat "$state/$svc.fails")" -ge 2 ] && [ "$dead" -lt "$total" ]; then
        if is_running "$svc"; then
            echo "$svc: stopping the connector until its line is back"
            dc stop -t 2 "$svc"
        fi
    elif ! is_running "$svc" && { [ "$(cat "$state/$svc.now")" = up ] || [ "$dead" -eq "$total" ]; }; then
        echo "$svc: starting the connector"
        dc start "$svc"
    fi
done
