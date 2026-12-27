# Сервис онлайн-записи

Прототип сервиса онлайн-записи для сервисного бизнеса: мастер настраивает услуги и расписание, клиент записывается по ссылке или через Telegram Mini App.

## Стек

- Laravel 12, PHP 8.4, модульный DDD в `src/`
- Filament 5: кабинет мастера `/master` и админка системы `/admin`
- Vue 3 + Pinia + Vue Router + Tailwind: сайт и Telegram Mini App
- PostgreSQL 16, Redis, ClickHouse
- Docker Compose

Filament 3 из исходного плана недоступен из‑за security advisory у зависимости `openspout/openspout` 4.x. Установлен Filament 5, актуальный для Laravel 12.

## Запуск

```bash
cp .env.example .env
docker compose up -d --build
docker compose run --rm node
```

Порт веб-сервера задаётся в `.env`:

```env
WEB_PORT=8099
APP_URL=http://localhost:8099
```

Приложение: http://localhost:8099 (или другой `WEB_PORT`). После смены порта пересоздайте nginx: `docker compose up -d nginx`.

Прод на apx: `docker-compose.prod.yml`, контейнерный nginx слушает `127.0.0.1:$WEB_PORT`, хостовый nginx проксирует домен. Скрипт: `deploy/prod.sh`. Домен: `https://ipanemadance.ixlin.net`.

Демо-вход (код всегда `0000`):

| Роль | Телефон | Куда входить |
|---|---|---|
| Администратор системы | +79990000000 | /admin |
| Мастер Анна, недельный график | +79991111111 | /master, запись: /b/anna |
| Мастер Игорь, график 2/2 | +79992222222 | /master, запись: /b/igor |
| Клиент | +79993333333 | /login |

Полезные команды:

```bash
make up
make test
make export-logs
make tg-poll
```

Telegram: задайте `TELEGRAM_BOT_TOKEN` и `TELEGRAM_BOT_USERNAME`. Для локального демо без webhook:

```bash
docker compose --profile telegram up -d telegram-poller
```

Привязка Telegram: `/link +7999...`

Webhook мастера по умолчанию указывает на локальный mock: `/api/v1/webhook-receiver/mock`.

## Архитектура

Bounded contexts в `src/`: Shared, Identity, Catalog, Schedule, Booking, Webhook, Telegram, Telemetry.

Критичные правила:

- OTP: 5 неверных попыток аннулируют код
- SMS: ступенчатый cooldown по номеру и не больше 5 SMS в час с одного IP
- Бронирование сериализуется через `pg_advisory_xact_lock`
- HTTP-логи маскируют телефоны и секреты, раз в сутки уезжают в ClickHouse

Подробности для дальнейшей разработки: [AGENTS.md](AGENTS.md).

## Тесты

```bash
docker compose exec app php artisan test
```

## ИИ и время

- Инструменты: Grok / Cursor, генерация каркаса Laravel, доменного кода, панелей Filament, SPA и тестов
- Оценка фактического времени: около 3–4 часов на прототип с расширенным ТЗ

## Что можно развить дальше

- Боевой SMS-провайдер вместо mock
- Публичный HTTPS и Telegram webhook
- Более богатый календарный UI в кабинете мастера
