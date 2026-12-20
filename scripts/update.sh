#!/usr/bin/env bash
# Safe Deal: deploy the latest code on a server that was set up with scripts/setup-server.sh
#   bash scripts/update.sh [--no-dev]
set -euo pipefail
cd "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
FLAGS=""; [ "${1:-}" = "--no-dev" ] && FLAGS="--no-dev"
git pull --ff-only
composer install $FLAGS --optimize-autoloader --no-interaction
if command -v npm >/dev/null && [ -f package.json ]; then npm install --no-audit --no-fund && npm run build; fi
php artisan down --retry=10 || true
php artisan migrate --force
php artisan config:cache; php artisan route:cache; php artisan view:cache
php artisan queue:restart 2>/dev/null || true
# Real-time server (only if it was set up with scripts/setup-realtime.sh): pick up the new code
sudo systemctl restart safedeal-reverb 2>/dev/null || true
php artisan up
sudo systemctl reload "$(basename "$(ls /run/php/php[0-9]*-fpm.sock | head -1)" .sock)" nginx
echo "Updated."
