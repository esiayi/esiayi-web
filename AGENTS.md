# ESIAYI platform

A car detailing marketplace (independent detailers sell jobs, ESIAYI takes a fee) with a courtesy car fleet that ESIAYI owns. One Laravel 13 app. The full design is in the "ESIAYI detailing platform design" page; build phases are listed in README.md.

## Running things

Everything runs in Docker; PHP and Composer are not installed on the host. Do not install them.

```sh
docker compose up -d                                  # app :8091, Postgres :54321, Redis :63791, Mailpit :8027
docker compose exec app php artisan <command>
docker compose exec app composer <command>
docker compose exec app ./vendor/bin/pest --compact   # tests, against the esiayi_test database
docker compose exec app ./vendor/bin/pint             # code style
```

Before calling a change done: Pint clean and the tests that cover it passing.

Feature tests block real HTTP calls and fake the postcode lookup job. Use `actingAsDetailer()` and `actingAsStaff()` from `tests/Pest.php` to test Filament pages; they set the panel and team the way a request would.

## Conventions

- **Modules live in `app/Domain/<Module>`** (Accounts, later Catalogue, Scheduling, Bookings, Payments, Fleet, Reviews, Notifications), each with its own Models, Enums, Actions and Events. `App\Models\User` stays where Laravel expects it.
- Controllers, Livewire components and Filament pages stay thin and call actions, so the website, the detailer portal and a future API share one copy of each rule.
- Modules use each other's actions and events, never each other's tables.
- Statuses are backed enums cast on the model, and the allowed transitions sit in one place per model.
- **Money** is whole pence in integer columns. Bookings snapshot the prices they were sold at.
- **Times** are stored in UTC (`timestamptz`) and shown in `config('app.display_timezone')` (Europe/London).
- **Double bookings** are refused by Postgres exclusion constraints (btree_gist is enabled), not only by checks in code.
- Side effects such as email, SMS, Stripe calls and payouts run on the queue (Redis + Horizon), never inside the request.
- **Secrets** live only in environment variables. No endpoint returns a secret key.

## Panels and roles

- `/admin` (Filament, `AdminPanelProvider`) is for `role = staff` only.
- `/partner` (Filament, `PartnerPanelProvider`) is for `role = detailer`. Each detailer business is a Filament tenant, joined through `business_members` (owner or staff). Signing up there creates a detailer, then asks them to set up a business.
- Customers use the public website (built from Phase 2).
- `/horizon` is for staff only.

Local demo logins (`php artisan migrate:fresh --seed`): admin@esiayi.local, detailer@esiayi.local and customer@esiayi.local. The local password is set in `.env` (`ADMIN_PASSWORD`) for staff, and is `password` for the demo detailer and customer.
