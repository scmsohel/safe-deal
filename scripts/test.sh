#!/usr/bin/env bash
# Safe Deal: run the tests safely on a server.
#   bash scripts/test.sh            all tests
#   bash scripts/test.sh --filter Profile
# The live site uses cached config, which would make tests use the REAL database.
# This script clears the cache, runs the tests on the in-memory test database,
# then puts the cache back for the live site.
set -uo pipefail
cd "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# Route/view caches can be older than the code (a new page would give 404), so clear them too.
php artisan config:clear >/dev/null
php artisan route:clear >/dev/null
php artisan view:clear >/dev/null
./vendor/bin/pest "$@"
CODE=$?
if [ "$(grep -E '^APP_ENV=' .env | cut -d= -f2)" = "production" ]; then
  php artisan config:cache >/dev/null
  php artisan route:cache >/dev/null
  php artisan view:cache >/dev/null
fi
exit $CODE
