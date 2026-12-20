#!/usr/bin/env bash
# Safe Deal: server side of real-time. Writes the Reverb keys into .env, adds the WebSocket route to nginx
# and runs Reverb as a service (systemd). Safe to run again; it keeps keys that already exist.
# Needs Reverb installed first (scripts/install-realtime.sh does that and then calls this script).
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"
[ -f config/reverb.php ] || { echo "Reverb is not installed yet. Run: bash scripts/install-realtime.sh"; exit 1; }
[ -f .env ] || { echo ".env not found. Run scripts/setup-server.sh first."; exit 1; }
say() { printf '\n==> %s\n' "$*"; }
set_env() {
  local key="$1" val="$2"
  if grep -Eq "^#? *${key}=" .env; then sed -i -E "s|^#? *${key}=.*|${key}=${val}|" .env; else printf '%s=%s\n' "$key" "$val" >> .env; fi
}
get_env() { grep -E "^${1}=" .env | head -1 | cut -d= -f2- || true; }

say ".env"
[ -n "$(get_env REVERB_APP_ID)" ]     || set_env REVERB_APP_ID "$(shuf -i 100000-999999 -n 1)"
[ -n "$(get_env REVERB_APP_KEY)" ]    || set_env REVERB_APP_KEY "$(openssl rand -hex 10)"
[ -n "$(get_env REVERB_APP_SECRET)" ] || set_env REVERB_APP_SECRET "$(openssl rand -hex 16)"
# Laravel talks to Reverb on this machine; browsers reach it through nginx at /app (see below).
set_env BROADCAST_CONNECTION reverb
set_env REVERB_HOST 127.0.0.1
set_env REVERB_PORT 8080
set_env REVERB_SCHEME http
set_env REVERB_SERVER_HOST 127.0.0.1
set_env REVERB_SERVER_PORT 8080

say "nginx: WebSocket route /app/"
SITE=/etc/nginx/sites-available/safedeal
if [ ! -f "$SITE" ]; then
  echo "No $SITE found. On another web server, proxy /app/ to http://127.0.0.1:8080 with WebSocket upgrade headers (docs/06)."
elif sudo grep -q "location /app/" "$SITE"; then
  echo "Already there."
else
  sudo python3 - "$SITE" <<'PY'
import sys
p = sys.argv[1]
s = open(p).read()
block = '''    location /app/ {
        proxy_http_version 1.1;
        proxy_set_header Host $http_host;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "Upgrade";
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_read_timeout 120s;
        proxy_pass http://127.0.0.1:8080;
    }
'''
marker = '    location ~ \\.php$ {'
assert marker in s, "php location not found in nginx site"
open(p, 'w').write(s.replace(marker, block + marker, 1))
PY
fi
sudo nginx -t
sudo systemctl reload nginx

say "Reverb service"
sudo tee /etc/systemd/system/safedeal-reverb.service >/dev/null <<UNIT
[Unit]
Description=Safe Deal real-time server (Laravel Reverb)
After=network.target

[Service]
User=www-data
Group=www-data
WorkingDirectory=$APP_DIR
ExecStart=$(command -v php) artisan reverb:start --host=127.0.0.1 --port=8080
Restart=always
RestartSec=3
LimitNOFILE=10000

[Install]
WantedBy=multi-user.target
UNIT
sudo systemctl daemon-reload
sudo systemctl enable safedeal-reverb >/dev/null
php artisan config:cache >/dev/null
sudo systemctl restart safedeal-reverb
sleep 2
if systemctl is-active --quiet safedeal-reverb; then echo "Reverb is running."; else echo "Reverb did not start. See: sudo journalctl -u safedeal-reverb -n 30"; exit 1; fi
