# Performance & Load Evidence

All numbers below were measured, not estimated. Reproduce them with the commands shown.

## 1. Query plans (every CI run)

`tests/Integration/QueryPlanTest.php` runs `EXPLAIN` on the hot queries and **fails the build** if any of them does a full table scan:

| Query | Index used |
|---|---|
| Room-night lock lookup | `PRIMARY (room_id, night)` |
| Free rooms of a type | `idx_rooms_type_status` |
| Guest "My bookings" page | `idx_bookings_user (user_id, id)` |
| Hotel arrivals | `idx_bookings_hotel_checkin` |
| Expired-hold sweep | `idx_bookings_expiry (status, expires_at)` |
| City search | `idx_hotels_status_city (status, city, id)` |
| Login by email | `uq_users_email` |

## 2. Benchmark on a large data set

Data: **1,000 hotels · 3,000 room types · 30,000 rooms · 1,620,000 booked room-nights** (60 % occupancy over 90 days), MariaDB 10.11 in a single container, no cache, 300 random stays per query.

```
php bin/console db:bench 300
query                            p50 ms   p95 ms
search (city + dates)              6.09    69.55
hotel availability by type         0.94     3.49
```

Both are far below the 300 ms p95 budget from the design, *before* the 30-second catalog cache in front of search.
The search p95 comes from mostly-full cities where many rooms must be checked; at larger scale the plan is a dedicated search index (roadmap T17).

## 3. Concurrency (every CI run)

`tests/Integration/ConcurrentBookingTest.php` starts **12 separate PHP processes**, each with its own MySQL connection, all trying to book the same last room at the same microsecond.

| Run | Result |
|---|---|
| With the `room_nights` primary key (production schema) | 1 booked, 11 "sold out" ✅ |
| Negative control — primary key removed | **12 booked the same room** ❌ (test fails as expected) |

This is the evidence that the inventory lock (ADR-002) — not luck or timing — prevents double booking.

## 4. Reproduce

```bash
php bin/console migrate && php bin/console db:seed
php bin/console db:bench 200
vendor/bin/phpunit --testsuite Integration
```
