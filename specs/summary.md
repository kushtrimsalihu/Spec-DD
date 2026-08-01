# Implementation Summary

## Specification

The full specification lives at `specs/001-health-check-api/spec.md`.
The implementation plan lives at `specs/001-health-check-api/plan.md` and
the task breakdown at `specs/001-health-check-api/tasks.md`.

## Implementation

### Files created

- `specs/001-health-check-api/spec.md` - feature specification.
- `specs/001-health-check-api/plan.md` - architectural plan.
- `specs/001-health-check-api/tasks.md` - implementation task list.
- `specs/summary.md` - this document.
- `.specify/memory/constitution.md` - project-wide non-negotiable rules.
- `app/Services/HealthCheckService.php` - encapsulates dependency probing and
  builds the safe payload for both healthy and unhealthy branches.
- `app/Http/Controllers/HealthController.php` - single-action invokable
  controller that delegates to the service and maps the result to an HTTP
  status code.
- `routes/api.php` - declares the `GET /api/health` route.
- `tests/Feature/HealthCheckTest.php` - four feature tests covering the
  acceptance criteria.

### Files modified

- `bootstrap/app.php` - registered `routes/api.php` with the `/api` prefix so
  the endpoint is exposed at `/api/health`. Laravel 13's slim skeleton does
  not scaffold API routes by default.

### Architecture decisions

- **Thin controller, fat service.** All logic - the DB ping, the exception
  handling, and the payload shaping - lives in `HealthCheckService`. The
  controller only maps the boolean result to an HTTP status.
- **Invokable controller.** The endpoint is a single action, so
  `__invoke` reads better than an arbitrarily named method.
- **`catch (\Throwable)`** rather than `catch (\Exception)`. PDO connection
  failures can surface as `Error` subclasses in some configurations; catching
  `Throwable` guarantees nothing bubbles up to the client.
- **No exception details in the response.** The unhealthy payload is a fixed
  string. Diagnostic information belongs in server-side logs, not in a
  publicly reachable probe endpoint.
- **Manual API route registration** instead of `php artisan install:api`, to
  avoid pulling in Laravel Sanctum which is unnecessary for this feature.
- **Cheap probe.** `DB::connection()->getPdo()` establishes the connection
  without running a query, which is safe to call at high frequency.

## Testing

### Tests added

`tests/Feature/HealthCheckTest.php`:

1. `test_returns_healthy_payload_when_application_and_database_are_available`
2. `test_returns_unhealthy_payload_when_a_dependency_fails`
3. `test_unhealthy_response_never_leaks_sensitive_information`
4. `test_rejects_unsupported_http_methods`

The failure-path tests swap `HealthCheckService` with an anonymous subclass
via `$this->app->instance(...)`. This exercises the controller's real error
path without needing to physically break the test database connection.

### Test results

```
Tests\Unit\ExampleTest              1 passed
Tests\Feature\ExampleTest           1 passed
Tests\Feature\HealthCheckTest       4 passed

Tests:    6 passed (19 assertions)
```

### Validation performed

Every acceptance criterion from the specification is covered by an assertion:

| Criterion                                | Test                                                    |
|------------------------------------------|---------------------------------------------------------|
| 200 on healthy                           | `test_returns_healthy_payload_when_application_...`     |
| Healthy JSON shape and values            | `assertJson` + `assertJsonStructure`                    |
| 500 on dependency failure                | `test_returns_unhealthy_payload_when_a_dependency_...`  |
| Exact unhealthy JSON shape               | `assertExactJson`                                       |
| No sensitive tokens in payload           | `test_unhealthy_response_never_leaks_sensitive_...`     |
| 405 on unsupported methods               | `test_rejects_unsupported_http_methods`                 |

## Endpoint usage

Monitoring tool example:

```
curl -sf http://your-host/api/health || alert
```

Kubernetes liveness probe example:

```yaml
livenessProbe:
  httpGet:
    path: /api/health
    port: 80
  periodSeconds: 10
  failureThreshold: 3
```

Possible responses:

