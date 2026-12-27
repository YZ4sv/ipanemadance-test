#!/usr/bin/env bash
# Деплой онлайн-записи на VDS (тот же приём, что upvia/uyt).
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/ipanemadance}"
COMPOSE_PROJECT_NAME="${COMPOSE_PROJECT_NAME:-ipanemadance}"
COMPOSE=(docker compose -f docker-compose.prod.yml --project-name "$COMPOSE_PROJECT_NAME")

if [[ ! -d "$APP_DIR" ]]; then
    echo "Missing $APP_DIR — create it on the server before deploying." >&2
    exit 1
fi

if [[ ! -f "$APP_DIR/.env" ]]; then
    echo "Missing $APP_DIR/.env — copy .env.example, set production values, then retry." >&2
    exit 1
fi

env_value() {
    local key="$1"
    grep -E "^${key}=" "$APP_DIR/.env" | tail -n1 | cut -d= -f2- | tr -d '"' | tr -d "'" || true
}

require_env() {
    local key="$1"
    local value
    value="$(env_value "$key")"
    if [[ -z "$value" ]]; then
        echo "Missing ${key} in $APP_DIR/.env" >&2
        exit 1
    fi
}

app_env="$(env_value APP_ENV)"
app_debug="$(env_value APP_DEBUG)"
app_key="$(env_value APP_KEY)"
db_connection="$(env_value DB_CONNECTION)"

if [[ "$app_env" != "production" ]]; then
    echo "APP_ENV in $APP_DIR/.env must be production (got: ${app_env:-empty})." >&2
    exit 1
fi

if [[ "$app_debug" != "false" ]]; then
    echo "APP_DEBUG in $APP_DIR/.env must be false." >&2
    exit 1
fi

if [[ "$app_key" != base64:* ]]; then
    echo "APP_KEY in $APP_DIR/.env is empty. Generate one and paste it before deploying." >&2
    exit 1
fi

if [[ "$db_connection" != "pgsql" ]]; then
    echo "DB_CONNECTION in $APP_DIR/.env must be pgsql." >&2
    exit 1
fi

require_env DB_DATABASE
require_env DB_USERNAME
require_env DB_PASSWORD
require_env WEB_PORT

export WWWUSER="$(id -u)"
export WWWGROUP="$(id -g)"
export COMPOSE_BAKE=false
export DOCKER_BUILDKIT=0

if [[ -n "${CI_PROJECT_DIR:-}" ]]; then
    rsync -a --delete \
        --exclude '.env' \
        --exclude '.git' \
        --exclude 'storage/app' \
        --exclude 'storage/logs' \
        --exclude 'storage/framework/cache' \
        --exclude 'storage/framework/sessions' \
        --exclude 'storage/framework/views' \
        --exclude 'vendor' \
        --exclude 'node_modules' \
        --exclude 'public/build' \
        --exclude 'public/storage' \
        --exclude 'public/css/filament' \
        --exclude 'public/js/filament' \
        --exclude 'public/fonts/filament' \
        --exclude 'bootstrap/cache' \
        "${CI_PROJECT_DIR}/" "${APP_DIR}/"
fi

mkdir -p \
    "$APP_DIR/storage/app/public" \
    "$APP_DIR/storage/app/private" \
    "$APP_DIR/storage/framework/cache/data" \
    "$APP_DIR/storage/framework/sessions" \
    "$APP_DIR/storage/framework/views" \
    "$APP_DIR/storage/logs" \
    "$APP_DIR/bootstrap/cache" \
    "$APP_DIR/public/build"

cd "$APP_DIR"

ensure_library_image() {
    local image="$1"

    if docker image inspect "$image" >/dev/null 2>&1; then
        echo "Using local Docker image ${image}"
        return 0
    fi

    local name="${image%%:*}"
    local tag="${image#*:}"
    if [[ "$name" == "$image" ]]; then
        tag="latest"
    fi

    local mirror="mirror.gcr.io/library/${name}:${tag}"
    echo "Docker image ${image} is missing; pulling ${mirror}"

    local attempt
    for attempt in 1 2 3; do
        if docker image inspect "$image" >/dev/null 2>&1; then
            echo "Using local Docker image ${image}"
            return 0
        fi
        if docker pull "$mirror"; then
            docker tag "$mirror" "$image"
            return 0
        fi
        echo "Pull ${mirror} failed (attempt ${attempt}/3)." >&2
        if [[ "$attempt" -lt 3 ]]; then
            sleep 5
        fi
    done

    echo "Mirror failed; pulling ${image} from Docker Hub." >&2
    docker pull "$image"
}

ensure_library_image php:8.4-fpm-bookworm
ensure_library_image composer:2
ensure_library_image nginx:1.27-alpine
ensure_library_image postgres:16-alpine
ensure_library_image redis:7-alpine
ensure_library_image node:22-bookworm-slim

if ! docker image inspect clickhouse/clickhouse-server:24.8 >/dev/null 2>&1; then
    docker pull clickhouse/clickhouse-server:24.8
fi

"${COMPOSE[@]}" build app

if ! "${COMPOSE[@]}" up -d --remove-orphans --wait --wait-timeout 180; then
    echo "compose up failed; postgres, redis and clickhouse logs:" >&2
    "${COMPOSE[@]}" logs postgres redis clickhouse --tail 80 >&2 || true
    exit 1
fi

find "$APP_DIR/bootstrap/cache" -type f -name '*.php' -delete

"${COMPOSE[@]}" run --rm --no-deps \
    -e COMPOSER_ALLOW_SUPERUSER=1 \
    -e XDEBUG_MODE=off \
    app \
    composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

rm -rf "$APP_DIR/node_modules"

docker run --rm \
    -u "$(id -u):$(id -g)" \
    -e HOME=/tmp \
    -e npm_config_cache=/tmp/npm-cache \
    -v "$APP_DIR":/app \
    -w /app \
    node:22-bookworm-slim \
    bash -c "npm ci && npm run build"

"${COMPOSE[@]}" restart app worker scheduler nginx

"${COMPOSE[@]}" exec -T app php artisan optimize:clear
"${COMPOSE[@]}" exec -T app php artisan migrate --force
"${COMPOSE[@]}" exec -T app php artisan db:seed --force
"${COMPOSE[@]}" exec -T app php artisan storage:link --force
"${COMPOSE[@]}" exec -T app php artisan filament:assets
"${COMPOSE[@]}" exec -T app php artisan config:cache
"${COMPOSE[@]}" exec -T app php artisan view:cache
"${COMPOSE[@]}" restart worker scheduler nginx

web_port="$(env_value WEB_PORT)"
ok=0
for _ in $(seq 1 30); do
    if curl -fsS "http://127.0.0.1:${web_port}/up" >/dev/null 2>&1; then
        ok=1
        break
    fi
    sleep 2
done

"${COMPOSE[@]}" ps

if [[ "$ok" != 1 ]]; then
    echo "GET /up did not respond on 127.0.0.1:${web_port} within 60s." >&2
    "${COMPOSE[@]}" logs app nginx --tail 80 >&2 || true
    exit 1
fi

echo "Deploy finished. /up responds on 127.0.0.1:${web_port}."
