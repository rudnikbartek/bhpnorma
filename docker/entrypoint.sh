#!/bin/sh
# Uruchamiane przy starcie kontenera (przed Apache/PHP-FPM).
set -e
APP=/app

if [ -z "${APP_KEY:-}" ]; then
  echo "BŁĄD: brak zmiennej APP_KEY (32 znaki, ustaw ją w Coolify)." >&2
  exit 1
fi

# Pierwsze uruchomienie: wypełnij puste wolumeny danymi z obrazu.
if [ ! -f "$APP/storage/db/database.sqlite" ]; then
  mkdir -p "$APP/storage/db"
  cp -a /opt/seed/db/database.sqlite "$APP/storage/db/database.sqlite"
fi
if [ -z "$(ls -A "$APP/storage/app" 2>/dev/null)" ]; then
  cp -a /opt/seed/app/. "$APP/storage/app/"
fi

mkdir -p "$APP/storage/framework/cache" "$APP/storage/framework/sessions" "$APP/storage/framework/views" \
         "$APP/storage/cms/cache" "$APP/storage/cms/combiner" "$APP/storage/cms/twig" "$APP/storage/logs" \
         "$APP/storage/temp/public" "$APP/storage/temp/media"
chown -R application:application "$APP/storage"
