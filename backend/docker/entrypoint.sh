#!/usr/bin/env bash
set -e

ROLE="${1:-api}"

APP_DIR="/var/www/html"
TMP_DIR="/tmp/actflow-laravel"

# Defaults (useful in local)
DB_HOST="${DB_HOST:-db}"
DB_USERNAME="${DB_USERNAME:-actflow}"
DB_PASSWORD="${DB_PASSWORD:-actflow}"

wait_for_db() {
  echo "[ActFlow] Waiting for DB at ${DB_HOST}..."
  for i in {1..60}; do
    mysqladmin ping -h"${DB_HOST}" -u"${DB_USERNAME}" -p"${DB_PASSWORD}" --silent && return 0
    sleep 1
  done
  echo "[ActFlow] DB not reachable (continuing anyway)"
  return 0
}

init_app() {
  cd "${APP_DIR}"

  if [ ! -f artisan ]; then
    echo "[ActFlow] Bootstrapping Laravel in temp dir..."
    rm -rf "${TMP_DIR}"

    composer create-project laravel/laravel:^10.0 "${TMP_DIR}" --no-interaction

    cd "${TMP_DIR}"
    echo "[ActFlow] Installing dependencies..."
    composer require laravel/sanctum barryvdh/laravel-dompdf league/flysystem-aws-s3-v3 --no-interaction

    php artisan vendor:publish --provider="Laravel\\Sanctum\\SanctumServiceProvider" --force || true

    echo "[ActFlow] Applying custom overlay..."
    rsync -a /opt/actflow-custom/ ./

    # env
    if [ ! -f .env ]; then
      cp .env.example .env
    fi

    php artisan key:generate --force

    echo "[ActFlow] Syncing app into ${APP_DIR} (preserving storage volume)..."
    rsync -a --delete --exclude "storage/" "${TMP_DIR}/" "${APP_DIR}/"
  fi

  cd "${APP_DIR}"
    mkdir -p storage/framework/{sessions,views,cache} storage/logs bootstrap/cache
    chmod -R 777 storage bootstrap/cache || true
}

post_init_api() {
  php artisan migrate --force || true
  php artisan db:seed --force || true
}

init_app
wait_for_db

case "${ROLE}" in
  api)
    post_init_api
    exec php artisan serve --host=0.0.0.0 --port=8000
    ;;
  scheduler)
    exec php artisan schedule:work
    ;;
  worker)
    exec php artisan queue:work --tries=3 --sleep=1
    ;;
  *)
    exec "$@"
    ;;
esac
