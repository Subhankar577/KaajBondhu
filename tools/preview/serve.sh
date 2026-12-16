#!/bin/bash
# KaajBondhu preview supervisor v3: server output -> file (avoids pipe backpressure), health watchdog.
cd /home/user/KaajBondhu
export KB_DB_DRIVER=sqlite
export KB_DB_SQLITE_PATH=/tmp/kb-qa/kb.sqlite
if pgrep -f "php-wasm-cli -d display_errors" >/dev/null 2>&1; then
  echo "[supervisor] another instance running; exiting"; exit 1
fi
while true; do
  for i in $(seq 1 20); do
    ss -ltn 2>/dev/null | grep -q ':8080 ' || break
    sleep 1
  done
  echo "[supervisor] starting php -S $(date +%T)"
  npx --prefix /tmp/kb-qa php-wasm-cli \
    -d display_errors=1 -d error_reporting=32767 \
    -d session.save_path=/tmp/kb-qa/sess \
    -d session.gc_maxlifetime=86400 \
    -S 0.0.0.0:8080 router.php >> /tmp/kb-qa/server.log 2>&1 &
  SRV=$!
  fails=0
  while kill -0 "$SRV" 2>/dev/null; do
    sleep 6
    code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 5 http://127.0.0.1:8080/index.php 2>/dev/null || true)
    if [ "$code" = "200" ]; then
      fails=0
    else
      fails=$((fails+1))
      echo "[supervisor] health fail #$fails ($code) $(date +%T)"
      if [ "$fails" -ge 2 ]; then
        echo "[supervisor] restarting wedged server"
        kill -TERM "$SRV" 2>/dev/null; sleep 1; kill -KILL "$SRV" 2>/dev/null
        pkill -f "php-wasm-cli -d display_errors" 2>/dev/null
        break
      fi
    fi
  done
  echo "[supervisor] server exited; restarting in 2s $(date +%T)"
  sleep 2
done
