#!/usr/bin/env bash
# Safe Deal: install the real-time part (Laravel Reverb + Echo), then set up the server for it.
# Needs Packagist and npm, so run it on the server (not in the Claude sandbox), from the project folder:
#   bash scripts/install-realtime.sh
# Safe to run again. After it, run:  bash scripts/update.sh
set -uo pipefail
cd "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
[ -f artisan ] || { echo "Run from the Safe Deal project."; exit 1; }
FAILED=()

echo "==> composer require laravel/reverb"
composer require laravel/reverb --no-interaction || FAILED+=("composer require laravel/reverb")

echo "==> npm install laravel-echo pusher-js"
npm install laravel-echo pusher-js --no-audit --no-fund || FAILED+=("npm install")

# reverb:install is meant to publish config/reverb.php and config/broadcasting.php and add REVERB_* keys to .env.
# It sometimes stops without doing it when run without a keyboard, so we also publish the files ourselves.
# Our routes/channels.php and bootstrap/app.php already have the broadcasting setup.
echo "==> php artisan reverb:install"
php artisan reverb:install --no-interaction || echo "(reverb:install did not finish, publishing the config files directly)"

if [ ! -f config/broadcasting.php ]; then
  echo "==> php artisan config:publish broadcasting"
  php artisan config:publish broadcasting --no-interaction || true
fi
if [ ! -f config/reverb.php ]; then
  echo "==> publishing Reverb config"
  php artisan vendor:publish --provider="Laravel\\Reverb\\ReverbServiceProvider" --no-interaction || true
fi
[ -f config/broadcasting.php ] || FAILED+=("config/broadcasting.php was not created")
[ -f config/reverb.php ] || FAILED+=("config/reverb.php was not created")

if [ ${#FAILED[@]} -gt 0 ]; then
  echo; echo "SOME STEPS FAILED:"; printf ' - %s\n' "${FAILED[@]}"
  echo "Send the lines above (and the error text above them) to your assistant. Nothing was committed."
  exit 1
fi

bash scripts/setup-realtime.sh || exit 1

git add composer.json composer.lock package.json package-lock.json config routes bootstrap .env.example
git commit -m "Install Laravel Reverb and Echo for real-time deal pages" \
  && git pull --rebase && git push || echo "Commit or push did not finish: run 'git status' and tell your assistant."
echo
echo "Real-time installed. Now run:  bash scripts/update.sh"
