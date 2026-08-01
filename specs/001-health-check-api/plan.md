# Plan - Application Health Check API

## Technical context

- Laravel 13.23 on PHP 8.3.
- Slim skeleton; `routes/api.php` not scaffolded by default.
- Exception handler already renders JSON for `api/*` routes
  (`bootstrap/app.php`).
- Test runner: PHPUnit 12.5 with in-memory SQLite.

## Constitution check

| Principle                          | How this plan satisfies it                          |
|------------------------------------|-----------------------------------------------------|
| I. Specification-first             | `spec.md` written before this plan.                 |
| III. Traceable acceptance criteria | Each scenario maps to a feature test.               |
| IV. Thin controllers               | Invokable controller delegates to a service.        |
| V. Opaque failure surfaces         | `catch (\Throwable)` + fixed message on failure.    |
| VI. DI over globals                | Service injected via constructor.                   |
| VII. No unnecessary dependencies   | No new Composer packages.                           |
| VIII. Test coverage part of done   | Four feature tests required before merge.           |

## Architectural approach

- Register `routes/api.php` manually in `bootstrap/app.php` with the
  `/api` prefix. Avoids pulling Sanctum via `php artisan install:api`.
- `App\Services\HealthCheckService` owns the domain logic:
  - Probes `DB::connection()->getPdo()`.
  - Wraps every dependency call in `try / catch (\Throwable)`.
  - Returns a normalized `['healthy' => bool, 'payload' => array]` result.
- `App\Http\Controllers\HealthController` is invokable, constructor-injects
  the service, and maps `healthy` to a `200` or `500` JSON response.

## Files to create

- `app/Http/Controllers/HealthController.php`
- `app/Services/HealthCheckService.php`
- `routes/api.php`
- `tests/Feature/HealthCheckTest.php`

## Files to modify

- `bootstrap/app.php` - register api routes.

## Risks

- Leaking driver-level exception messages if the catch scope is too narrow →
  mitigated by `catch (\Throwable)`.
- Health probe becoming expensive under load → `getPdo()` only opens the
  connection, no query executed.
- Simulating a failing DB inside tests is awkward → override the service
  binding in the container instead of breaking sqlite `:memory:`.
