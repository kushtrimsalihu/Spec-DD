# Plan - Observability Module

## Technical context

- Builds on `001-health-check-api`. The original `/api/health` contract
  is frozen and must not change.
- Adds three new endpoints and a Prometheus-format metrics surface.

## Constitution check

| Principle                          | How this plan satisfies it                                      |
|------------------------------------|-----------------------------------------------------------------|
| I. Specification-first             | `spec.md` authored before this plan.                            |
| III. Traceable acceptance criteria | Every scenario maps to a unit or feature test.                  |
| IV. Thin controllers               | Three new controllers; all business logic in the probe runner.  |
| V. Opaque failure surfaces         | Failed probes render as `{status: "down"}`; nothing more.       |
| VI. DI over globals                | Probes and runner resolved through the container.               |
| VII. No unnecessary dependencies   | Prometheus text format emitted by hand; no client library.      |
| IX. Backward compatibility        | Original `/api/health` shape and tests preserved.               |

## Architectural approach

- Introduce a `ProbeInterface` (`name(): string`, `check(): bool`).
- Value object `ProbeResult` (name, up, durationSeconds) with named
  constructors `up()` / `down()`.
- `ProbeRunner` iterates over injected probes, times each one with
  `microtime(true)` and isolates failures with `catch (\Throwable)`.
- Probes are declared in `config/health.php` and materialised by
  `HealthServiceProvider` into a singleton `ProbeRunner`.
- Three invokable controllers:
  - `LivenessController` - no probes, always `200`, `{status: "alive"}`.
  - `ReadinessController` - runs probes, `200` when all up, `503` when
    any down; includes `duration_ms` per up probe.
  - `MetricsController` - Prometheus text: `app_up`, `app_probe_up{...}`,
    `app_probe_duration_seconds{...}`.

## Files to create

- `app/HealthChecks/{ProbeInterface,ProbeResult,ProbeRunner,DatabaseProbe,CacheProbe,StorageProbe}.php`
- `app/Http/Controllers/{LivenessController,ReadinessController,MetricsController}.php`
- `app/Providers/HealthServiceProvider.php`
- `config/health.php`
- `tests/Feature/{Liveness,Readiness,Metrics}Test.php`
- `tests/Unit/ProbeRunnerTest.php`

## Files to modify

- `routes/api.php` - three new routes.
- `bootstrap/providers.php` - register `HealthServiceProvider`.

## Risks

- Probe stampede if scrapers hit `/api/metrics` and `/api/health/ready`
  concurrently. Acceptable for now (probes are cheap); can add a short
  cache in a future feature.
- Storage probe touches disk on every scrape. Uses `uniqid()` filename
  and immediately deletes to avoid leftover artifacts.
- Backward compatibility with feature 001 → asserted by keeping the
  original test suite unmodified.
