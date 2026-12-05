# ADR-001 · Modular monolith in native PHP

**Status:** accepted

## Context
The project started as procedural PHP pages (`handel/*.php`) that mixed SQL, validation and HTML. It must stay native PHP (deployable on XAMPP / shared hosting, no framework), but needs to support several hotels, a back office and future growth.

## Decision
* One deployable application with a **small in-house core** (container, router, middleware, PDO wrapper, migrator, views) and **business modules** under `src/Modules`.
* Modules depend on each other only through `Contracts/` interfaces and domain events.
* **Zero runtime dependencies.** Composer is used only for dev tooling (PHPUnit) and autoloading; `bootstrap/autoload.php` falls back to a built-in PSR-4 loader and `App\Core\Support\Env` reads `.env`, so a plain XAMPP copy runs without `composer install`.

## Consequences
* ✅ Runs anywhere PHP 8.2 + MySQL run; one codebase from XAMPP to a load-balanced cluster.
* ✅ A module can later be extracted into a service because its boundary is already an interface.
* ⚠️ We own the core code, so it must be tested like product code (`tests/Unit/Core`).
