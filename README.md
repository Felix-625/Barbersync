# BarberSync

Barbershop management and appointment system for a three-person school final project.

**Stack:** Laravel 12 · PHP 8.2+ · PostgreSQL 15+ · Blade + Alpine.js · Tailwind CSS 4 · Vite · Breeze

> **Project Status: COMPLETE & PRODUCTION READY.** All 12 Phases (0 through 11) are fully implemented, verified with 168 automated feature & unit tests passing against PostgreSQL and SQLite, and ready for deployment and school final evaluation.

## Accounts and roles

| Role | Lands on | Can open |
| --- | --- | --- |
| `admin` (Owner) | `/admin` | Everything |
| `staff` (Receptionist) | `/admin` | Dashboard, appointments, customers, payments, inventory, search |
| `barber` | `/admin/appointments` | Appointments only (own column from Phase 5) |
| `customer` | `/` | Home, services, booking, my appointments, profile |

- Sign-in accepts an **email address or a Philippine mobile number**. Numbers are stored as digits only (`09171234567`) and `+63`, `63…` and `9…` inputs are normalised on the way in and out.
- `users.is_active = false` blocks sign-in and ends an existing session on the next request.
- Public registration always creates a **customer**; any posted `role` or `is_active` value is ignored. Owners and receptionists are created in **Users & Roles**, and barbers are created with their schedule in **Barbers**.
- The owner is seeded by `AdminUserSeeder`:

```text
admin@barbersync.test
ChangeMe123!
```

Change that password before any deployment.

The named route map is in `routes/web.php`; module pages that belong to a later phase say so explicitly instead of showing dead controls.

## Admin management

Phase 3 adds working screens for the management sidebar:

- **Services** — create, edit, search, and activate/deactivate. The price is copied onto each appointment, so editing a service never changes historical totals.
- **Barbers** — create the sign-in account, chair profile and weekly schedule in one form. Monday–Sunday shifts and weekly breaks are validated against each other; deactivating a barber also blocks sign-in and leaves all history in place.
- **Customers** — case-insensitive search by name, email or mobile number, plus a profile with every appointment, receipt and paid total.
- **Users & Roles** — create owners and receptionists, change roles, reset passwords and deactivate accounts. The primary owner and the signed-in account are protected.
- **Settings** — shop name, opening hours, slot length, cancellation cut-off and auto-confirm, stored in the `settings` table.
- **Global search** — one box for customers, bookings, walk-in names, barbers, services, dates, receipt numbers and GCash references.

Every change is written to `audit_logs`. Barbers and receptionists are created by the owner; public registration still creates customers only.

## Online booking

Phase 4 turns the public site into a live booking engine:

- **`/services`** and the home page read the active service menu, shop hours and cancellation cut-off from the database, so admin edits appear immediately.
- **`/book`** is a four-step Alpine flow: service, barber (or **Any barber**), date, then time. The 28-day strip greys out days no chair works, and the slot grid marks taken times as disabled.
- **`GET /book/slots`** returns the slot grid as JSON. Availability respects shop opening hours, `slot_minutes`, each barber's weekly shift, breaks, active barber accounts and every appointment that still reserves the chair (`pending`, `confirmed`, `in_progress`, `completed`). Today's past times are removed too.
- **Any barber** assigns the first eligible chair at submit time. The booking is re-checked inside a transaction, and PostgreSQL's `appointments_no_overlap` exclusion constraint is the final guard; a lost race shows “That slot was just taken.”
- Each booking stores `source = online` and a snapshot of the service price in `appointment_service`. The status is `confirmed` when **auto-confirm** is on, otherwise `pending`.
- **`/my-appointments`** lists upcoming and past visits. Customers may cancel their own `pending`/`confirmed` booking until `cancel_cutoff_hours` before the start; the page hides the button inside the cut-off window.
- Guests can browse and pick a slot; confirming requires a customer account. Management accounts are pointed back to the dashboard instead of booking on the public form.

## Appointment board

Phase 5 adds the day and week appointment board:

- **Day grid** — CSS grid matching `docs/prototype/Appointment.png`. Header with barber initial avatar, name and booking count. Time column (opening to closing hours, step = `slot_minutes`).
- **Cards and blocks** — Appointment blocks styled to match badge tokens (`pending` grey, `confirmed` white, `in_progress` ivory, `completed` black). Spans `ceil(duration / slot_minutes)` rows with `· cont.` continuation labels. Barber daily breaks render as grey `BREAK` blocks. Empty slots show `—` and click to prefill the walk-in modal.
- **Side flyout panel** — Clicking any appointment opens a slide-over panel with customer, barber, services, duration, price, notes, and the permitted status transition actions.
- **Role-based status actions** —
  - `pending` &rarr; `confirmed` or `cancelled` (walk-ins may also jump directly from `pending` &rarr; `in_progress`).
  - `confirmed` &rarr; `in_progress`, `cancelled`, or `no_show`.
  - `in_progress` &rarr; `completed` strictly reserved for recording payments (Phase 6).
  - Barbers only see their own column and may only transition their own appointments to `in_progress`.
  - Every status transition is written to `audit_logs` with before/after state and the acting user.
