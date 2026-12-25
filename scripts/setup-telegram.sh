#!/usr/bin/env bash
# Safe Deal: connect the Telegram bot that tells the admin what happens on the site. Run on the server:
#   bash scripts/setup-telegram.sh
# Before you start (see docs/11-telegram-alerts.md): create a bot with @BotFather, copy its token,
# open the bot in Telegram and press Start (send "hi"). The token is typed hidden and never printed.
set -euo pipefail
cd "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
[ -f .env ] || { echo ".env not found. Run scripts/setup-server.sh first."; exit 1; }

put() { # put KEY VALUE
  local key="$1" val="$2"
  case "$val" in (*[[:space:]\"\'\#\$]*|"") echo "Empty, or contains a space, quote, # or \$: $key not saved."; exit 1;; esac
  if grep -Eq "^#? *${key}=" .env; then sed -i -E "s|^#? *${key}=.*|${key}=${val}|" .env; else printf '%s=%s\n' "$key" "$val" >> .env; fi
}

read -rsp "Bot token from @BotFather (hidden): " TOKEN; echo
[[ "$TOKEN" =~ ^[0-9]+:[A-Za-z0-9_-]+$ ]] || { echo "That does not look like a bot token (it looks like 123456789:AbC...). Not saved."; exit 1; }

# Find your chat: the last person who wrote to the bot.
RESP=$(curl -fsS "https://api.telegram.org/bot${TOKEN}/getUpdates" || true)
CHAT=$(printf '%s' "$RESP" | php -r '$j=json_decode(stream_get_contents(STDIN),true); $id=""; foreach(($j["result"]??[]) as $u){ $c=$u["message"]["chat"]??null; if($c && ($c["type"]??"")==="private"){ $id=$c["id"]; } } echo $id;')
if [ -z "$CHAT" ]; then
  echo "No message found. Open your bot in Telegram, press Start, send \"hi\", then run this script again."
  exit 1
fi
echo "Found your chat."

put TELEGRAM_BOT_TOKEN "$TOKEN"
put TELEGRAM_ADMIN_CHAT_ID "$CHAT"
php artisan config:cache >/dev/null
echo "Saved. Sending a test message..."
php artisan safedeal:telegram-test
