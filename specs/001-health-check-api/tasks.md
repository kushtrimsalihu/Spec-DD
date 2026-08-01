# Health Check API - Implementation Tasks

## Backend Tasks

- [ ] Register `routes/api.php` in `bootstrap/app.php`.
- [ ] Create `routes/api.php` with a single `GET /health` route.
- [ ] Create `App\Services\HealthCheckService`.
- [ ] Implement application-level "alive" indicator in the service.
- [ ] Implement database connectivity check via `DB::connection()->getPdo()`.
- [ ] Wrap dependency probes in `try / catch (\Throwable)` so nothing leaks.
- [ ] Create `App\Http\Controllers\HealthController`.
- [ ] Inject `HealthCheckService` via constructor.
- [ ] Return `200` with healthy payload or `500` with the safe unhealthy
      payload based on the service result.
- [ ] Ensure response `Content-Type` is `application/json`.

## Testing Tasks

- [ ] Add feature test `tests/Feature/HealthCheckTest.php`.
- [ ] Test: healthy scenario returns `200` and expected JSON shape.
- [ ] Test: database failure returns `500` and unhealthy payload.
- [ ] Test: response never contains credentials, SQL errors, stack traces,
      file paths, or environment variables.
- [ ] Test: `POST /api/health` returns `405`.
- [ ] Run the full suite and confirm all tests pass.

## Documentation Tasks

- [ ] Document the endpoint, method, and both response shapes.
- [ ] Document how to invoke the endpoint from monitoring / deployment tools.
- [ ] Produce the final SDD summary in `specs/summary.md`.
