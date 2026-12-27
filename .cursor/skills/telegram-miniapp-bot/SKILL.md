---
name: telegram-miniapp-bot
description: Extends the Vue Telegram Mini App and Telegram bot booking notifications. Use when changing initData auth, Mini App routing, bot polling/webhook, or inline confirm/cancel buttons.
---

# Telegram Mini App and bot

## Instructions

1. The same Vue SPA serves the website and Mini App. Detect Telegram via `window.Telegram.WebApp.initData`.
2. Authenticate Mini App users through `POST /api/v1/auth/telegram` after HMAC validation of initData.
3. `start_param` is the master slug and should open `/b/{slug}`.
4. Bot updates arrive at `POST /api/v1/telegram/webhook` or `php artisan telegram:poll`.
5. New bookings notify linked Telegram accounts with inline buttons `confirm:{uuid}` and `cancel:{uuid}`.
6. Never trust Mini App data without server-side initData validation.
