# ESIAYI platform

A car detailing marketplace (independent detailers sell jobs, ESIAYI takes a fee) with a courtesy car fleet that ESIAYI owns. One Laravel 13 app. The full design is in the "ESIAYI detailing platform design" page; build phases are listed in README.md.

## Running things

Everything runs in Docker; PHP and Composer are not installed on the host. Do not install them.

```sh
docker compose up -d                                  # app :8091, Postgres :54321, Redis :63791, Mailpit :8027, assets watcher
docker compose exec app php artisan <command>
docker compose exec app composer <command>
docker compose exec app ./vendor/bin/pest --compact   # tests, against the esiayi_test database
docker compose exec app ./vendor/bin/pint             # code style
docker compose run --rm assets npm run build          # one-off asset build
```

Before calling a change done: Pint clean and the tests that cover it passing.

Feature tests block real HTTP calls and fake the postcode lookup job. Use `actingAsDetailer()` and `actingAsStaff()` from `tests/Pest.php` to test Filament pages; they set the panel and team the way a request would.

## Conventions

- **Modules live in `app/Domain/<Module>`** (Accounts, Catalogue, Scheduling, Vehicles, Bookings, Search, Payments, Reviews, Fleet), each with its own Models, Enums, Actions and Events. `App\Models\User` stays where Laravel expects it.
- Controllers, Livewire components and Filament pages stay thin and call actions, so the website, the detailer portal and a future API share one copy of each rule.
- Modules use each other's actions and events, never each other's tables.
- Statuses are backed enums cast on the model, and the allowed transitions sit in one place per model.
- **Money** is whole pence in integer columns. Bookings snapshot the prices they were sold at.
- **Times** are stored in UTC (`timestamptz`) and shown in `config('app.display_timezone')` (Europe/London).
- **Double bookings** are refused by Postgres exclusion constraints (btree_gist is enabled), not only by checks in code. `bookings_no_double_booking` covers the statuses in `BookingStatus::blocking()`; a test keeps them in step.
- **Bookings** are only created by `HoldSlot`, which prices the job with `Quote` and picks a free van or bay from `Availability`. Status changes go through `Booking::moveTo()`, which writes `booking_events`. Unpaid holds expire after 15 minutes (`bookings:expire-holds`, every minute).
- **Job day** goes through `JobProgress` (on the way, start with before photos, complete with after photos). Photos live on the private `photos_disk` and are shown through temporary URLs. Completing starts the problem window (`bookings.problem_window_hours`); an open `BookingIssue` holds the payout. Customer cancellation refunds follow `CancellationPolicy`, configured in `bookings.cancellation`. Customers see `BookingStatus::customerLabel()`, never the internal labels.
- **Courtesy cars** (`app/Domain/Fleet`) are off unless `config('fleet.enabled')`. `HoldSlot` reserves a car with `ReserveCourtesyCar` in the booking's transaction; `rentals_no_double_hire` refuses overlapping hires of one car. The car is a booking item that stays with ESIAYI: fees and detailer shares come from the detailing only. `CarHandover` holds the deposit off-session on the card saved at checkout and settles it at return. Driver rules, price and deposit in `config/fleet.php` are placeholders until the insurer sets them.
- Side effects such as email, SMS, Stripe calls and payouts run on the queue (Redis + Horizon), never inside the request.
- **Stripe** is only reached through `App\Domain\Payments\Stripe\StripeGateway`; tests swap in `Tests\Fakes\FakeStripe` with `fakeStripe()`. Every call that moves money passes an idempotency key from `IdempotencyKey::for()`, built from our own record's id and creation time so a database reset never reuses one (`booking-payment-{id}-{created}`, `payout-{id}-{created}`, `refund-{payment}-{created}-{refunded so far}-{amount}`), and every movement is written once to `ledger_entries`. Webhooks are verified, stored once in `stripe_events` and handled by `HandleStripeEvent` on the queue. ESIAYI charges on its own account and pays detailers with transfers (separate charges and transfers).
- **Bigger cars**: when the detailer finds the car is a bigger size than booked, `RequestSizeTopUp` prices the difference from their current prices and the job can't start until the customer pays it or the detailer waives it (`WaiveSizeTopUp`). A `SizeTopUp` is charged and paid out on its own (its own PaymentIntent, charge and transfer), so the booking's payment, refunds and payout sums never change.
- **Texts** go through the `sms` notification channel (`App\Support\Sms`): a notification lists `sms` in `via()` and gives `toSms()`. Only UK mobile numbers get them, they stay within one 160-character message, and they're about the booking only, never marketing. `SMS_DRIVER=log` writes them to the log until a provider is set up; `twilio` sends them. Tests swap in `Tests\Fakes\FakeSms`.
- **Secrets** live only in environment variables. No endpoint returns a secret key.

## Panels and roles

- `/admin` (Filament, `AdminPanelProvider`) is for `role = staff` only.
- `/partner` (Filament, `PartnerPanelProvider`) is for `role = detailer`. Each detailer business is a Filament tenant, joined through `business_members` (owner or staff). Signing up there creates a detailer, then asks them to set up a business.
- Customers use the public website: Blade and Livewire with Tailwind, in `resources/views` and `app/Livewire`, signing in through Fortify at `/login`. Build pages from the shared classes in `resources/css/app.css` (`btn`, `input`, `card`, `chip`, `option`, `container-page`) and Heroicons components; the look is plain and native: system font, black as the one accent, hairlines, no gradients. The three areas share a session, so sign-in redirects go through `App\Http\Responses\IntendedUrl`. Livewire 4 reserves `$this->slots`, so don't name a computed property `slots`.
- `/horizon` is for staff only.
- Both portals take their look from `App\Providers\Filament\PortalLook`: a full-height sidebar (no top bar) that is always night-dark, SPA navigation with hover prefetch, near-black primary buttons and local initials avatars. Build portal widgets and pages as Blade views from Tailwind classes plus the `esy-*` pieces in `resources/css/filament/theme.css` (`esy-card`, `esy-hero`, `esy-label`, `esy-num`) and `App\Filament\Support\Ui` (number plates, avatars, sparklines). Views under `resources/views/filament` are scanned for classes; set `$isLazy = false` on dashboard widgets so they don't flash a placeholder. Closures passed to Filament are filled by parameter name, so call the query `$query`.

Local demo logins (`php artisan migrate:fresh --seed`): admin@esiayi.local, staff@esiayi.local, detailer@esiayi.local, gleam@esiayi.local and customer@esiayi.local. The admin password is set in `.env` (`ADMIN_PASSWORD`); the demo staff, detailers and customer use `password`.
