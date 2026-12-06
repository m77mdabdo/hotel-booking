# Nuzul — Hotel Booking Platform · System Design

> Multi-hotel booking platform written in **native PHP 8.2+** (no framework), designed as a **modular monolith** that can grow from one XAMPP machine to a horizontally scaled deployment serving **1M+ registered users**.

---

## 1. Goals

### 1.1 Functional requirements

| # | Requirement | Actor |
|---|---|---|
| F1 | Register, log in, log out, manage own account | Guest |
| F2 | Search hotels by city, dates and number of guests | Guest |
| F3 | View hotel details, room types, amenities and live availability | Guest |
| F4 | Book a room type for a date range — **never double-booked** | Guest |
| F5 | Pay online (gateway) or pay at the hotel | Guest |
| F6 | View and cancel own bookings within the hotel's policy | Guest |
| F7 | Hotel owners create hotels and manage room types, physical rooms and staff | Hotel owner / manager |
| F8 | Front desk sees arrivals/departures and moves bookings through their lifecycle | Receptionist |
| F9 | Platform admins approve/suspend hotels and manage users | Platform admin |
| F10 | Guests receive booking emails; every sensitive action is audited | System |

### 1.2 Non-functional requirements

| Attribute | Target |
|---|---|
| Scale | 1M registered users, 50k DAU, 10k hotels, 500k rooms |
| Latency | p95 < 300 ms for search & hotel page; p95 < 500 ms for booking |
| Availability | 99.9 % (stateless web tier, DB failover) |
| Consistency | Booking is **strongly consistent** — a room/night can be sold once |
| Security | OWASP Top 10: CSRF, XSS, SQLi, session fixation, brute force, IDOR / tenant isolation |
| Maintainability | SOLID, modules talk through contracts & events, ≥ 80 % coverage on domain code |

### 1.3 Capacity estimate

| Metric | Calculation | Result |
|---|---|---|
| Searches | 50k DAU × 10 searches | 500k/day ≈ 6 rps avg, **~60 rps peak** |
| Hotel page views | 50k × 15 | 750k/day ≈ 9 rps avg, ~90 rps peak |
| Bookings | 2 % conversion of 50k × ~3 | ~3k/day, **< 5 writes/s peak** |
| `room_nights` rows | 500k rooms × 365 × 60 % occupancy | ~110M rows/year → partition by year |
| Read/write ratio | | ~ 100 : 1 → cache reads, keep writes on primary |

Conclusion: the workload is **read-heavy**. A single MySQL primary handles the writes easily; reads scale with caching and read replicas. The hard problem is **correctness of inventory under concurrency**, not raw throughput.

---

## 2. High-level architecture

```mermaid
flowchart LR
    U[Browser / Mobile web] -->|HTTPS| CDN[CDN<br/>static assets + images]
    U -->|HTTPS| LB[Load balancer<br/>TLS termination]
    LB --> W1[PHP-FPM app node 1]
    LB --> W2[PHP-FPM app node 2]
    LB --> WN[PHP-FPM app node N]

    subgraph App["Modular monolith (same codebase on every node)"]
      W1 & W2 & WN
    end

    W1 & W2 & WN -->|sessions, cache,<br/>rate limits| R[(Redis)]
    W1 & W2 & WN -->|writes + consistent reads| DBP[(MySQL primary)]
    W1 & W2 & WN -->|catalog reads| DBR[(MySQL read replicas)]
    DBP -. async replication .-> DBR
    W1 & W2 & WN -->|enqueue jobs| Q[(jobs table / Redis queue)]
    Q --> WK[Queue workers<br/>bin/console queue:work]
    WK --> MAIL[SMTP / email provider]
    W1 & W2 & WN <-->|create / capture order| PAY[Payment gateway<br/>PayPal]
    W1 & W2 & WN --> S3[(Object storage<br/>hotel images)]
    CRON[Scheduler] -->|bookings:expire-holds| WK
```

**Local development (XAMPP)** collapses the same picture to one Apache + one MySQL: drivers are selected in `.env`
(`SESSION_DRIVER=file|database`, `CACHE_DRIVER=file|array`, `QUEUE_DRIVER=sync|database`), so the code is identical in both environments.

---

## 3. Module map

