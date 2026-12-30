# ESIAYI platform

A car detailing marketplace with a courtesy car fleet, built on Laravel 13, Postgres, Redis and Filament.

This repo used to hold esiayi.com's CodeCanyon template app. That code is replaced here by a fresh build; its last version is tagged `template-final`, and `master` keeps serving it until the new platform launches.

- **Customers** book detailing at home or at a detailer's unit, and can borrow an ESIAYI car while theirs is in.
- **Detailers** run their business from the `/partner` portal.
- **ESIAYI staff** run the marketplace and the fleet from `/admin`.

## Run it locally

You need Docker. PHP, Composer and Node run inside the containers. The `assets` container rebuilds the site's CSS whenever a view changes.

```sh
cp .env.example .env
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

| What | Where |
|---|---|
| Customer site | http://localhost:8091 |
| Admin panel (staff) | http://localhost:8091/admin |
| Detailer portal | http://localhost:8091/partner |
| Queue dashboard (staff) | http://localhost:8091/horizon |
| Email inbox (Mailpit) | http://localhost:8027 |
| Postgres | 127.0.0.1:54321, database `esiayi`, user and password `esiayi` |

`db:seed` creates the first staff account from `ADMIN_EMAIL` and `ADMIN_PASSWORD`. If the password is empty, it prints a random one once. Locally it also creates two bookable demo detailers (`detailer@esiayi.local` for Bright Detailing, `gleam@esiayi.local` for Gleam Mobile Valeting) and a demo customer with a car (`customer@esiayi.local`), all with the password `password`. Search for a central London postcode such as SW1A 2AA to find them.

Without a `DVLA_API_KEY`, customers type their car's make and colour instead of looking the registration up.

## Tests and code style

```sh
docker compose exec app ./vendor/bin/pest --compact
docker compose exec app ./vendor/bin/pint
```

Tests run against the `esiayi_test` database, which Postgres creates on first start. CI (`.github/workflows/ci.yml`) builds the assets and runs Pint and the tests on every pull request.

## Build phases

| Phase | Status | Done when |
|---|---|---|
| 0. Foundations | Done | Laravel 13 on Postgres and Redis, Horizon and the scheduler, roles, both Filament panels, detailer sign-up with businesses as teams, Sentry wiring, tests and CI. |
| 1. Detailers and catalogue | Done except payouts | A detailer can get approved and set up services, prices per car size, add-ons, hours, vans and bays, time off and documents. Stripe payouts wait for the business's Stripe account. |
| 2. Booking engine | Done | A customer can add a car, find a detailer, see real free times and hold a slot. Detailers and staff see bookings. |
| 3. Payments | Next | Pay with 3-D Secure, confirm by webhook, automatic refunds, payouts after the job, nightly reconciliation. |
| 4. Job day and trust | | Reminders, photos, completion, problem reports, reviews, cancellations. Soft launch. |
| 5. Courtesy cars | | Fleet, licence checks, car offer at checkout, handover and return, deposits and damage charges. |

## Deploying (not set up yet)

Staging and production need:

- a server set up with PHP 8.4, Postgres 17 and Redis, for example with Laravel Forge or Laravel Cloud;
- a queue worker running `php artisan horizon`;
- a cron entry for `php artisan schedule:run` every minute.

In production, set `APP_ENV=production` and `APP_DEBUG=false`, plus `SENTRY_LARAVEL_DSN` for error tracking. Each environment needs its own Stripe keys.
