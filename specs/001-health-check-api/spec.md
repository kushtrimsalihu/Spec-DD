# Feature Name

Application Health Check API

# Problem Statement

The application currently exposes no reliable way for external monitoring tools
(uptime probes, load balancers, Kubernetes liveness/readiness probes) or
deployment pipelines to verify that the running instance is healthy and that
its critical dependencies are reachable. Without such an endpoint, outages can
go undetected and automated deploys cannot make informed rollout decisions.

A dedicated, lightweight endpoint is required that answers a single question:
"Is this instance able to serve traffic right now?"

# Goals

The endpoint should:

- Confirm application availability.
- Check required dependencies (database connectivity).
- Return predictable, machine-readable JSON responses.
- Avoid exposing sensitive information under any failure mode.
- Be cheap enough to be polled every few seconds.

# Functional Requirements

## Endpoint

```
GET /api/health
```

## Healthy Application Response

When the application is healthy:

HTTP Status:

```
200 OK
```

Response:

```json
{
    "status": "healthy",
    "database": "connected",
    "timestamp": "ISO timestamp"
}
```

## Unhealthy Application Response

When a dependency fails:

HTTP Status:

```
500 Internal Server Error
```

Response:

```json
{
    "status": "unhealthy",
    "message": "Service unavailable"
}
```

The response must NOT expose:

- Database credentials.
- SQL errors.
- Stack traces.
- Internal file paths.
- Environment variables.

# Technical Requirements

The implementation must:

- Follow Laravel architecture best practices.
- Use existing project conventions (thin controllers, container-based DI).
- Separate business logic from controllers via a dedicated service class.
- Include automated feature tests.
- Avoid unnecessary dependencies (no new composer packages).
- Never rethrow raw exception messages to the client.

# Acceptance Criteria

## Scenario 1 - Healthy application

Given:
Laravel application and database are available.

When:
`GET /api/health` is called.

Then:

- Response status is `200`.
- Response contains `status` equal to `"healthy"`.
- Response contains `database` equal to `"connected"`.
- Response contains an ISO 8601 `timestamp`.

## Scenario 2 - Dependency failure

Given:
Database connection fails.

When:
`GET /api/health` is called.

Then:

- Response status is `500`.
- Response contains `status` equal to `"unhealthy"`.
- Response contains `message` equal to `"Service unavailable"`.
- No sensitive information (credentials, SQL, stack traces, paths, env vars)
  appears anywhere in the payload.

## Scenario 3 - Unsupported HTTP method

Given:
The endpoint is registered for `GET` only.

When:
`POST /api/health` is called.

Then:

- Laravel rejects the request with `405 Method Not Allowed` per framework
  standards.