The application lives in `src/` and is split into a small framework **Core** and independent **business modules**.

```mermaid
flowchart TB
    subgraph Core["src/Core — infrastructure, no business rules"]
      C1[Container DI] --- C2[Router + Middleware pipeline]
      C2 --- C3[Request / Response]
      C3 --- C4[Database + Migrator + Transactions]
      C4 --- C5[Session · CSRF · RateLimiter]
      C5 --- C6[Validator · View · Events · Cache · Queue · Logger]
    end

    subgraph Modules["src/Modules — business capabilities"]
      ID[Identity<br/>users, auth, roles]
      HT[Hotel<br/>hotels, room types, rooms,<br/>amenities, staff]
      BK[Booking<br/>availability, pricing,<br/>reservations, lifecycle]
      PY[Payment<br/>gateways, payments,<br/>inbound webhooks]
      NT[Notification<br/>emails + in-app bell]
      IN[Integration<br/>outgoing hotel webhooks]
      AD[Admin<br/>platform administration]
      AU[Audit<br/>audit trail]
    end

    BK -->|HotelCatalog contract| HT
    BK -->|CurrentUser| ID
    PY -->|BookingPayments contract| BK
    AD --> HT
    AD --> ID
    BK -- BookingConfirmed / BookingCancelled events --> NT
    BK -- events --> AU
    PY -- PaymentCaptured event --> BK
    HT -- HotelStatusChanged --> AU
    BK -- booking events --> IN
    NT -->|HotelDirectory contract| HT
    Modules --> Core
```

### 3.1 Module rules

1. **Every module has the same layout**

   ```
   src/Modules/<Name>/
     Domain/          Entities, value objects, enums, domain exceptions (pure PHP, no I/O)
     Application/     Use-case services (one public method per use case), DTOs
     Infrastructure/  PDO repositories, gateway clients
     Http/            Controllers (thin) + request validation
     Contracts/       Interfaces other modules are allowed to use
     <Name>Module.php Registers bindings, routes, listeners
   ```

2. **Modules only talk through `Contracts/` interfaces or domain events.** Booking never queries the `hotels` table itself; it asks `HotelCatalog`.
3. **Controllers are thin**: validate → call one application service → render. No SQL in controllers or views.
4. **Repositories own SQL.** Every query is a prepared statement and every multi-tenant query is scoped by `hotel_id`.
5. **Domain code is pure** and fully unit tested; infrastructure is covered by integration tests against MySQL.

### 3.2 SOLID in practice

| Principle | Where |
|---|---|
| **S**ingle responsibility | `AvailabilityService` only answers "what is free", `BookingService` only reserves, `PricingCalculator` only prices |
| **O**pen/closed | New payment providers implement `PaymentGateway`; nothing else changes |
| **L**iskov | `FileCache`, `ArrayCache`, `RedisCache` are interchangeable behind `Cache` |
| **I**nterface segregation | `HotelCatalog` (read-only, used by Booking) is separate from `HotelRepository` (write side) |
| **D**ependency inversion | Services depend on interfaces; the `Container` wires concrete classes in each `*Module.php` |

---

## 4. Request lifecycle

```mermaid
sequenceDiagram
    autonumber
    participant B as Browser
    participant FC as public/index.php
    participant K as HttpKernel
    participant MW as Middleware pipeline
    participant R as Router
    participant C as Controller
    participant S as Application service
    participant DB as MySQL

    B->>FC: GET /hotels/riyadh-grand?check_in=...
    FC->>K: Request::fromGlobals()
    K->>MW: SecurityHeaders → StartSession → VerifyCsrf → RateLimit → Authenticate
    MW->>R: match(method, path)
    R->>C: HotelController@show(slug)
    C->>S: HotelCatalog::findBySlug + Availability::forHotel
    S->>DB: prepared statements (indexed)
    DB-->>S: rows
    S-->>C: DTOs
    C-->>K: Response(view('hotel/show'))
    K-->>B: 200 HTML (escaped output, CSP headers)
```

---

## 5. Data model

