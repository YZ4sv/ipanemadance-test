---
name: docker-environment
description: Runs this booking app through Docker Compose and host ports from .env. Use when starting the stack, changing WEB_PORT, recreating nginx, or preparing a later deploy on apx.
---

# Docker environment

## Commands

```bash
docker compose up -d --build
docker compose run --rm node
docker compose exec app php artisan test
```

## Ports

Host ports come from `.env`:

- `WEB_PORT` → nginx `:80`
- `FORWARD_DB_PORT` → postgres `:5432`
- `FORWARD_REDIS_PORT` → redis `:6379`
- `FORWARD_CLICKHOUSE_HTTP_PORT` → clickhouse `:8123`

Keep `APP_URL` in sync with `WEB_PORT`. After changing a published port, recreate the service: `docker compose up -d nginx`.

Inside the Compose network PHP always uses `DB_HOST=postgres`, `DB_PORT=5432`, `REDIS_HOST=redis`, `CLICKHOUSE_HOST=clickhouse`.

## Production on apx

Use `docker-compose.prod.yml` and `deploy/prod.sh`. Nginx in Docker binds `127.0.0.1:$WEB_PORT`. Host nginx proxies `ipanemadance.ixlin.net` to that port.
