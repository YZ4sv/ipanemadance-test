---
name: filament-dual-panels
description: Implements Filament screens for the master panel at /master and the system admin panel at /admin. Use when adding resources, pages, widgets, or auth screens in Filament.
---

# Filament dual panels

## Instructions

1. Master UI lives in `app/Filament/Master`, admin UI in `app/Filament/Admin`.
2. Master resources must scope `getEloquentQuery()` to `auth()->id()`. Never rely on UI hiding alone.
3. Admin resources may list all masters, clients, bookings, audit logs, SMS logs, HTTP logs, and webhook deliveries.
4. Mutations that change booking status, schedule, or services should call Application Actions and write audit logs.
5. Auth is phone + OTP via `App\Filament\Auth\PhoneOtpLogin`. Master registration is `/master/register`.
6. After UI changes, open `/master` and `/admin` in the browser and verify role isolation: a master must not enter `/admin`.
