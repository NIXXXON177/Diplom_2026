# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Laravel 12 information system for a shopping mall (ТРЦ «Европейский»): planning advertising traffic on digital screens and managing commercial event zones. The UI, seed data, and code comments are in Russian — match this when adding user-facing strings or comments.

## Commands

```bash
composer run dev      # runs server + queue listener + pail logs + vite concurrently (primary dev command)
composer run test     # clears config cache, then runs the full PHPUnit suite
composer run setup    # install deps, copy .env, key:generate, migrate, npm build

php artisan test --filter=SomeTest        # run a single test
php artisan test tests/Feature/Foo.php    # run one file
php artisan migrate:fresh --seed          # rebuild DB with demo data (see DatabaseSeeder)
./vendor/bin/pint                         # format PHP (Laravel Pint)
npm run dev                               # vite only
```

The default DB is SQLite (`database/database.sqlite`). Tests run against an in-memory SQLite DB with `sync` queue and `array` mail (configured in `phpunit.xml`) — no external services needed.

## Roles & access control

Three roles seeded in `roles` table, checked via `User::isAdmin()/isTenant()/isOperator()`:

- **admin** — full management panel under `/admin/*` (`AdminMiddleware`).
- **tenant** — external advertiser; self-service portal under `/organization/*` (`OrganizationMiddleware`).
- **operator** — internal staff; playlist/schedule operator tools under `/dashboard`, `/screens`, `/playlists`, etc. (`InternalStaffMiddleware`, which permits admin OR operator).

Middleware aliases (`admin`, `organization`, `internal.staff`) are registered in `bootstrap/app.php`. There is **no** Laravel default auth scaffolding — auth is hand-rolled in `app/Http/Controllers/Auth/` (web) and `app/Http/Controllers/Api/AuthController.php` (Sanctum tokens).

## Architecture

The codebase is organized by **audience**, not just by type. The same domain models are exposed through three parallel controller stacks, each with its own routes and access rules:

- `app/Http/Controllers/Admin/` → `/admin/*` web routes (management, analytics, reports, moderation).
- `app/Http/Controllers/Organization/` → `/organization/*` web routes (tenant self-service: ad requests, event requests, payments).
- `app/Http/Controllers/Api/` → `/api/v1/*` Sanctum-authenticated REST API, serializing through `app/Http/Resources/`.
- `app/Http/Controllers/InternalToolController.php` → operator tooling (one fat controller backing the `/dashboard` internal staff routes).

When changing domain behavior, check whether the same operation exists across more than one of these stacks.

### Core domain flow

A tenant uploads a `MediaFile` (moderated: `media_statuses`) and submits a **ScreenBooking** — the central entity representing a slot of advertising airtime on a `Screen` for a date range at `plays_per_day`. Separately, tenants book physical `Zone`s for `Event`s via **ZoneBooking**. Bookings carry a polymorphic `Payment` (`morphMany`).

Two model-event side effects on `ScreenBooking` (in `booted()`):
1. Saving/deleting bumps `screen.playlist_version`.
2. `PlaylistSyncService::syncFromBooking()` keeps a `PlaylistItem` in sync with the booking (creates the screen's `Playlist` if needed, deletes the item when media is removed).

So a screen's playlist is **derived from confirmed bookings**, not edited directly. Don't write `PlaylistItem` rows by hand for bookings — go through the service.

### Services (`app/Services/`)

- `ScreenAirtimeCalculator` — capacity planning: seconds/day a booking consumes (`plays_per_day × media.duration_sec`), per-day used/remaining against `screen.daily_ad_capacity_sec` (default 7200), and overbooking detection. Only `pending` + `confirmed` bookings count toward capacity. Use this for any "does this fit?" logic rather than recomputing.
- `ScheduleService` — resolves active `ScheduleSlot`s for a screen at a moment (by `days_of_week` JSON + time window).
- `PlaylistSyncService`, `VideoImportService` — playlist derivation and media folder import.

### Other conventions

- **Activity logging** via `spatie/laravel-activitylog`: models use the `LogsActivity` trait with a `getActivitylogOptions()` returning Russian event descriptions. Surfaced in the admin `activity-log` routes.
- **Status fields** are mixed: `Event`/`MediaFile` use FK lookup tables (`event_statuses`, `media_statuses`); `ScreenBooking`/`ZoneBooking` use plain string columns (`pending`, `confirmed`, etc.).
- `app/helpers.php` (autoloaded via composer `files`): `present()` / `present_date()` for null-safe display formatting in Blade — prefer these over raw echo for nullable values.
- Notifications (`app/Notifications/`) are queued (DB queue) — booking/media status changes email tenants; a queue worker must run for delivery (`composer run dev` starts one).
- Frontend: Blade + Tailwind v4 (via `@tailwindcss/vite`), Vite entry points `resources/css/app.css` and `resources/js/app.js`, `@` aliased to `resources/js`. Panzoom is used for the interactive mall map.
