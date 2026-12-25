#!/usr/bin/env bash
# Safe Deal: one-command server setup for Ubuntu 24.04 (LXC, VPS or VM).
# Safe to run again and again: it skips what is already done.
#
# Run from the project folder, as a normal user that has sudo (not root):
#   bash scripts/setup-server.sh
# Options (all optional):
#   --domain example.com    nginx server_name and APP_URL (https if --https is also given)
#   --https                 only changes APP_URL to https://. Get the certificate separately (see docs/06)
#   --no-dev                skip dev packages (use for the real production server)
#
# Reads/writes .env. The database password is asked once and saved in .env.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_USER="$(id -un)"
DOMAIN=""; SCHEME="http"; COMPOSER_FLAGS=""
while [ $# -gt 0 ]; do
  case "$1" in
    --domain) DOMAIN="${2:-}"; shift 2;;
    --https) SCHEME="https"; shift;;
    --no-dev) COMPOSER_FLAGS="--no-dev"; shift;;
    *) echo "Unknown option: $1"; exit 1;;
  esac
done

if [ "$(id -u)" -eq 0 ]; then
  echo "Do not run as root. Create a user first:  adduser deploy && usermod -aG sudo deploy  then  su - deploy"
  exit 1
fi
cd "$APP_DIR"
[ -f artisan ] || { echo "artisan not found. Run this from the Safe Deal project."; exit 1; }

say() { printf '\n==> %s\n' "$*"; }

# set_env KEY VALUE : replace KEY (even if commented) in .env, or append it
set_env() {
  local key="$1" val="$2"
  if grep -Eq "^#? *${key}=" .env; then
    sed -i -E "s|^#? *${key}=.*|${key}=${val}|" .env
  else
    printf '%s=%s\n' "$key" "$val" >> .env
  fi
}
get_env() { grep -E "^${1}=" .env | head -1 | cut -d= -f2- || true; }

say "1/8 Server packages"
sudo apt-get update -y
sudo apt-get install -y nginx mariadb-server git unzip curl rsync \
  php-fpm php-cli php-mysql php-mbstring php-xml php-curl php-zip php-bcmath php-intl php-gd php-sqlite3

say "2/8 Composer"
if ! command -v composer >/dev/null; then
  curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
  sudo php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
fi
composer install $COMPOSER_FLAGS --optimize-autoloader --no-interaction

say "3/8 .env file"
[ -f .env ] || cp .env.example .env
[ -n "$(get_env APP_KEY)" ] || php artisan key:generate --force

say "4/8 Database"
DB_NAME="$(get_env DB_DATABASE)"; DB_USER="$(get_env DB_USERNAME)"; DB_PASS="$(get_env DB_PASSWORD)"
if [ "$(get_env DB_CONNECTION)" != "mariadb" ] || [ -z "$DB_PASS" ]; then
  DB_NAME="safedeal"; DB_USER="safedeal"
  while :; do
    read -rsp "Choose a database password (6+ letters/numbers only): " DB_PASS; echo
    case "$DB_PASS" in (*[!A-Za-z0-9]*|"") echo "Letters and numbers only.";; (??????*) break;; (*) echo "At least 6 characters.";; esac
  done
fi
sudo mysql -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; \
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS'; \
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS'; \
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost'; FLUSH PRIVILEGES;"
set_env DB_CONNECTION mariadb; set_env DB_HOST 127.0.0.1; set_env DB_PORT 3306
set_env DB_DATABASE "$DB_NAME"; set_env DB_USERNAME "$DB_USER"; set_env DB_PASSWORD "$DB_PASS"

say "5/8 App settings"
if [ -n "$DOMAIN" ]; then URL="$SCHEME://$DOMAIN"; else URL="http://$(hostname -I | awk '{print $1}')"; fi
set_env APP_ENV production; set_env APP_DEBUG false; set_env APP_URL "$URL"

say "6/8 Permissions"
sudo usermod -aG "$APP_USER" www-data
sudo chgrp -R www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo chmod g+x "$HOME" 2>/dev/null || true

say "7/8 Web server (nginx)"
PHP_SOCK="$(ls /run/php/php[0-9]*-fpm.sock | head -1)"
PHP_SVC="$(basename "$PHP_SOCK" .sock)"
sudo tee /etc/nginx/sites-available/safedeal >/dev/null <<NGINX
server {
    listen 80 default_server;
    server_name ${DOMAIN:-_};
    root $APP_DIR/public;
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    index index.php;
    charset utf-8;
    client_max_body_size 26M;
    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \.php$ {
        fastcgi_pass unix:$PHP_SOCK;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
    }
    location ~ /\.(?!well-known).* { deny all; }
}
NGINX
sudo rm -f /etc/nginx/sites-enabled/default
sudo ln -sf /etc/nginx/sites-available/safedeal /etc/nginx/sites-enabled/safedeal
sudo nginx -t
echo "* * * * * www-data cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1" | sudo tee /etc/cron.d/safedeal-scheduler >/dev/null
sudo chmod 644 /etc/cron.d/safedeal-scheduler

say "8/8 Laravel"
# CSS and JS are not in git, so a new server has to build them.
if ! command -v node >/dev/null; then
  curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt-get install -y nodejs
fi
npm install --no-audit --no-fund && npm run build
php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan config:cache; php artisan route:cache; php artisan view:cache
# Identity check photos can be a few MB each.
PHP_VER="$(echo "$PHP_SVC" | sed 's/php\([0-9.]*\)-fpm/\1/')"
echo -e "upload_max_filesize = 8M\npost_max_size = 26M" | sudo tee "/etc/php/$PHP_VER/fpm/conf.d/99-safedeal.ini" >/dev/null
sudo systemctl restart "$PHP_SVC" nginx

# Real-time (Reverb) is optional. If it is installed in this project, set it up too.
if [ -f config/reverb.php ]; then bash scripts/setup-realtime.sh || echo "Real-time setup failed. Run it again later: bash scripts/setup-realtime.sh"; fi

say "Done. Open: $URL"
