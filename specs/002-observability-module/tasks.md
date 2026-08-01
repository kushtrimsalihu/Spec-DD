# Observability Module - Tasks

## Backend

- [ ] Create `App\HealthChecks\ProbeResult` value object.
- [ ] Create `App\HealthChecks\ProbeInterface`.
- [ ] Create `DatabaseProbe`, `CacheProbe`, `StorageProbe`.
- [ ] Create `App\HealthChecks\ProbeRunner` (executes probes, measures
      duration, isolates failures).
- [ ] Create `config/health.php` listing registered probe classes.
- [ ] Create `App\Providers\HealthServiceProvider` binding the runner.
- [ ] Register the provider in `bootstrap/providers.php`.
- [ ] Create `LivenessController`, `ReadinessController`, `MetricsController`.
- [ ] Add routes to `routes/api.php`.

## Testing

- [ ] Unit tests for each probe (happy path + failure path via mock/stub).
- [ ] Feature test for liveness.
- [ ] Feature test for readiness (all up + one down).
- [ ] Feature test for metrics (format + values).
- [ ] Feature test for method rejection on new endpoints.
- [ ] Feature test asserting no sensitive data in a forced-failure readiness
      response.
- [ ] Existing `HealthCheckTest` continues to pass.

## Documentation

- [ ] Update `README.md` with new endpoints and metric names.
- [ ] Extend `specs/summary.md` with a follow-up section covering the
      observability module.
