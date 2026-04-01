#!/usr/bin/env bash

set -euo pipefail

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM_BIN="${NPM_BIN:-npm}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-}"
WEB_USER="${WEB_USER:-}"
RUN_MIGRATIONS="${RUN_MIGRATIONS:-1}"
BUILD_FRONTEND="${BUILD_FRONTEND:-1}"
INSTALL_NODE_DEPS="${INSTALL_NODE_DEPS:-1}"
OPTIMIZE_AUTLOADER_FLAG="--optimize-autoloader"

log() {
    printf '[billy-deploy] %s\n' "$1"
}

run_in_app() {
    (
        cd "$APP_DIR"
        "$@"
    )
}

require_file() {
    local path="$1"

    if [[ ! -f "$path" ]]; then
        printf 'Missing required file: %s\n' "$path" >&2
        exit 1
    fi
}

log "Deploying Billy from $APP_DIR"

require_file "$APP_DIR/composer.json"
require_file "$APP_DIR/artisan"
require_file "$APP_DIR/.env"

log "Installing PHP dependencies"
run_in_app "$COMPOSER_BIN" install --no-dev "$OPTIMIZE_AUTLOADER_FLAG" --no-interaction --prefer-dist

if [[ "$INSTALL_NODE_DEPS" == "1" ]]; then
    log "Installing Node dependencies"
    run_in_app "$NPM_BIN" ci
fi

if [[ "$BUILD_FRONTEND" == "1" ]]; then
    log "Building frontend assets"
    run_in_app "$NPM_BIN" run build
fi

log "Clearing stale caches"
run_in_app "$PHP_BIN" artisan optimize:clear

if [[ "$RUN_MIGRATIONS" == "1" ]]; then
    log "Running database migrations"
    run_in_app "$PHP_BIN" artisan migrate --force
fi

log "Caching Laravel configuration"
run_in_app "$PHP_BIN" artisan config:cache
run_in_app "$PHP_BIN" artisan route:cache
run_in_app "$PHP_BIN" artisan view:cache

log "Validating Billy GitHub App configuration"
run_in_app "$PHP_BIN" artisan billy:github-app:check

log "Ensuring writable Laravel directories exist"
run_in_app mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [[ -n "$WEB_USER" ]]; then
    log "Setting writable directory ownership for $WEB_USER"
    chown -R "$WEB_USER" "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
fi

if [[ -n "$PHP_FPM_SERVICE" ]]; then
    log "Reloading PHP-FPM service $PHP_FPM_SERVICE"
    systemctl reload "$PHP_FPM_SERVICE"
fi

log "Billy deploy completed successfully"