```mermaid
erDiagram
    users ||--o{ hotel_staff : "works at"
    hotels ||--o{ hotel_staff : employs
    hotels ||--o{ room_types : offers
    hotels ||--o{ rooms : contains
    room_types ||--o{ rooms : "instances of"
    room_types }o--o{ amenities : has
    users ||--o{ bookings : makes
    hotels ||--o{ bookings : receives
    room_types ||--o{ bookings : "booked as"
    rooms ||--o{ bookings : "assigned to"
    bookings ||--o{ room_nights : locks
    rooms ||--o{ room_nights : "occupied on"
    bookings ||--o{ payments : "paid by"
    users ||--o{ audit_logs : performs

    users {
      bigint id PK
      varchar email UK
      varchar password_hash
      enum role "guest | platform_admin"
      datetime created_at
    }
    hotels {
      bigint id PK
      bigint owner_id FK
      varchar slug UK
      varchar city "indexed with status"
      enum status "pending | active | suspended"
      tinyint star_rating
      char currency
    }
    hotel_staff {
      bigint hotel_id PK
      bigint user_id PK
      enum role "owner | manager | receptionist"
    }
    room_types {
      bigint id PK
      bigint hotel_id FK
      varchar name
      int base_price "minor units (halalas)"
      tinyint max_guests
    }
    rooms {
      bigint id PK
      bigint hotel_id FK
      bigint room_type_id FK
      varchar number "UK with hotel_id"
      enum status "available | maintenance | inactive"
    }
    bookings {
      bigint id PK
      char reference UK
      bigint user_id FK
      bigint hotel_id FK
      bigint room_id FK
      date check_in
      date check_out
      int total_amount
      enum status
      enum payment_status
      datetime expires_at
    }
    room_nights {
      bigint room_id PK
      date night PK
      bigint booking_id FK
    }
    payments {
      bigint id PK
      bigint booking_id FK
      varchar provider
      varchar provider_ref "UK with provider"
      int amount
      enum status
    }
```

Full column list and indexes: [`database/migrations`](../database/migrations).

### 5.1 Why `room_nights`?

The old code inserted bookings with no availability check, so two guests could book the same room for the same night.
The new model stores **one row per room per night** with `PRIMARY KEY (room_id, night)`.

* Reserving = inserting the nights inside a transaction.
* If another request already took any of those nights, MySQL raises a duplicate-key error → the transaction rolls back and the engine tries the next free room of that type.
* Correctness is guaranteed by the **database constraint**, not by application timing, so it holds on 1 server or 50.

See [ADR-002](adr/002-room-nights-inventory-lock.md).

---

## 6. Booking flow

```mermaid
sequenceDiagram
    autonumber
    actor G as Guest
    participant BC as BookingController
    participant BS as BookingService
    participant AV as AvailabilityService
    participant PR as PricingCalculator
    participant DB as MySQL
    participant EV as EventDispatcher
    participant PG as PaymentGateway

    G->>BC: POST /bookings (room_type, dates, guests, idempotency key, csrf)
    BC->>BS: reserve(command)
    BS->>BS: idempotency check (user_id, key)
    BS->>PR: quote(roomType, stay) → total in minor units
    loop up to N candidate rooms
      BS->>AV: nextFreeRoom(roomType, stay)
      BS->>DB: BEGIN; INSERT booking; INSERT room_nights(...)
      alt duplicate key (someone was faster)
        DB-->>BS: 1062 → ROLLBACK, try next room
      else ok
        DB-->>BS: COMMIT
      end
    end
    alt pay at hotel
      BS->>EV: BookingConfirmed
    else pay online
      BS-->>BC: status = pending, expires_at = now + 15 min
      BC->>PG: createCheckout(booking)
      PG-->>G: redirect to gateway
      G->>PG: approve
      PG-->>BC: return URL → capture
      BC->>BS: markPaid(reference) → BookingConfirmed
    end
    EV-->>G: confirmation email (queued)
```

Unpaid holds are released by `bin/console bookings:expire-holds` (cron every minute), which deletes their `room_nights` rows.

### 6.1 Booking lifecycle

```mermaid
stateDiagram-v2
    [*] --> pending: online payment chosen
    [*] --> confirmed: pay at hotel
    pending --> confirmed: payment captured
    pending --> expired: hold timed out
    pending --> cancelled: guest cancels
    confirmed --> cancelled: guest / hotel cancels
    confirmed --> checked_in: front desk
    confirmed --> no_show: day after check-in
    checked_in --> checked_out: front desk
    checked_out --> [*]
    cancelled --> [*]
    expired --> [*]
    no_show --> [*]
```

