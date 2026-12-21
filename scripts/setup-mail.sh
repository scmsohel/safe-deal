#!/usr/bin/env bash
# Safe Deal: set up outgoing email (needed for "forgot password" codes). Run on the server:
#   bash scripts/setup-mail.sh
# It asks for the SMTP details of your mail service (see docs/10-email-setup.md), writes them to .env,
# refreshes the config and offers to send a test email. The password is typed hidden and never printed.
set -euo pipefail
cd "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
[ -f .env ] || { echo ".env not found. Run scripts/setup-server.sh first."; exit 1; }

put() { # put KEY VALUE  (value is written inside double quotes)
  local key="$1" val="$2"
  case "$val" in (*'"'*|*'$'*|*'#'*|*'\'*|"") echo "Empty, or contains a quote, \$, # or backslash: $key not saved."; exit 1;; esac
  if grep -Eq "^#? *${key}=" .env; then
    sed -i -E "s|^#? *${key}=.*|${key}=\"${val}\"|" .env
  else
    printf '%s="%s"\n' "$key" "$val" >> .env
  fi
}

read -rp "SMTP host (for example smtp-relay.brevo.com or smtp.gmail.com): " HOST
read -rp "SMTP port [587]: " PORT; PORT="${PORT:-587}"
read -rp "SMTP username: " USER_
read -rsp "SMTP password (hidden): " PASS; echo
read -rp "Send emails from this address (for example no-reply@yourdomain): " FROM
read -rp "Sender name [Safe Deal]: " NAME; NAME="${NAME:-Safe Deal}"

SCHEME=smtp; [ "$PORT" = "465" ] && SCHEME=smtps

put MAIL_MAILER smtp
put MAIL_SCHEME "$SCHEME"
put MAIL_HOST "$HOST"
put MAIL_PORT "$PORT"
put MAIL_USERNAME "$USER_"
put MAIL_PASSWORD "$PASS"
put MAIL_FROM_ADDRESS "$FROM"
put MAIL_FROM_NAME "$NAME"

php artisan config:cache >/dev/null
echo "Saved the mail settings and refreshed the config."

read -rp "Send a test email to (leave empty to skip): " TO
if [ -n "$TO" ]; then
  php artisan safedeal:test-mail "$TO"
fi
