#!/usr/bin/env bash
# Allows bigger uploads (identity check photos) on a server that was already set up.
# Safe to run again. Needs sudo. Usage: bash scripts/setup-uploads.sh
set -euo pipefail
PHP_SOCK="$(ls /run/php/php[0-9]*-fpm.sock | head -1)"
PHP_SVC="$(basename "$PHP_SOCK" .sock)"
PHP_VER="$(echo "$PHP_SVC" | sed 's/php\([0-9.]*\)-fpm/\1/')"
echo -e "upload_max_filesize = 8M\npost_max_size = 26M" | sudo tee "/etc/php/$PHP_VER/fpm/conf.d/99-safedeal.ini" >/dev/null
CONF=/etc/nginx/sites-available/safedeal
if grep -q "client_max_body_size" "$CONF"; then
  sudo sed -i 's/client_max_body_size .*;/client_max_body_size 26M;/' "$CONF"
else
  sudo sed -i 's/^\(\s*index index.php;\)/\1\n    client_max_body_size 26M;/' "$CONF"
fi
sudo nginx -t
sudo systemctl restart "$PHP_SVC"
sudo systemctl reload nginx
echo "Done. Uploads up to 8 MB per file are allowed."