Transitions are enforced in one place, `BookingStatus::canTransitionTo()`, and cancelled/expired bookings free their nights.

---

## 6.2 Webhooks

**Inbound (payment providers).** `POST /webhooks/{provider}` reads the raw body, asks the gateway to verify it (sandbox: `X-Sandbox-Signature: t=…,v1=HMAC-SHA256(secret, t.body)` with a 5-minute tolerance; PayPal: the `verify-webhook-signature` API with `PAYPAL_WEBHOOK_ID`), then inserts into `webhook_events`. `UNIQUE(provider, event_id)` makes provider retries harmless: a duplicate returns `200` and does nothing. Processing runs on the queue (`ProcessWebhookEvent`): an approved order is captured, a completed capture settles the payment, a refund marks it refunded. Settlement locks the payment row, so the browser return and the webhook can arrive together and the booking is confirmed once.

**Outgoing (hotel endpoints).** Hotels register up to 5 HTTPS endpoints and choose events. Each booking event creates a `webhook_deliveries` row and a `DeliverWebhook` job. Requests carry `X-Nuzul-Event`, `X-Nuzul-Delivery` and `X-Nuzul-Signature: t=…,v1=HMAC-SHA256(secret, t.body)`. Non-2xx answers are retried with backoff and marked `failed` after the last attempt. The URL guard allows only public hosts (no private, loopback or link-local IPs, no credentials in the URL) and is checked again at send time against DNS rebinding.

## 6.3 Notifications

Listeners turn domain events into `notifications` rows for the guest and the hotel team (the user who caused the event is not notified). The navbar bell polls `/notifications/feed` (JSON, user-scoped) and renders with `textContent` only.

## 6.4 Languages (Arabic / English)

`App\Core\I18n\Translator` uses English text as the key, so a missing translation falls back to readable English. `resources/lang/ar.php` holds the Arabic lines; plural keys (`':count night|:count nights'`) map to the six CLDR Arabic forms. The `SetLocale` middleware picks the language from the `nuzul_locale` cookie, then `Accept-Language`, then `APP_LOCALE`, and the layout sets `<html lang dir>` and loads `rtl.css` for Arabic.

Text that outlives the request is stored language-neutral: notifications keep an English template plus JSON parameters (dates and money as values, not formatted strings) and are rendered when read; emails are rendered inside `Translator::inLocale()` with the guest's `users.locale`. A test fails if any view string lacks an Arabic line.

## 6.5 Commerce, reviews and invoices (v2.3)

- **Pricing at checkout** (`CheckoutPricing`): room nights × rooms + add-on services (per stay / night / guest / guest-night) − promo discount − points. The same function feeds the live quote (`GET /book/{roomType}/quote`) and the booking, so the price shown is the price stored.
- **Promo codes**: validated, then redeemed inside the booking transaction with `SELECT … FOR UPDATE` on the code row, so the last use of a limited code goes to exactly one booking. Cancelling returns the use.
- **Points**: a ledger (`loyalty_transactions`) plus a balance row. Earned on check-out (`UNIQUE(booking_id, type)` makes it idempotent), refunded on cancellation.
- **Company bookings**: several identical rooms share a `group_reference`; each room is inserted under a savepoint and the whole group rolls back if one room is gone.
- **Reviews**: only `checked_out` stays of the same guest, within 90 days, one per booking. `hotels.rating_avg / rating_count` are recomputed from visible reviews.
- **Invoices**: issued by an event listener on payment confirmation or check-out; numbers come from `invoice_sequences` locked `FOR UPDATE` (gap-free per hotel); the ZATCA phase-1 QR is a base64 TLV of seller, VAT number, time, total and VAT.
- **Destinations and map**: `destinations` rows are cached raw and localized per request; the map loads hotels of one city as JSON filtered by star class.

## 7. Multi-tenancy and authorization

* A **hotel is a tenant**. Staff membership is `hotel_staff(hotel_id, user_id, role)`.
* Every `/manage/hotels/{hotel}/...` route runs `HotelPolicy` **before** the controller. Repositories always receive the `hotel_id` and use it in the `WHERE` clause, so a manager of hotel A can never read hotel B's bookings even by changing IDs in the URL (tested in `TenantIsolationTest`).

