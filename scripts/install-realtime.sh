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

# reverb:install publishes config/reverb.php and config/broadcasting.php and adds REVERB_* keys to .env.
# Our routes/channels.php and bootstrap/app.php already have the broadcasting setup.
echo "==> php artisan reverb:install"
php artisan reverb:install --no-interaction || true
[ -f config/reverb.php ] && [ -f config/broadcasting.php ] || FAILED+=("reverb:install did not create config/reverb.php and config/broadcasting.php")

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
