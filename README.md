# Nuzul — Multi-Hotel Booking Platform (native PHP)

A hotel booking platform for many hotels at once: guests search and book rooms, each hotel runs its own back office, and a platform team approves hotels.
The public site keeps the *Vacation Rental* template identity by Colorlib (credit in the footer), recoloured to a Red Sea teal and gold palette.
Built in **native PHP (8.1+) with no framework** as a **modular monolith** with clean module boundaries, a tested booking engine that cannot double-book, and a design that scales from one XAMPP machine to a load-balanced cluster.

<p align="center">
  <a href="https://hotels.mohamedabdoo.com"><b>🌐 Live demo: hotels.mohamedabdoo.com</b></a>
</p>

![Nuzul home page, live](docs/screenshots/live-home.jpg)

## Live demo

**https://hotels.mohamedabdoo.com** runs this repository's `main` branch.

<img src="docs/screenshots/live-demo-login.jpg" alt="One-click demo sign-in" width="360" align="right">

- Open **Log in** and pick a role. You are in with one click, no account needed:
  **Guest**, **Hotel owner**, **Hotel manager**, **Reception** or **Platform admin**.
- Everything works: search, book, pay with the sandbox gateway, review, run a hotel's back office or approve hotels as the platform.
- A demo sign-in lasts 12 hours, and all demo data is restored every night at 03:00 (Riyadh time), so feel free to change anything.
- Every push to `main` runs the test suite on PHP 8.1 to 8.3 and, when it passes, deploys over SSH with a health check and automatic rollback ([deploy workflow](.github/workflows/deploy.yml)).
- 27 hotels in 9 destinations, with bookings and reviews. Hotel names, guests and reviews are fictional; photos are from Unsplash.

<br clear="right">

![Hotel page](docs/screenshots/hotel.png)

## Highlights