| Ability | owner | manager | receptionist | platform_admin |
|---|:-:|:-:|:-:|:-:|
| Edit hotel profile | ✅ | ✅ | ❌ | ✅ |
| Manage room types & rooms | ✅ | ✅ | ❌ | ✅ |
| Manage staff | ✅ | ❌ | ❌ | ✅ |
| View / operate bookings | ✅ | ✅ | ✅ | ✅ |
| Approve / suspend hotel | ❌ | ❌ | ❌ | ✅ |

---

## 8. Scaling plan

| Stage | Users | Topology | What changes in code |
|---|---|---|---|
| 1 — Local / pilot | < 10k | XAMPP: Apache + MySQL on one box | nothing (`file` drivers) |
| 2 — Single server | < 100k | Nginx + PHP-FPM + MySQL + OPcache, cron worker | `QUEUE_DRIVER=database` |
| 3 — Horizontal | < 1M | LB + N stateless app nodes, Redis, MySQL primary + replica, CDN | `SESSION_DRIVER=database/redis`, `CACHE_DRIVER=redis`, `DB_READ_HOST` |
| 4 — Large | 1M+ | Partition `room_nights` and `bookings` by year, search index (OpenSearch), separate worker pool | new `HotelSearch` implementation behind the same contract |

Techniques already in the code:

* **Stateless app** — sessions through a pluggable handler (`DatabaseSessionHandler`).
* **Cache-aside** for hotel pages and city search results with short TTL and explicit invalidation on update.
* **Keyset pagination** for large lists (bookings), never `OFFSET` on big tables.
* **No N+1** — availability for a whole search page is computed with one aggregated query.
* **Indexes match queries** — verified by `QueryPlanTest` that runs `EXPLAIN` and fails if a hot query does a full scan.
* **Money as integers** (minor units) — no float rounding errors.
* **Idempotency keys** on booking creation — a double-clicked "Book" button creates one booking.
* **Async side effects** — emails go through the queue so a slow SMTP server never slows a booking.

---

## 9. Security design

| Threat | Control | Where |
|---|---|---|
| SQL injection | PDO prepared statements only, `ATTR_EMULATE_PREPARES=false` | `Core/Database/Connection` |
| XSS | All output through `e()`; strict CSP header | `Core/View`, `SecurityHeaders` |
| CSRF | Per-session token, checked on every non-GET | `VerifyCsrfToken` |
| Session fixation / hijack | `session_regenerate_id(true)` on login, `HttpOnly`, `SameSite=Lax`, `Secure` in prod | `Core/Session` |
| Brute force | Rate limit login (5/min per email+IP), register and booking | `RateLimiter` |
| IDOR / tenant leak | Policies + `hotel_id`-scoped repositories, booking lookup by owner | `HotelPolicy`, repositories |
| Mass assignment | Explicit DTOs built from validated input only | Application layer |
| Secrets in code | `.env` (git-ignored); `.env.example` only | root |
| Error leakage | `APP_DEBUG=false` shows a generic 500 and logs details | `ExceptionHandler` |
| Uploads | MIME + size checks, random names, stored outside PHP execution | `ImageStorage` |
| Payment tampering | Amount comes from the server-side booking, gateway result verified server-to-server | `PaymentService` |

---

## 10. Observability

* Structured JSON logs (`storage/logs/app-YYYY-MM-DD.log`) with request id.
* `audit_logs` table for business actions (who cancelled what, who changed prices).
* Health endpoint `GET /health` checks DB connectivity — for the load balancer.

---

## 11. Repository layout

```
bin/console              CLI: migrate, seed, queue:work, bookings:expire-holds
bootstrap/app.php        Builds the container and registers modules
config/                  app.php, database.php
database/migrations/     Ordered SQL migrations
database/seeders/        Demo data
docs/                    This design, roadmap, ADRs
public/                  Web root: index.php, assets, uploads
resources/views/         PHP templates (layouts, partials, pages per module)
routes/                  (routes are declared by each module)
src/Core/                Framework-free infrastructure
src/Modules/             Business modules
storage/                 cache, logs, sessions (git-ignored)
tests/Unit|Integration|Feature
```
