# Legacy v1 (2025)

The original procedural version of the project, kept for reference only. It is **not served**:
the root `.htaccess` sends every request to `public/`.

Known problems of v1 that v2 fixes (see `docs/02-roadmap.md`, Phase 0):

- Home page 500 on Linux (`App/APP.php` vs `APP/`), room page 500 everywhere (wrong relative include)
- No availability check → the same room could be booked twice
- No CSRF protection, no session regeneration on login, unescaped output
- Hard-coded `http://localhost/hotel-booking`, no SQL schema in the repository

This folder can be deleted once v2 is in production.
