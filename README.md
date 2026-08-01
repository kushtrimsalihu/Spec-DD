# SDD - Spec-Driven Development Exercise

A Laravel 13 project built as a Spec-Driven Development (SDD) exercise. The
feature implemented is a production-style **Application Health Check API**
intended for use by monitoring systems, load balancers and deployment
pipelines.

## Stack

- Laravel 13.23
- PHP 8.3
- PHPUnit 12.5
- SQLite (default) - swap via `.env` for any Laravel-supported driver

## Project layout

```
app/
 ├── HealthChecks/
 │    ├── ProbeInterface.php                  contract for pluggable probes
 │    ├── ProbeResult.php                     value object (name, up, duration)
 │    ├── ProbeRunner.php                     executes and isolates probes
 │    ├── DatabaseProbe.php
 │    ├── CacheProbe.php
 │    └── StorageProbe.php
 ├── Http/Controllers/
 │    ├── HealthController.php                aggregated /api/health
 │    ├── LivenessController.php              /api/health/live
 │    ├── ReadinessController.php             /api/health/ready
 │    └── MetricsController.php               /api/metrics
 ├── Providers/HealthServiceProvider.php      binds ProbeRunner from config
 └── Services/HealthCheckService.php          original service (unchanged contract)

config/health.php                             registered probe list
routes/api.php                                route table
tests/
 ├── Feature/{HealthCheck,Liveness,Readiness,Metrics}Test.php
 └── Unit/ProbeRunnerTest.php

.specify/memory/
 └── constitution.md                          project-wide non-negotiable rules

specs/
 ├── 001-health-check-api/
 │    ├── spec.md                             what & why
 │    ├── plan.md                             how & risks
 │    └── tasks.md                            work items
 ├── 002-observability-module/
 │    ├── spec.md
 │    ├── plan.md
 │    └── tasks.md
 └── summary.md                               SDD retrospective
```

## Getting started

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

The application will be available at `http://127.0.0.1:8000`.

## Observability endpoints

| Method | Path                | Purpose                                     |
|--------|---------------------|---------------------------------------------|
| GET    | `/api/health`       | Aggregated health (backward-compatible)     |
| GET    | `/api/health/live`  | Liveness - is the process alive?            |
| GET    | `/api/health/ready` | Readiness - are all dependencies reachable? |
| GET    | `/api/metrics`      | Prometheus text metrics                     |

## Health Check API

### Endpoint

```
GET /api/health
```

### Healthy response - `200 OK`

```json
{
    "status": "healthy",
    "database": "connected",
    "timestamp": "2026-07-29T15:20:02+00:00"
}
```

### Unhealthy response - `500 Internal Server Error`

```json
{
    "status": "unhealthy",
    "message": "Service unavailable"
}
```

The unhealthy payload is deliberately opaque. It never exposes credentials,
SQL errors, stack traces, file paths or environment variables.

### Method not allowed - `405`

Any method other than `GET` / `HEAD` is rejected by Laravel's router.

## Liveness - `GET /api/health/live`

Always `200 OK` while the PHP handler can execute.

```json
{
    "status": "alive",
    "timestamp": "2026-07-29T20:00:00+00:00"
}
```

## Readiness - `GET /api/health/ready`

`200 OK` when every registered probe passes, `503 Service Unavailable`
otherwise.

```json
{
    "status": "ready",
    "checks": {
        "database": { "status": "up", "duration_ms": 2 },
        "cache":    { "status": "up", "duration_ms": 1 },
        "storage":  { "status": "up", "duration_ms": 0 }
    },
    "timestamp": "2026-07-29T20:00:00+00:00"
}
```

Failed probes appear as `{ "status": "down" }` with no diagnostic detail.

## Metrics - `GET /api/metrics`

Prometheus text exposition format (`Content-Type: text/plain; version=0.0.4`):

```
# HELP app_up 1 if the application process is running.
# TYPE app_up gauge
app_up 1
# HELP app_probe_up 1 if the probe passed, 0 otherwise.
# TYPE app_probe_up gauge
app_probe_up{probe="database"} 1
app_probe_up{probe="cache"} 1
app_probe_up{probe="storage"} 1
# HELP app_probe_duration_seconds Duration of the last probe execution.
# TYPE app_probe_duration_seconds gauge
app_probe_duration_seconds{probe="database"} 0.002100
```

## Registering additional probes

1. Implement `App\HealthChecks\ProbeInterface`.
2. Add the class name to the `probes` array in `config/health.php`.

No other change is required - `HealthServiceProvider` will resolve it and
`ProbeRunner` will execute it on every readiness or metrics request.

### Usage examples

Shell probe:

```bash
curl -sf http://127.0.0.1:8000/api/health || alert
```

Kubernetes probes:

```yaml
livenessProbe:
  httpGet:
    path: /api/health/live
    port: 80
  periodSeconds: 10
  failureThreshold: 3
readinessProbe:
  httpGet:
    path: /api/health/ready
    port: 80
  periodSeconds: 5
  failureThreshold: 2
```

## Running the tests

```powershell
php artisan test
```

Expected output:

```
Tests:    16 passed (61 assertions)
```

Run only the health-check suite:

```powershell
php artisan test --filter=HealthCheckTest
```

## Spec-Driven Development workflow (GitHub Spec Kit layout)

1. **Constitution** - `.specify/memory/constitution.md` defines the
   non-negotiable rules every feature must respect.
2. **Specify** - for each feature, write `specs/<NNN-feature>/spec.md`
   describing scope, contracts and acceptance criteria.
3. **Plan** - write `specs/<NNN-feature>/plan.md` describing the
   architectural approach, files touched, risks, and a constitution
   compliance check.
4. **Tasks** - decompose the plan into `specs/<NNN-feature>/tasks.md`.
5. **Implement** - write code strictly against the tasks.
6. **Validate** - run the automated test suite; every acceptance criterion
   maps to at least one assertion.
7. **Retrospect** - capture lessons in `specs/summary.md`.

Two features have been delivered under this workflow:

- `specs/001-health-check-api/` - baseline `GET /api/health`.
- `specs/002-observability-module/` - liveness, readiness, Prometheus
  metrics.

## Architecture notes

- Controller is invokable and only maps a boolean result to an HTTP status.
- All dependency-probing logic lives in `HealthCheckService`.
- `catch (\Throwable)` guarantees no low-level driver error can escape.
- API routes are registered manually in `bootstrap/app.php` to avoid pulling
  in Laravel Sanctum via `php artisan install:api`.
- No new Composer packages were added for this feature.
