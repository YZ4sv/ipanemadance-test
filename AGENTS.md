# AGENTS.md

Онлайн-запись: Laravel 12 + модульный DDD + Filament 5 + Vue 3 / Telegram Mini App.

## Карта контекстов

Код домена лежит в `src/` (`Src\`), инфраструктура Laravel — в `app/`.

| Контекст | Ответственность |
|---|---|
| `Shared` | VO, Clock, DomainEvent |
| `Identity` | роли admin/master/client, OTP, SMS rate limit |
| `Catalog` | услуги мастера |
| `Schedule` | weekly / shift / overrides |
| `Booking` | слоты, advisory lock, confirm/cancel |
| `Webhook` | HMAC-доставка и mock receiver |
| `Telegram` | initData, bot, inline-кнопки |
| `Telemetry` | маскирование, HTTP/SMS/audit логи, ClickHouse |

Слои контекста: `Domain` → `Application` → `Infrastructure`. HTTP/Filament вызывают Application Actions, не пишут бизнес-правила в контроллерах.

## Роли

- `master` — регистрируется сам, работает только в `/master`, видит свои услуги, график и записи
- `admin` — системный администратор `/admin`, видит всех мастеров, клиентов, записи, audit и системные логи
- `client` — сайт `/b/{slug}`, кабинет `/my`, Telegram Mini App

## Инварианты

- OTP: максимум 5 неверных попыток, затем код невалиден даже при верном `0000`
- Новый OTP аннулирует предыдущий активный код того же телефона
- SMS по номеру: 0с, 1м, 5м, 30м, 1ч, далее 4ч; сброс после 24ч
- SMS по IP: не больше 5 отправок за 60 минут
- Индивидуальная услуга: никаких пересечений активных записей мастера
- Групповая услуга: тот же слот той же услуги, пока `count < max_participants`
- Создание записи: транзакция + `pg_advisory_xact_lock` по мастеру и дате
- HTTP-логи пишутся только после `SensitiveDataMasker`
- Буфер HTTP-логов в PostgreSQL, выгрузка `telemetry:export-http-logs` в ClickHouse

## Команды

```bash
make up
make test
make export-logs
make tg-poll
docker compose exec app php artisan migrate --seed
```

Хостовые порты задаются в `.env`: `WEB_PORT` (nginx), `FORWARD_DB_PORT`, `FORWARD_REDIS_PORT`, `FORWARD_CLICKHOUSE_HTTP_PORT`. `APP_URL` должен совпадать с `WEB_PORT`.

Тестовый OTP: `0000`. Демо-телефоны описаны в README.md.

## Куда смотреть при изменениях

- Новый bounded context: `.cursor/skills/ddd-bounded-context/SKILL.md`
- Панели Filament: `.cursor/skills/filament-dual-panels/SKILL.md`
- OTP, SMS, маскирование, ClickHouse: `.cursor/skills/booking-security-telemetry/SKILL.md`
- Mini App и бот: `.cursor/skills/telegram-miniapp-bot/SKILL.md`
- Docker и прод на apx: `.cursor/skills/docker-environment/SKILL.md`
