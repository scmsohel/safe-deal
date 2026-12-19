#!/usr/bin/env bash
# Safe Deal: set one value in .env without opening an editor, then refresh the config cache.
#   bash scripts/set-env.sh GOOGLE_CLIENT_ID
# It asks for the value. Secrets (names with SECRET, TOKEN, PASSWORD, KEY) are typed hidden.
# Values may not contain spaces, quotes, # or $.
set -euo pipefail
cd "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
KEY="${1:-}"
[[ "$KEY" =~ ^[A-Z][A-Z0-9_]*$ ]] || { echo "Usage: bash scripts/set-env.sh KEY_NAME"; exit 1; }
[ -f .env ] || { echo ".env not found. Run scripts/setup-server.sh first."; exit 1; }

if [[ "$KEY" =~ (SECRET|TOKEN|PASSWORD|KEY) ]]; then
  read -rsp "Value for $KEY (hidden): " VAL; echo
else
  read -rp "Value for $KEY: " VAL
fi
case "$VAL" in (*[[:space:]\"\'\#\$]*|"") echo "Empty, or contains a space, quote, # or \$. Not saved."; exit 1;; esac

if grep -Eq "^#? *${KEY}=" .env; then
  sed -i -E "s|^#? *${KEY}=.*|${KEY}=${VAL}|" .env
else
  printf '%s=%s\n' "$KEY" "$VAL" >> .env
fi
php artisan config:cache >/dev/null
echo "Saved $KEY and refreshed the config."
