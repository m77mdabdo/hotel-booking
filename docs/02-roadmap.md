# Roadmap & Work Plan

Every feature follows the same pipeline:

```mermaid
flowchart LR
    A[Study<br/>problem + impact] --> B[Design<br/>contracts, tables, routes]
    B --> C[Tests first<br/>unit + integration]
    C --> D[Implement<br/>smallest clean change]
    D --> E[Review<br/>security + performance checklist]
    E --> F[Verify<br/>full suite + static analysis + browser]
    F --> G[Merge + changelog]
```

**Definition of done** for every task

- [ ] Tests written first and passing (`composer test`)
- [ ] `composer analyse` (PHPStan) and `composer lint` (PHP-CS-Fixer) clean
- [ ] Security checklist: authorization, validation, CSRF, escaping, rate limit, tenant scope
- [ ] Performance checklist: indexes for new queries, no N+1, cache invalidation
- [ ] Docs / changelog updated

Priorities: **P0** blocker · **P1** core · **P2** important · **P3** nice to have.

---

## Phase 0 — Assessment & design ✅

**T0.1 · P0 · Audit the legacy code**
Findings: home page 500 on Linux (`App/APP.php` case), room page 500 everywhere (wrong relative include), broken "View rooms" link, **double booking possible**, no CSRF, no session regeneration, unescaped output, hard-coded URL, missing SQL schema, README describes features that did not exist.
**T0.2 · P0 · System design** → [`01-system-design.md`](01-system-design.md), ADRs in [`adr/`](adr).

---

## Phase 1 — Core foundation ✅

| Field | Value |
|---|---|
| Task | T1 · P0 · Framework-free core |
| Goal | One front controller, DI container, router with middleware, safe DB layer, migrations |
| Files | `public/index.php`, `src/Core/**`, `bootstrap/app.php`, `bin/console`, `database/migrations/0001_*` |
| Requirements | PSR-4 autoload, `.env` config, PDO with real prepared statements, migration runner, CSRF, session hardening, security headers, error pages, JSON logging |
| Acceptance | `GET /health` returns `{"status":"ok"}`; unknown route → styled 404; POST without token → 419 |
| Tests | `ContainerTest`, `RouterTest`, `ValidatorTest`, `CsrfTest`, `MigratorTest` |
| Depends on | — |

## Phase 2 — Identity ✅

| Field | Value |
|---|---|
| Task | T2 · P0 · Users & authentication |
| Goal | Register, login, logout, account page, roles |
| Files | `src/Modules/Identity/**`, `resources/views/auth/*` |
| Requirements | bcrypt via `password_hash`, rehash on login, regenerate session id, rate limit 5/min, generic error message (no account enumeration), logout via POST |
| Acceptance | New user can register → is logged in → sees account; 6th wrong login in a minute → 429 |
| Tests | `RegisterUserTest`, `AuthenticatorTest`, `LoginFlowTest` (feature) |
| Depends on | T1 |

## Phase 3 — Hotel catalog & public UI ✅

| Field | Value |
|---|---|
| Task | T3 · P1 · Hotels, room types, rooms, amenities, search |
| Goal | Guests discover hotels by city/dates and see live availability |
| Files | `src/Modules/Hotel/**`, `resources/views/{home,hotels}/*`, `public/assets/*` |
| Requirements | Only `active` hotels are public; search with keyset-friendly ordering; availability for the result page in one query; cache-aside |
| Acceptance | `/hotels?city=Riyadh&check_in=…&check_out=…&guests=2` lists only hotels with a free room for that stay, cheapest price shown |
| Tests | `HotelRepositoryTest`, `SearchHotelsTest`, `PublicPagesTest` |
| Depends on | T1 |

## Phase 4 — Booking engine ✅

| Field | Value |
|---|---|
| Task | T4 · P0 · Reservations without double booking |
| Goal | Atomic reservation of a room for a stay |
| Files | `src/Modules/Booking/**`, migration `room_nights` |
| Requirements | `room_nights` PK lock, retry next room, idempotency key, 15-min hold for online payment, status machine, cancellation frees nights, `bookings:expire-holds` command |
| Acceptance | 10 parallel processes booking the last room → exactly 1 succeeds |
| Tests | `StayTest`, `PricingCalculatorTest`, `BookingStatusTest`, `BookingServiceTest`, `ConcurrentBookingTest` |
| Depends on | T2, T3 |