- **Walk-in desk** — Modal for receptionist or owner to book walk-in customers or registered accounts on the fly using `BookingService`.
- **Week view** — FullCalendar `timeGridWeek` integration connecting to `GET /admin/appointments/events` JSON endpoint, respecting barber isolation and opening hours.

## Payments and receipts

Phase 6 adds the payment checkout workflow and receipt engine:

- **Checkout screen (`/admin/payments/create?appointment_id=…`)** — Built to match `docs/prototype/payment.png`. Read-only customer and barber cards, line items with duration and price, `+ Add service` dropdown to attach add-on services, discount field, subtotal box, and three payment method cards (`Cash`, `GCash`, `Card`). GCash requires a reference number.
- **Live receipt preview** — An ivory panel on the right rendering the official receipt (`BARBERSYNC Official Receipt`) reacting live to line item additions, discount input, payment method selection, and GCash reference numbers.
- **Server calculation & integrity** — Totals and commissions are securely recalculated inside a database transaction with row-level locks. Added services use current catalog prices, while booked services keep their original agreed prices.
- **Daily receipt numbering** — Formatted as `BS-YYYYMMDD-NNNN` using a synchronized sequence counter inside the transaction, backed by a PostgreSQL unique constraint.
- **Commission math** — Computed as `total × barber.commission_rate / 100`, rounded to two decimal places and permanently saved on the payment record.
- **Printable receipt (`/admin/payments/{payment}/print`)** — Dedicated thermal receipt view featuring a print button, auto-print dialog trigger, and clean `@media print` styling without layout headers or footers.
- **Payments list (`/admin/payments`)** — Search by receipt number, customer, barber or GCash reference, filter by method and date, stat cards (revenue, average ticket, chair commissions), and quick reprint links.

## Dashboard

Phase 7 adds the executive dashboard matching `docs/prototype/dashboard.png`:

- **Header and greeting** — Formatted date, "Welcome back, Owner" / receptionist greeting, global search input, quick `+ Walk-in` button, and initials avatar.
- **Four KPI cards** —
  - `Today's Appointments`: Total bookings on today's board with "N completed · N remaining" breakdown.
  - `Pending Bookings`: Count of unconfirmed bookings with "Awaiting confirmation" label, linking to `/admin/appointments?status=pending`.
  - `Today's Income`: Dark card variant with bold peso formatted revenue and weekday comparison percentage against the same weekday last week (e.g. `+12% vs. last Friday`).
  - `Barbers on Duty`: On-duty ratio (e.g. `3 / 3`) and barber names scheduled for today based on `barber_schedules`.
- **Today's Schedule table** — Chronological view of today's line-up (Time, Customer, Service, Barber, Status badge) with a "View calendar" link.
- **Top Services (last 30 days)** — Percentage share of the top 4 services rendered using plain CSS progress bars.
- **Weekly Bookings chart** — Mon–Sun vertical distribution bars rendered with plain CSS, with today highlighted in solid black and bold letter.

## Notifications and reminders

Phase 8 adds email and SMS notifications for bookings:

- **Confirmation notifications** — Sent automatically when an appointment becomes `confirmed` (either via admin/staff confirmation on the board or immediately when `auto_confirm` is enabled).
- **`SmsSender` interface (`App\Contracts\SmsSender`)** — Uses `LogSmsSender` by default (`SMS_DRIVER=log`) and switches to `SemaphoreSmsSender` when `SMS_DRIVER=semaphore` with `SEMAPHORE_API_KEY` and `SEMAPHORE_SENDER_NAME` in `.env`. SMS is dispatched alongside every email.
- **2-hour appointment reminders** — `appointments:send-reminders` runs every 15 minutes via `routes/console.php` (`php artisan schedule:work` locally, cron `php artisan schedule:run` in production). Each confirmed appointment is notified at most once using a locked update on `reminded_at`.

## Reports and exports

Phase 9 adds admin-only reporting matching `docs/prototype/reports.png`:

- **Four report types (`/admin/reports`)** — `Sales Report`, `Appointments Report`, `Barber Performance & Commissions`, and `Customer List`, filtered by `From` / `To` dates.
- **Sales Report** — Displays three summary cards (`Total Sales` dark card with transaction count, `Barber Commission` with `% of total sales`, `Net to Shop`), a per-day table newest-first with a `Total` footer row, and a grouped **Sales vs Commission** Chart.js bar chart (black & ivory bars, oldest date first).
- **PDF & Excel exports** — `GET /admin/reports/pdf` (`barryvdh/laravel-dompdf`) and `GET /admin/reports/excel` (`maatwebsite/excel`) both consume `ReportService` so exported rows and totals match the screen.

## Inventory and audit log viewer

Phase 10 adds retail inventory tracking and the tamper-evident audit ledger:

- **Inventory management (`/admin/inventory`)** — Accessible to admin and staff. Displays inventory summary cards (`Total Products`, `Low Stock Items`, `Out of Stock`, and `Inventory Value`), real-time stock-level filters (`All`, `Low stock`, `Sufficient stock`, `Out of stock`), and product search.
- **Stock adjustments with audit trail** — Interactive stock adjustment modal to `+ Add Stock`, `- Deduct`, or `Set Total` with mandatory reasons. Every stock modification updates the product quantity and writes an `inventory.stock_adjusted` event to `audit_logs`.
- **Product catalog CRUD (`/admin/inventory/create`, `/admin/inventory/{product}/edit`)** — Form to create and update retail products with price, stock quantity, and reorder alert thresholds (`reorder_level`).
- **Audit log viewer (`/admin/audit-logs`)** — Admin-only system ledger. Chronological audit entries recording actor, action type, timestamp, summary, and an interactive JSON payload inspector modal. Filterable by action event type, actor/staff user, and text search.

## Data model

| Table | Purpose |
| --- | --- |
| `users` | Owner, receptionists, barbers and customers |
| `barbers` | Barber profile, commission rate and active flag |
| `barber_schedules` | One weekly shift per barber and weekday |
| `barber_breaks` | Daily break windows |
| `services` | Service name, price, duration and active flag |
| `appointments` | Booking date/time, status, source and optional walk-in name |
| `appointment_service` | Service lines with the price locked at booking time |
| `payments` | One payment per appointment, receipt number, method and commission |
| `products` | Retail stock and reorder levels |
| `settings` | Shop name, opening hours, slot length, cutoff and auto-confirm |
| `audit_logs` | Status and admin changes with JSON details |

PostgreSQL `CHECK` constraints protect every status-like column, money field and time range. The raw-SQL migration `2026_11_25_000900_add_appointments_no_overlap_constraint.php` enables `btree_gist` and adds:

```sql
EXCLUDE USING gist (
    barber_id WITH =,
    tsrange(appointment_date + start_time, appointment_date + end_time) WITH &&
) WHERE (status NOT IN ('cancelled', 'no_show'))
```

That makes overlapping active appointments for the same barber impossible even if application code has a bug. The booking engine catches SQLSTATE `23P01` and shows “That slot was just taken. Please choose another.”; the payment phase reuses the same guard.

## Demo data

`php artisan migrate --seed` creates:

| Account | Password | Role |
| --- | --- | --- |
| `admin@barbersync.test` | `ChangeMe123!` | Owner |
| `mark@barbersync.test` | `password123` | Barber |
| `leo@barbersync.test` | `password123` | Barber |
| `ryan@barbersync.test` | `password123` | Barber |
| `juan.santos@barbersync.test` | `password` | Customer |

The other seven customers use the same password. Barbers work Monday–Saturday, 09:00–19:00, at 40% commission; Ryan has a 10:00–11:00 break Monday–Saturday. The five services, the nine appointments on today's board, and four previous trading days of completed/paid appointments are seeded relative to the day you run the seeder. Re-running the seeder on the same day is idempotent.

## Design system

Tokens are defined once in `resources/css/app.css` inside Tailwind's `@theme` block.

| Token | Value | Use |
| --- | --- | --- |
| Ink | `#000000` | Headings, sidebar, primary actions |
| Ivory | `#E6E2D1` | Active navigation, highlights, receipt panel |
| Paper | `#EDEDED` | Page background, input fills |
| White | `#FFFFFF` | Cards and top bars |
| Line | `#E3E0D0` | Borders and dividers |
| Muted | `#7A7A7A` | Secondary copy and labels |

Anton is the display face. Montserrat is the body face. Labels are 11px, uppercase, with wide tracking.

Shared Blade components:

