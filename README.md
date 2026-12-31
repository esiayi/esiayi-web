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

`db:seed` creates the first staff account from `ADMIN_EMAIL` and `ADMIN_PASSWORD`. If the password is empty, it prints a random one once. Locally it also creates a demo staff account (`staff@esiayi.local`, no two-factor), two bookable demo detailers (`detailer@esiayi.local` for Bright Detailing, `gleam@esiayi.local` for Gleam Mobile Valeting) and a demo customer with a car (`customer@esiayi.local`), all with the password `password`. Search for a central London postcode such as SW1A 2AA to find them.

Without a `DVLA_API_KEY`, customers type their car's make and colour instead of looking the registration up.

### Payments locally

Without Stripe keys the site still works up to holding a time, and says online payment isn't switched on. To try paying:

1. Put test-mode keys from a Stripe account in `.env`: `STRIPE_KEY` (pk_test_) and `STRIPE_SECRET` (sk_test_).
2. Pay with Stripe's test card 4242 4242 4242 4242, any future date and any CVC. The page you come back to asks Stripe directly, so the booking confirms even without webhooks.
3. For webhooks too (refunds made in Stripe, disputes, detailer onboarding), run `docker compose --profile stripe up -d stripe` and copy the `whsec_` secret from `docker compose logs stripe` into `STRIPE_WEBHOOK_SECRET`.

The demo detailers have payouts switched on by the seeder and no Stripe account, so they can be booked but are never paid out. The seed also adds a paid booking for the demo customer at 14:00 on the next weekday and a reviewed one from last week. To try Start and Mark done in the detailer portal now, run `php artisan demo:start-soon <reference>` on a paid booking.

The demo customer has an approved driver check and there are two fleet cars, so a unit booking at Bright Detailing can add a courtesy car.

To soft-launch in a few areas, set `LAUNCH_AREAS=SW,SE,W` (postcode areas). Customers elsewhere can join a waitlist.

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
| 3. Payments | Done, needs live keys | Pay with 3-D Secure, confirm by webhook, automatic refunds, payouts after the job, nightly reconciliation, detailer onboarding with Stripe Connect. Waiting for the business's Stripe account and fee decision (15% for now). |
| 4. Job day and trust | Done | Reminders, on the way, before and after photos, completion, problem reports that hold payouts, reviews, customer cancellation by policy, insurance expiry warnings, launch areas with a waitlist. SMS and on-the-day re-pricing are left for later. |
| 5. Courtesy cars | Built, off until insured | Fleet with MOT, insurance and tax checks, driver checks, a car offer at checkout for unit jobs, handover and return with photos, deposit holds and damage charges. Off unless `FLEET_ENABLED=true` (on by default only locally). The driver rules, price and deposit are placeholders for the insurer and owners. Extending a hire when a job overruns waits for job rescheduling. |

## Deploying (not set up yet)

Staging and production need:

- a server set up with PHP 8.4, Postgres 17 and Redis, for example with Laravel Forge or Laravel Cloud;
- a queue worker running `php artisan horizon`;
- a cron entry for `php artisan schedule:run` every minute.

In production, set `APP_ENV=production` and `APP_DEBUG=false`, plus `SENTRY_LARAVEL_DSN` for error tracking. Each environment needs its own Stripe keys.

## Photo credits

The photos in `public/images/photos` are from Unsplash, free to use under the [Unsplash License](https://unsplash.com/license):

- Foam wash: [Willian Cittadin](https://unsplash.com/@_willpic)
- Machine polish and interior detailing: [Luay Barani](https://unsplash.com/@luaybarani)
- Car in a garage: [Ville Kaisla](https://unsplash.com/@villekaisla)
- Tyre cleaning: [Zac Nielson](https://unsplash.com/@zacherynielson)
- Mercedes G-Class: [William Daigneault](https://unsplash.com/@williamdaigneault)

They're atmosphere only. Detailer cards and pages show each detailer's own cover photo, or the paint visual until they add one.