## Phase 5 — Payments ✅

| Field | Value |
|---|---|
| Task | T5 · P1 · Gateway abstraction |
| Goal | Pay at hotel, sandbox test gateway, PayPal Checkout (sandbox) |
| Files | `src/Modules/Payment/**` |
| Requirements | Amount from server-side booking only; capture verified server-to-server; `UNIQUE(provider, provider_ref)` makes callbacks idempotent |
| Acceptance | Paying a pending booking confirms it once even if the return URL is hit twice |
| Tests | `PaymentServiceTest` with fake gateway, `PayPalGatewayTest` with fake HTTP client |
| Depends on | T4 |

## Phase 6 — Hotel dashboard (multi-tenant) ✅

| Field | Value |
|---|---|
| Task | T6 · P1 · Back office per hotel |
| Goal | Owners/managers/receptionists run their hotel |
| Files | `src/Modules/Hotel/Http/Manage*`, `src/Modules/Booking/Http/ManageBookingController.php`, `resources/views/manage/*` |
| Requirements | Role matrix from design §7, hotel-scoped queries, today's arrivals/departures, occupancy, booking operations, staff invites by email |
| Acceptance | Receptionist cannot edit prices; manager of hotel A gets 403 on hotel B |
| Tests | `HotelPolicyTest`, `TenantIsolationTest` |
| Depends on | T4 |

## Phase 7 — Platform admin, notifications, audit ✅

| Field | Value |
|---|---|
| Task | T7 · P2 |
| Goal | Approve/suspend hotels, queued emails, audit trail |
| Files | `src/Modules/Admin/**`, `src/Modules/Notification/**`, `src/Modules/Audit/**`, `src/Core/Queue/*` |
| Requirements | New hotels start `pending`; emails sent by worker with retries/backoff; audit on booking & hotel changes |
| Acceptance | Confirmed booking enqueues one email job; worker marks it done |
| Tests | `DatabaseQueueTest`, `BookingNotificationsTest` |
| Depends on | T4, T6 |

## Phase 8 — Performance & scale readiness ✅

| Field | Value |
|---|---|
| Task | T8 · P2 |
| Goal | Prove queries are indexed and the app can go stateless |
| Files | `tests/Integration/QueryPlanTest.php`, `DatabaseSessionHandler`, `bin/console db:bench` |
| Requirements | `EXPLAIN` of hot queries uses an index; sessions in DB optional; bench seeding 1k hotels |
| Acceptance | QueryPlanTest green; bench prints p95 for search & availability |
| Depends on | T3, T4 |

---

## Next phases (planned)

| # | P | Feature | Impact / notes |
|---|---|---|---|
| T9 | P1 | Email verification & password reset | new `password_resets` table, signed tokens, queue emails |
| T10 | P1 | Seasonal / weekend rates | `rate_plans(room_type_id, from, to, weekday_mask, price)`; `PricingCalculator` becomes a chain (OCP) — no booking code changes |
| T11 | P1 | Hotel image gallery upload | `hotel_images`, `ImageUploader` → local disk / S3 adapter |
| T12 | P2 | Reviews & ratings after checkout | only `checked_out` bookings can review; denormalized `hotels.rating_avg` |
| T13 | P2 | Arabic UI + RTL | translation files, `dir="rtl"` layout, logical CSS properties already used |
| T14 | P2 | REST API (`/api/v1`) + token auth | for a mobile app; reuse application services |
| T15 | P2 | Cancellation policies per rate | free until X days before, penalty % |
| T16 | P3 | Redis drivers for cache/session/queue | implement existing interfaces |
| T17 | P3 | Search engine (OpenSearch) | new `HotelSearch` implementation |
| T18 | P3 | Partition `room_nights` / `bookings` by year | when rows > 50M |