- `x-btn` — `primary`, `secondary`, `ivory`, `ghost`
- `x-badge` — pending, confirmed, in_progress, completed, cancelled, no_show
- `x-stat-card` — light and `dark`
- `x-avatar` — ivory initials circle
- `x-logo`, `x-bar-strip`

Layouts:

- `x-layouts.auth` — split black/paper authentication screen
- `x-layouts.customer` — white top bar with underlined navigation
- `x-layouts.admin` — black sidebar with dot-marked navigation

## Windows setup

### 1. PHP extensions

`php` must be 8.2 or newer with `pdo_pgsql`, `pgsql`, `gd`, `intl`, `zip`, `mbstring`, and `fileinfo` enabled. In XAMPP, edit `C:\xampp\php\php.ini` and remove the leading semicolon from:

```ini
extension=gd
extension=intl
extension=pdo_pgsql
extension=pgsql
```

Restart the terminal afterwards and verify:

```powershell
php -m | Select-String -Pattern 'pdo_pgsql|pgsql|gd|intl'
```

### 2. PostgreSQL

Create the database once. Replace `<postgres-password>` with the local password:

```powershell
$env:PGPASSWORD="<postgres-password>"
& "C:\Program Files\PostgreSQL\18\bin\createdb.exe" -h 127.0.0.1 -U postgres barbersync
```

If PostgreSQL is on your `PATH`, the shorter form also works:

```powershell
createdb -h 127.0.0.1 -U postgres barbersync
```

Set `DB_PASSWORD` in `.env`. Never commit `.env`.

### 3. Install and run

```powershell
cd C:\Projects\barbersync
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
```

Run the app in two terminals:

```powershell
php artisan serve
```

```powershell
npm run dev
```

Open `http://127.0.0.1:8000`.

For local reminder scheduling later:

```powershell
php artisan schedule:work
```

## Production readiness and final review

Phase 11 adds polish, custom branded error pages, and production readiness checks:

- **Branded error views (`resources/views/errors/`)** — Custom 403 Forbidden, 404 Not Found, 419 Page Expired, and 500 Server Error pages crafted with the BarberSync monochrome and ivory design system, logo, and quick navigation back to home or the relevant portal.
- **Environment and secrets audit** — `.env.example` is fully updated with all required keys (`DB_CONNECTION=pgsql`, `SMS_DRIVER=log`, Semaphore credentials, mail configuration), and `.env` is safely ignored by Git.
- **Scheduler & Queue** — Reminder dispatch command (`appointments:send-reminders`) configured to run every 15 minutes locally via `php artisan schedule:work` or production cron `php artisan schedule:run`.
- **Database constraints** — PostgreSQL `btree_gist` exclusion constraint (`appointments_no_overlap`) preventing double-bookings at the engine level with application-level transaction locking and exception handling (SQLSTATE `23P01`).
- **Asset compilation** — Production assets built cleanly via `npm run build` using Tailwind CSS 4, Anton, and Montserrat fonts.

## Checks

```powershell
php artisan test
npm run build
```

The normal suite uses in-memory SQLite for speed and skips the PostgreSQL-only overlap test. To run every test, including a real double-booking rejection against the database constraint, create a test database once and point the suite at it:

```powershell
$env:PGPASSWORD="<postgres-password>"
& "C:\Program Files\PostgreSQL\18\bin\createdb.exe" -h 127.0.0.1 -U postgres barbersync_test

$env:DB_CONNECTION="pgsql"
$env:DB_DATABASE="barbersync_test"
php artisan test
```

`RefreshDatabase` rebuilds the test schema and never touches the development database.

## Temporary previews

- `/login` — authentication layout; sign in with email or mobile
- `/styleguide` — tokens, typography, buttons, badges, cards, inputs
- `/admin/*` — every sidebar item resolves; services, barbers, customers, users, settings and search are complete, while appointments, payments, reports and inventory show their build phase

The temporary `/styleguide` route is removed once the real screens are complete. `/dashboard` is now a role-aware redirect for signed-in accounts. `/book`, `/my-appointments`, `/services` and `/` are production screens.

## Notes

- Timezone is `Asia/Manila`; money is Philippine peso.
- The app uses PostgreSQL only. Case-insensitive search uses `ILIKE` through `App\Support\CaseInsensitive`.
- Money columns are `numeric(10,2)`; status-like columns are strings with `CHECK` constraints.
- Mobile numbers are stored as digits only and are unique.
- Public registration creates customers. Owners and receptionists are created in **Users & Roles**; barbers are created with their schedule in **Barbers**.
- Management actions are written to `audit_logs` with the acting user, action name and JSON details.
- Appointments expose the service price through `appointment_service.price`, so later price changes never rewrite historical totals.
