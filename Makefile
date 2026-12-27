.PHONY: up down install migrate seed test export-logs tg-poll logs shell build-assets

up:
	docker compose up -d --build

down:
	docker compose down

install:
	docker compose exec app composer install --no-interaction
	docker compose run --rm node

migrate:
	docker compose exec app php artisan migrate --force

seed:
	docker compose exec app php artisan db:seed --force

test:
	docker compose exec app php artisan test

export-logs:
	docker compose exec app php artisan telemetry:export-http-logs

tg-poll:
	docker compose --profile telegram up -d telegram-poller

logs:
	docker compose logs -f --tail=200

shell:
	docker compose exec app sh

build-assets:
	docker compose run --rm node
