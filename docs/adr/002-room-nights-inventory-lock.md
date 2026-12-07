# ADR-002 · `room_nights` table as the inventory lock

**Status:** accepted

## Context
Two guests submitting at the same moment must not both get the same room for the same night. Options:

| Option | Problem |
|---|---|
| Check-then-insert in PHP | Race condition between the check and the insert |
| `SELECT … FOR UPDATE` on overlapping bookings | Range locks / gap locks, deadlocks under load, behaviour differs between MySQL and MariaDB |
| Counter per room type per date | Needs a row per date pre-created; complex to keep in sync with physical rooms |
| **One row per (room, night) with a primary key** | Correctness enforced by a unique index; cheap single-row inserts |

## Decision
`room_nights(room_id, night, booking_id)` with `PRIMARY KEY (room_id, night)`. A reservation inserts all nights in one transaction; error 1062 means "taken", so the engine rolls back and tries the next free room of the same type (bounded retries).

## Consequences
* ✅ Works identically on 1 or N app servers; proven by `ConcurrentBookingTest` (parallel processes).
* ✅ Availability query is a simple `NOT EXISTS` on the primary key.
* ⚠️ Row count grows with occupancy (~110M/year at full scale) → partition by year (roadmap T18).
* ⚠️ Cancellation/expiry must delete the nights — done inside the same service method.
