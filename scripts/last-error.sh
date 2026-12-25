#!/usr/bin/env bash
# Safe Deal: show the last error of the site in plain text (what exactly went wrong).
#   bash scripts/last-error.sh [how-many-lines]
cd "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
LOG=storage/logs/laravel.log
[ -f "$LOG" ] || { echo "No error log yet. No error has happened."; exit 0; }
# Each error starts with a line like [2026-12-24 17:40:00] production.ERROR: message
LINE=$(grep -n '^\[[0-9-]* [0-9:]*\] [a-z]*\.ERROR' "$LOG" | tail -1 | cut -d: -f1)
[ -n "$LINE" ] || { echo "No ERROR in the log."; exit 0; }
sed -n "${LINE},\$p" "$LOG" | grep -v '^#[0-9]' | head -"${1:-6}"
echo
echo "(Stack lines are hidden. Whole file: $LOG)"
