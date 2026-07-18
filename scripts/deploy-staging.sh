#!/usr/bin/env bash
set -euo pipefail

# NOMS staging deployment helper.
# Review and adapt paths/user/service names on the staging server before running.
# Do not store credentials in this file.

BRANCH="${BRANCH:-release/noms-v1.0.0-rc.1}"
APP_DIR="${APP_DIR:-/var/www/noms-staging}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM_BIN="${NPM_BIN:-npm}"

cd "$APP_DIR"

echo "Entering maintenance mode"
"$PHP_BIN" artisan down --render="errors::503" || true

if [[ "${CONFIRM_BACKUP_DONE:-}" != "yes" ]]; then
  echo "Pre-deployment backup must be created and verified before deployment."
  echo "Set CONFIRM_BACKUP_DONE=yes only after the approved staging backup exists."
  exit 1
fi

echo "Fetching source"
git fetch --all --prune
git checkout "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "Installing PHP dependencies"
"$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --prefer-dist

echo "Installing frontend dependencies"
"$NPM_BIN" ci
"$NPM_BIN" run build

echo "Running migrations"
"$PHP_BIN" artisan migrate --force

echo "Optimizing Laravel"
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

echo "Restarting queues"
"$PHP_BIN" artisan queue:restart || true

echo "Leaving maintenance mode"
"$PHP_BIN" artisan up

echo "Running health checks"
"$PHP_BIN" artisan noms:health-check
"$PHP_BIN" artisan noms:check-production-readiness

echo "Deployment completed"
