#!/bin/bash
set -euo pipefail

DEPLOYPATH="${DEPLOYPATH:-$HOME/gpithotelroomservice.gitsystemng.com/GPITHotelRoomService-main/api}"
REPO_ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SRC="$REPO_ROOT/api"

if [ ! -f "$SRC/artisan" ]; then
  echo "Laravel source api/ is missing from the repository."
  exit 1
fi

if [ ! -f "$DEPLOYPATH/artisan" ]; then
  echo "Live Laravel path is missing: $DEPLOYPATH"
  exit 1
fi

if [ "$(cd "$SRC" && pwd)" = "$(cd "$DEPLOYPATH" && pwd)" ]; then
  echo "Keep the cPanel Git clone outside the live application folder."
  exit 1
fi

if [ ! -f "$DEPLOYPATH/.env" ]; then
  echo "Refusing to deploy because $DEPLOYPATH/.env is missing."
  exit 1
fi

if ! command -v rsync >/dev/null 2>&1; then
  echo "rsync is required for cPanel deployment."
  exit 1
fi

PHP_BIN=""
for candidate in php /usr/local/bin/php /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php; do
  if command -v "$candidate" >/dev/null 2>&1; then
    PHP_BIN="$(command -v "$candidate")"
    break
  fi
  if [ -x "$candidate" ]; then
    PHP_BIN="$candidate"
    break
  fi
done

if [ -z "$PHP_BIN" ]; then
  echo "PHP was not found."
  exit 1
fi

run_composer() {
  if command -v composer >/dev/null 2>&1; then
    composer "$@"
  elif [ -x /opt/cpanel/composer/bin/composer ]; then
    "$PHP_BIN" /opt/cpanel/composer/bin/composer "$@"
  elif [ -f "$HOME/composer.phar" ]; then
    "$PHP_BIN" "$HOME/composer.phar" "$@"
  elif [ -f "$DEPLOYPATH/composer.phar" ]; then
    "$PHP_BIN" "$DEPLOYPATH/composer.phar" "$@"
  else
    echo "Composer was not found. Install Composer or place composer.phar in the home directory."
    exit 1
  fi
}

mkdir -p "$DEPLOYPATH/public/assets" "$DEPLOYPATH/storage/app" "$DEPLOYPATH/storage/framework" "$DEPLOYPATH/storage/logs" "$DEPLOYPATH/bootstrap/cache"

rsync -a \
  --exclude='.env' \
  --exclude='.env.*' \
  --exclude='vendor/' \
  --exclude='storage/app/' \
  --exclude='storage/framework/' \
  --exclude='storage/logs/' \
  --exclude='public/storage' \
  --exclude='bootstrap/cache/*.php' \
  --exclude='composer.phar' \
  "$SRC/" "$DEPLOYPATH/"

rsync -a --delete "$SRC/public/assets/" "$DEPLOYPATH/public/assets/"

cd "$DEPLOYPATH"
run_composer install --no-dev --optimize-autoloader --no-interaction

"$PHP_BIN" artisan migrate --force

if [ ! -e "$DEPLOYPATH/public/storage" ]; then
  "$PHP_BIN" artisan storage:link
fi

"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

chmod -R ug+rwx "$DEPLOYPATH/storage" "$DEPLOYPATH/bootstrap/cache"

echo "Deployed GPIT Hospitality to $DEPLOYPATH"