- `200 OK` - `{ "status": "healthy", "database": "connected", "timestamp": "..." }`
- `500 Internal Server Error` - `{ "status": "unhealthy", "message": "Service unavailable" }`
- `405 Method Not Allowed` - any method other than `GET` or `HEAD`.

## SDD Reflection

### How defining the specification before coding helped

Writing the spec first forced explicit decisions about the response contract
(field names, status codes, forbidden data) before a single line of code was
written. That contract then became a fixed target: implementation and tests
could each be checked against the same document rather than against each
other.

### How acceptance criteria guided implementation

Each scenario in the spec translated one-to-one into a feature test. That
mapping made it obvious when the implementation was "done" - the definition
of done was not "code compiles" but "every scenario asserts green".
The Scenario 2 requirement that no sensitive information leak drove a
specific defensive decision (returning a hardcoded message rather than
`$exception->getMessage()`), which is exactly the kind of subtle rule that
gets forgotten under time pressure without a spec.

### Challenges discovered during development

- Laravel 11+ / 13 no longer scaffolds `routes/api.php`. Discovering this
  during Phase 1 avoided a wasted debugging cycle in Phase 4.
- Simulating a real database outage inside PHPUnit is awkward. Overriding
  the service in the container turned out to be cleaner than trying to
  invalidate the sqlite `:memory:` connection at runtime, and it also more
  honestly reflects the seam we actually want to test: the controller's
  handling of a `healthy => false` result.

### What could be improved next time

- Add an OpenAPI fragment alongside the markdown spec so the contract is
  also machine-readable.
- Extend the service with pluggable "probes" (cache, queue, storage) so new
  dependencies can be added without rewriting the controller.
- Move the forbidden-token list in the leak test into a shared dataset so
  the same guarantee can be reused by other public endpoints.

---

# Follow-up: Observability Module

The pluggable-probes idea listed above was implemented as a second SDD
iteration. See `specs/002-observability-module/spec.md`,
`specs/002-observability-module/plan.md` and
`specs/002-observability-module/tasks.md`.

## What was added

- `App\HealthChecks\ProbeInterface` and `ProbeResult` value object.
- `DatabaseProbe`, `CacheProbe`, `StorageProbe` - each isolated by
  `catch (\Throwable)`.
- `ProbeRunner` - executes probes, measures per-probe wall-clock duration,
  and isolates failures so one broken probe cannot poison the others.
- `config/health.php` - declarative probe registration. Adding a new probe
  is a one-line edit.
- `HealthServiceProvider` - binds `ProbeRunner` in the container from the
  config array.
- Three new invokable controllers: `LivenessController`,
  `ReadinessController`, `MetricsController`.
- New routes: `GET /api/health/live`, `GET /api/health/ready`,
  `GET /api/metrics`.
- Prometheus text exposition at `/api/metrics` (gauges: `app_up`,
  `app_probe_up{probe=...}`, `app_probe_duration_seconds{probe=...}`).

## Backward compatibility

The original `/api/health` contract is preserved unchanged. Its four
original tests still pass without modification.

## Tests added

- `tests/Unit/ProbeRunnerTest.php` - verifies exception isolation and
  duration measurement without touching the framework.
- `tests/Feature/LivenessTest.php`
- `tests/Feature/ReadinessTest.php` (healthy, unhealthy, leak-prevention,
  method rejection)
- `tests/Feature/MetricsTest.php`

Final suite: **16 passed, 61 assertions**.

## Second-round SDD reflection

- Writing the observability spec first surfaced a design question that
  would have gone unanswered under an "just add endpoints" approach: does
  `/api/health` change, or does it remain frozen? Making the answer
  explicit in Scenario 5 ("Backward compatibility") prevented an accidental
  breaking change.
- The probe abstraction fell out of Scenario 2's requirement to report
  per-probe status - the design was driven by the desired output shape,
  not by the taxonomy of dependencies. That is exactly what SDD is
  supposed to do.
- The `ProbeRunner` isolation behavior emerged from Scenario 3 (one
  failing probe must not hide the others' state). Without the spec, it
  would have been tempting to short-circuit on the first failure.
