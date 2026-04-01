#!/usr/bin/env bash

set -euo pipefail

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
PHP_BIN="${PHP_BIN:-php}"
GIT_BIN="${GIT_BIN:-git}"
REMOTE_NAME="${REMOTE_NAME:-origin}"
BRANCH_NAME="${BRANCH_NAME:-main}"

log() {
    printf '[billy-production-deploy] %s\n' "$1"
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

log "Starting Billy production deploy in $APP_DIR"

require_file "$APP_DIR/artisan"
require_file "$APP_DIR/.env"
require_file "$APP_DIR/composer.json"

log "Fetching latest changes from $REMOTE_NAME/$BRANCH_NAME"
run_in_app "$GIT_BIN" fetch "$REMOTE_NAME" "$BRANCH_NAME"

log "Checking out $BRANCH_NAME"
run_in_app "$GIT_BIN" checkout "$BRANCH_NAME"

log "Pulling latest $BRANCH_NAME changes"
run_in_app "$GIT_BIN" pull --ff-only "$REMOTE_NAME" "$BRANCH_NAME"

log "Clearing Laravel caches"
run_in_app "$PHP_BIN" artisan optimize:clear
run_in_app "$PHP_BIN" artisan config:clear

log "Billy production deploy completed successfully"
