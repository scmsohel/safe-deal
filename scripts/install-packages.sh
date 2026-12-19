#!/usr/bin/env bash
# Safe Deal: install the project's PHP and JS packages (Phase 1 of docs/08-roadmap-progress.md).
# Run on the server (or any machine that can reach packagist.org), from the project folder:
#   bash scripts/install-packages.sh
# Safe to run again: packages already installed are skipped by Composer.
# At the end it writes docs/installed-versions.txt, commits and pushes (push may need your Git login).
set -uo pipefail
cd "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
[ -f artisan ] || { echo "Run from the Safe Deal project."; exit 1; }
FAILED=()
req() { echo; echo "==> composer require $*"; composer require "$@" --no-interaction || FAILED+=("$*"); }

# Admin panel (brings Livewire; Alpine ships inside Livewire)
req "filament/filament:^5.0"
[ -f app/Providers/Filament/AdminPanelProvider.php ] || php artisan filament:install --panels --no-interaction || FAILED+=("filament:install")

# Google login
req laravel/socialite
# Activity log, roles and permissions, backups
req spatie/laravel-activitylog spatie/laravel-permission spatie/laravel-backup
# Tests
req --dev pestphp/pest pestphp/pest-plugin-laravel -W
[ -f tests/Pest.php ] || { echo no | ./vendor/bin/pest --init || true; }

# Node (only needed to build CSS and JS)
if ! command -v node >/dev/null; then
  echo; echo "==> Installing Node.js 22"
  curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt-get install -y nodejs || FAILED+=("node")
fi
if command -v npm >/dev/null; then
  echo; echo "==> npm install and build"
  npm install --no-audit --no-fund && npm run build || FAILED+=("npm build")
fi

php artisan migrate --force || FAILED+=("migrate")
php artisan config:clear >/dev/null

{
  echo "Installed on $(date -u +%F) (UTC)"
  echo "PHP $(php -r 'echo PHP_VERSION;')  Node $(node -v 2>/dev/null || echo none)"
  composer show --direct --format=text 2>/dev/null | awk '{print $1" "$2}'
  [ -d node_modules ] && npm ls --depth=0 2>/dev/null | tail -n +2
} > docs/installed-versions.txt

echo
if [ ${#FAILED[@]} -gt 0 ]; then
  echo "SOME STEPS FAILED:"; printf ' - %s\n' "${FAILED[@]}"
  echo "Send the lines above (and the error text above them) to your assistant. Nothing was committed."
  exit 1
fi
git add -A
git commit -m "Install Filament, Socialite, Spatie packages and Pest" && git pull --rebase && git push || echo "Commit done. Push failed: run 'git push' yourself."
echo "All packages installed. See docs/installed-versions.txt"