- **No double booking, proven** — every room-night is a row with a primary key; 12 parallel processes racing for the last room → exactly one wins ([ADR-002](docs/adr/002-room-nights-inventory-lock.md), [evidence](docs/03-performance.md)).
- **Multi-tenant back office** — owners, managers and receptionists per hotel with a role matrix; a manager of hotel A gets `404` on hotel B.
- **Payments behind one interface** — pay at hotel, a local sandbox gateway, and PayPal Checkout (Orders v2) with server-side capture, idempotent return URL and automatic refunds.
- **Signed payment webhooks** — `POST /webhooks/{provider}` verifies the signature (HMAC with timestamp for the sandbox, PayPal's verify API for PayPal), stores each event once (`UNIQUE(provider, event_id)`) and settles it on the queue, so a closed browser tab still confirms the booking.
- **Outgoing webhooks for hotels** — each hotel can register up to 5 endpoints, pick events (`booking.created`, `confirmed`, `cancelled`, `checked_in`, `checked_out`), and receive `X-Nuzul-Signature` signed requests with retries, a delivery log, test pings and redelivery. URLs are checked against SSRF (public hosts only).
- **Arabic and English** — every page, email, notification and validation message in both languages, with a full right-to-left layout for Arabic (Tajawal / El Messiri), Arabic plural rules, Arabic month names and SAR formatting. Visitors switch from the navbar; the choice is remembered, and emails go out in each guest's own language.
- **Destinations and a hotel map** — nine destinations from Riyadh to the Red Sea islands; an interactive map (Leaflet + OpenStreetMap) where a click on a city lists its hotels and filters them by class, from 1 to 7 stars.
- **Offers, promo codes and loyalty points** — platform-wide and per-hotel codes (percent or fixed, caps, minimum nights, dates, use limits) checked under a row lock; Nuzul points earned on every completed stay (1 point per SAR 1) and spent at checkout (100 points = SAR 5, up to half the booking).
- **Add-on services** — airport transfers, breakfast, late check-out and more, priced per stay, per night or per guest, picked at checkout and shown on the invoice.
- **Verified guest reviews** — only the guest who completed the stay can review it, once, within 90 days; aspect scores, public hotel replies and platform moderation keep the hotel average honest.
- **VAT invoices** — 15% VAT-inclusive tax invoices with gap-free numbering per hotel, the ZATCA phase-1 QR code, credit notes on cancellation and a printable A4 layout.
- **Company bookings** — up to five rooms in one all-or-nothing booking, invoiced to a company name and VAT number.
- **Hotel pages that sell the stay** — a photo mosaic with a full-screen viewer (keyboard, swipe, RTL), sharp responsive photos up to 3200 px, "what stands out" highlights in Arabic and English, the guests' top-rated aspects with a quote, nearby places, and suggested hotels in the same city and in other destinations.
- **In-app notifications** — a bell with live unread count for guests and hotel staff: new bookings, confirmations, cancellations, expiries, check-in/out, hotel approval and team changes.
- **Built for scale** — stateless app (DB sessions), cache-aside with versioned invalidation, keyset pagination, no N+1, indexes checked by `EXPLAIN` in the test suite. 1.6M booked nights: availability p95 **3.5 ms**.
- **Security by default** — CSRF on every write, strict CSP, escaped output, prepared statements only, rate-limited login, session fixation protection, open-redirect safe.
- **Zero runtime dependencies** — copy the folder into `htdocs` and it runs.


## Screenshots

| Guest | Back office |
|---|---|
| ![Home](docs/screenshots/home.png) | ![Hotel overview](docs/screenshots/hotel-overview.png) |
| ![Search results](docs/screenshots/search.png) | ![Front desk](docs/screenshots/front-desk.png) |
| ![Checkout](docs/screenshots/checkout.png) | ![Bookings](docs/screenshots/hotel-bookings.png) |
| ![Booking confirmation](docs/screenshots/booking.png) | ![Integrations and webhooks](docs/screenshots/integrations.png) |
| ![Notifications](docs/screenshots/notifications.png) | ![Activity log](docs/screenshots/activity.png) |
| ![My bookings](docs/screenshots/my-bookings.png) | ![Platform admin](docs/screenshots/admin.png) |
|  | ![Payment webhook events](docs/screenshots/admin-webhooks.png) |

<p align="center"><img src="docs/screenshots/mobile-home.png" alt="Mobile home" width="300"></p>

### Destinations, map and offers (Arabic, real photos)

| | |
|---|---|
| ![Home](docs/screenshots/v23-ar-home.jpg) | ![Destinations](docs/screenshots/v23-ar-destinations.jpg) |
| ![Hotel map filtered by city](docs/screenshots/v23-ar-map.jpg) | ![Hotel page](docs/screenshots/v23-ar-hotel.jpg) |
| ![Offers](docs/screenshots/v23-ar-offers.jpg) | ![Hotel gallery](docs/screenshots/v24-ar-hotel-gallery.jpg) |
| ![Hotel highlights](docs/screenshots/v24-ar-hotel-highlights.jpg) | ![Island resort](docs/screenshots/v24-ar-hotel-resort.jpg) |

Photos are loaded from Unsplash (free licence). Hotel names, guests and reviews in the demo data are fictional.

### Arabic (RTL)

| | |
|---|---|
| ![Home in Arabic](docs/screenshots/ar-home.png) | ![Hotel overview in Arabic](docs/screenshots/ar-hotel-overview.png) |
| ![Checkout in Arabic](docs/screenshots/ar-checkout.png) | ![Integrations in Arabic](docs/screenshots/ar-integrations.png) |

## Documentation

| Document | Content |
|---|---|
| [System design](docs/01-system-design.md) | Requirements, capacity estimate, architecture, modules, ERD, booking sequence & state machine, tenancy, scaling plan, security |
| [Roadmap & work plan](docs/02-roadmap.md) | Phases with goal, files, requirements, acceptance criteria, tests and dependencies |
| [Performance evidence](docs/03-performance.md) | Query plans, benchmark on 1.6M rows, concurrency proof |
| [ADRs](docs/adr) | Modular monolith, inventory lock, money in minor units |
| [Deploy on Hostinger](docs/deploy-hostinger.md) | Shared hosting step by step: PHP, database, `.env`, secure web installer, cron, SSL, search engines |

## Architecture in one picture

```mermaid
flowchart LR
    subgraph Core[src/Core]
      K[Kernel + middleware] --> R[Router] --> DI[Container]
      DB[(PDO + migrations)]
    end
    subgraph Modules[src/Modules]
      ID[Identity] --- HT[Hotel] --- BK[Booking] --- PY[Payment]
      NT[Notification] --- AU[Audit] --- AD[Admin]
    end
    BK -- contracts --> HT
    PY -- contracts --> BK
    BK -- events --> NT & AU
```

Each module has `Domain/ Application/ Infrastructure/ Http/ Contracts/`; modules talk only through `Contracts/` interfaces and events.

## Quick start (XAMPP)

1. Put the project in `htdocs/hotel-booking` (macOS: `/Applications/XAMPP/xamppfiles/htdocs/hotel-booking`).
2. Copy `.env.example` to `.env` and check `APP_URL` and the `DB_*` values.
3. Start **Apache** and **MySQL** from the XAMPP manager.
4. Open <http://localhost/hotel-booking/install> and press **Install** — it creates the database, runs every migration and (optionally) loads demo data.
   The installer only answers on `localhost` with `APP_ENV=local` and locks itself as soon as the first user exists.

   Prefer the command line? Same result:

   ```bash
   php bin/console migrate
   php bin/console db:seed        # optional demo data
   ```

5. Open <http://localhost/hotel-booking>. Apache's `mod_rewrite` (enabled in XAMPP) routes everything to `public/`.

Demo accounts after seeding (password `Password123`, local only):

| Email | Role |
|---|---|
| `guest@nuzul.test` | Guest with bookings |
| `owner@nuzul.test` | Owner of 7 hotels |
| `manager@nuzul.test` | Manager of *Najd Courtyard Hotel* |
| `reception@nuzul.test` | Receptionist of *Najd Courtyard Hotel* |
| `admin@nuzul.test` | Platform admin (one hotel awaits approval) |

### Background jobs

| Command | Schedule | Purpose |
|---|---|---|
| `php bin/console schedule:run` | every minute (one cron line, works on shared hosting) | runs everything below once: queued emails and webhooks, expired holds, daily no-shows |
| `php bin/console queue:work mail` | always running (Supervisor/systemd), VPS only | sends booking emails |
| `php bin/console bookings:expire-holds` | every minute | releases unpaid online holds |
| `php bin/console bookings:mark-no-shows` | daily 03:00 | marks missed arrivals |

In development emails are written to `storage/logs/mail.log`.

## Tests

```bash
composer install                 # PHPUnit only
mysql -e "CREATE DATABASE hotel_booking_test"
vendor/bin/phpunit               # 102 tests: Unit + Integration + Feature
```

| Suite | What it covers |
|---|---|
| Unit | Container, router, validator, money, CSRF, rate limiter, booking status machine, role matrix, PayPal client (fake HTTP) |
| Integration | Booking engine rules, **parallel booking race**, query plans, queue retries/backoff, payments + refunds, search & cache invalidation |
| Feature | Full HTTP flows: auth, CSRF/headers/XSS/SQLi, tenant isolation, guest booking + sandbox payment, back office, local installer |

CI runs the whole suite on PHP 8.1, 8.2 and 8.3 against MySQL 8 (`.github/workflows/ci.yml`).

## Project structure

```
bin/console            CLI: migrate, db:seed, queue:work, bookings:*, db:bench, routes
bootstrap/             autoloader + application bootstrap
config/app.php         all configuration (reads .env)
database/migrations/   ordered SQL migrations
docs/                  design, roadmap, ADRs, performance
public/                web root (front controller, assets, uploads)
resources/views/       PHP templates
src/Core/              framework-free core (HTTP, DI, DB, session, security, cache, queue, views)
src/Modules/           Identity · Hotel · Booking · Payment · Notification · Audit · Admin · System
tests/                 Unit · Integration · Feature
legacy/                the original 2025 version, kept for reference (not served)
```

## Configuration highlights (`.env`)

| Key | Values | Use |
|---|---|---|
| `SESSION_DRIVER` | `file` / `database` | `database` when running several app servers |
| `CACHE_DRIVER` | `file` / `array` | catalog cache and rate limits |
| `QUEUE_DRIVER` | `sync` / `database` | `database` + worker in production |
| `DB_READ_HOST` | host | optional read replica for catalog reads |
| `PAYPAL_CLIENT_ID` / `PAYPAL_CLIENT_SECRET` | sandbox keys | enables PayPal; SAR is converted to USD at the 3.75 peg |
| `PAYMENT_SANDBOX_ENABLED` | `true` / `false` | local test gateway (never in production) |

## Author

**Mohamed Abdo** — Full Stack Developer · [GitHub](https://github.com/m77mdabdo) · mohamedabdo2002815@gmail.com

## License

MIT
