# Feature Name

Observability Module - Liveness, Readiness and Metrics

# Problem Statement

The original `GET /api/health` endpoint answers a single yes/no question and
does not distinguish between two distinct operational concerns that modern
orchestrators (Kubernetes, ECS, Nomad) and monitoring systems (Prometheus,
Datadog) rely on:

- **Liveness** - "is the process alive?" - used to decide whether to
  restart the container.
- **Readiness** - "is the process able to serve traffic right now?" - used
  to decide whether to route requests to it.

In addition, there is no machine-readable metrics surface that scrapers can
consume without parsing bespoke JSON.

This module introduces a coherent observability surface built on top of a
pluggable probe abstraction, without breaking the existing `/api/health`
contract.

# Goals

- Preserve the original `/api/health` contract byte-for-byte.
- Introduce dedicated liveness and readiness endpoints with distinct
  semantics.
- Make dependency probes pluggable and independently testable.
- Expose Prometheus-compatible text metrics.
- Keep every failure path opaque to the client - no leakage of credentials,
  driver messages, stack traces, file paths or environment variables.

# Functional Requirements

## Endpoints

```
GET /api/health           existing aggregated health (unchanged contract)
GET /api/health/live      liveness
GET /api/health/ready     readiness with per-probe detail
GET /api/metrics          Prometheus text exposition
```

Any method other than `GET` on any of the above must return `405`.

## Liveness - `GET /api/health/live`

Always returns `200 OK` while the PHP process can execute this handler.

```json
{
    "status": "alive",
    "timestamp": "2026-07-29T20:00:00+00:00"
}
```

## Readiness - `GET /api/health/ready`

- `200 OK` when every registered probe passes.
- `503 Service Unavailable` when at least one probe fails.

Response payload (both cases share the same shape):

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

When a probe fails, its entry becomes:

```json
"database": { "status": "down" }
```

and the top-level `status` becomes `"unready"`. No probe entry ever
contains an exception message.

## Metrics - `GET /api/metrics`

Content-Type: `text/plain; version=0.0.4`.

Exposition format (example):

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
app_probe_duration_seconds{probe="database"} 0.0021
```

Metric names, labels and help lines are stable and must not change without
a spec update.

# Technical Requirements

- Probes implement a shared `ProbeInterface` with a single `run(): ProbeResult`
  method.
- A `ProbeRunner` executes all registered probes, measures wall-clock
  duration, and catches `Throwable` per probe so a single failing probe
  cannot short-circuit the others.
- Probes are registered through a Laravel config file (`config/health.php`)
  and wired via a service provider - new probes can be added by editing
  config only.
- The original `HealthCheckService` continues to work and does not depend on
  the new abstractions (backward compatibility).
- No new Composer dependencies.
- All new code covered by feature and/or unit tests.

# Acceptance Criteria

## Scenario 1 - Liveness always responds

Given the process is running,
When `GET /api/health/live` is called,
Then the response is `200` with `status = "alive"` and an ISO 8601 timestamp.

## Scenario 2 - Readiness reports every probe

Given all probes pass,
When `GET /api/health/ready` is called,
Then the response is `200`, `status = "ready"`, and `checks` contains one
entry per registered probe with `status = "up"` and a numeric
`duration_ms`.

## Scenario 3 - Readiness fails when any probe fails

Given at least one probe fails,
When `GET /api/health/ready` is called,
Then the response is `503`, `status = "unready"`, the failing probe entry
is `{ "status": "down" }`, and no exception message, path, credential or
env var appears in the body.

## Scenario 4 - Metrics format

When `GET /api/metrics` is called,
Then the response is `200`, Content-Type starts with `text/plain`, and the
body contains the metrics `app_up`, `app_probe_up{probe="..."}` and
`app_probe_duration_seconds{probe="..."}` with valid numeric values.

## Scenario 5 - Backward compatibility

The existing acceptance criteria of `specs/001-health-check-api/spec.md`
continue to pass unmodified.

## Scenario 6 - Method rejection

`POST` (or any non-`GET`) on `/api/health/live`, `/api/health/ready` or
`/api/metrics` returns `405`.
