# Changelog

## [2.5.0] — 2026-12

### Added
- Live-server installer: `/install?key=INSTALL_KEY` creates the tables and the platform admin with the password typed there, shows a server requirements check, and can load the demo catalog with locked demo accounts. Closes itself once installed.
- `php bin/console schedule:run`: one cron line for shared hosting (queues, expired holds, daily no-shows).
- SEO: canonical links, Arabic/English alternates (`?lang=ar|en`), `robots.txt`, `sitemap.xml`, Open Graph/Twitter tags, `Hotel` and `WebSite` structured data, a description on every public page, and `noindex` on private pages and outside production.
- Contact details and social links come from `.env` (`CONTACT_*`, `SOCIAL_*`); empty ones are hidden.
- Hostinger deployment guide (`docs/deploy-hostinger.md`).

### Security
- Plain-http visits redirect to https when `APP_URL` is https.
- Scripts can never run from `public/uploads`.
- Responses send `Vary: Cookie, Accept-Language`.

### Changed
- gzip compression and expiry headers for static files.

## [2.4.0] — 2026-12

### Added
- Hotel photo galleries (up to 12 photos) with a mosaic and a full-screen viewer; highlights ("what stands out") in English and Arabic, editable by the hotel.
- Suggested hotels on every hotel page: same city closest in class, and the same class in other destinations.
- Responsive `srcset` photos across the site (up to 3200 px for high-density screens).
- Migration 0014 (`hotels.gallery`, `hotels.highlights`).

### Fixed
- Line splitting of Arabic text in forms (the `\R` pattern now runs in UTF-8 mode).

## [2.3.0] — 2026-12

### Added
- Destinations (9) with pages, highlights and city maps; an interactive hotel map with city selection and a 1–7 star class filter (`/map`, `/map/{slug}/hotels`).
- Star scale widened to 1–7 (6 and 7 are marketing tiers for palaces and island resorts).
- Promo codes (platform and hotel), loyalty points, add-on services and company bookings of up to 5 rooms at checkout, with a live price quote.
- Verified guest reviews with aspect scores, hotel replies and admin moderation.
- VAT tax invoices with per-hotel gap-free numbers, ZATCA QR code, credit notes and a printable layout.
- Pages: offers, about, help centre, contact (with an admin inbox) and demo terms / privacy.
- Demo data: 27 fictional hotels across 9 destinations with Arabic names, coordinates, photos, stays, reviews and invoices.
- Migrations 0011–0013.

### Changed
- New home page (hero slideshow, destination mosaic, map preview, hotel classes, offers, reviews) and a Red Sea teal / gold palette with Marcellus headings.
- Hotel page: availability box in the sidebar, guest reviews, score card, extras and location map.

## [2.2.0] — 2026-12

### Added
- Arabic / English interface: translator with English source keys, Arabic catalog, CLDR plural rules (six Arabic forms), localized dates and money, `__()` / `__n()` / `fdate()` helpers.
- Right-to-left layout for Arabic (`rtl.css` over the template and Bootstrap 4), Arabic fonts, language switch in the navbar (cookie + saved on the account).
- Language picked from the visitor's choice, then the browser's Accept-Language, then `APP_LOCALE`.
- Emails written in the guest's language; notifications stored once and shown in each reader's language.
- City search accepts Arabic names (e.g. الرياض).
- Migration 0010: `users.locale`, `notifications.params`.
- Test that fails when an interface string has no Arabic translation.

## [2.1.0] — 2026-12

### Added
- In-app notifications with an unread bell (polling JSON feed), a notifications page and mark-all-read.
- Payment webhooks: `POST /webhooks/{provider}` with signature checks, de-duplication and queued processing; sandbox gateway sends signed `checkout.order.approved` events; PayPal webhook verification.
- Outgoing hotel webhooks: endpoints per hotel with event filters, HMAC signatures, retries with backoff, delivery log, test ping and redelivery; SSRF guard on URLs.
- Platform admin pages for payments and received webhook events (with retry for failed events).

### Changed
- Public pages and back office restored to the original Vacation Rental template identity, recoloured; Font Awesome served locally.
- HTTP client moved to the core so payments and integrations share it.

## [2.0.0] — 2026-12

Complete rebuild of the 2025 prototype as a multi-hotel platform. See `docs/02-roadmap.md` for the plan of each phase.

### Added
- Framework-free core: DI container, router with middleware, PDO layer with nested transactions and read replica support, SQL migrations, CLI.
- Identity: registration, login with rate limiting and session regeneration, account page, platform admin role.
- Hotel catalog: hotels, room types, physical rooms, amenities, city/date/guest search with keyset pagination and versioned cache.
- Booking engine: room-night inventory lock (no double booking), idempotent reservations, online payment holds with expiry, guest cancellation window, front-desk lifecycle, no-show job.
- Payments: gateway interface, local sandbox gateway, PayPal Checkout with server-side capture and automatic refunds.
- Hotel back office: overview, front desk, bookings, room types, rooms, team roles, activity log.
- Platform admin: approve/suspend hotels, activate/deactivate users, 30-day figures.
- Queued booking emails with retries and backoff; audit trail.
- Local web installer (`/install`) for XAMPP machines without a PHP command line.
- Test suite (unit, integration, HTTP feature tests), parallel booking race test, query plan test, CI on PHP 8.2/8.3 + MySQL 8.
- System design, roadmap, ADRs and performance evidence in `docs/`.

### Fixed (from v1)
- Home page and room page crashed with HTTP 500.
- The same room could be booked twice for the same night.
- Missing CSRF protection, session fixation, unescaped output, hard-coded URLs, missing database schema.

### Moved
- The original v1 code to `legacy/` (not served).

## [1.0.0] — 2025-04
- First procedural prototype: hotel/room listing, registration, login and a basic booking form.
