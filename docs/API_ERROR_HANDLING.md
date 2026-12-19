# API Error Handling

**Purpose:** Standard error contract, codes, validation format, logging and client handling.
**Related:** [API_SPECIFICATION.md](API_SPECIFICATION.md), [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md)

## 1. Error Envelope

All non-2xx API responses are JSON (`Content-Type: application/json`), never HTML, never stack traces in production.

```json
{
  "error": {
    "code": "validation_failed",
    "message": "The given data was invalid.",
    "status": 422,
    "details": { "email": ["The email field must be a valid email address."] },
    "request_id": "01JABCDEF123456789XYZ"
  }
}
```

| Field | Notes |
|-------|-------|
| `code` | Stable machine-readable snake_case |
| `message` | Human-readable English; safe to show |
| `status` | Mirrors HTTP status |
| `details` | Optional; object for validation (field → messages), array/object otherwise |
| `request_id` | Equals `X-Request-Id` response header (ULID) |

## 2. Error Catalogue

| HTTP | `code` | When |
|------|--------|------|
| 400 | `bad_request` | Malformed JSON/params (e.g. invalid `sort` key) |
| 401 | `unauthenticated` | Missing/invalid token on protected route |
| 403 | `forbidden` | Token lacks ability / signed URL invalid |
| 404 | `not_found` | Resource missing, unpublished or soft-deleted |
| 405 | `method_not_allowed` | — |
| 409 | `conflict` | e.g. subscriber already confirmed |
| 410 | `gone` | Redirect entry with 410, or expired confirmation token |
| 413 | `payload_too_large` | Body > limit |
| 415 | `unsupported_media_type` | Non-JSON body on JSON endpoint |
| 422 | `validation_failed` | Validation errors |
| 422 | `spam_detected` | Turnstile/honeypot failed |
| 429 | `rate_limited` | Throttle hit; `Retry-After` header set |
| 500 | `server_error` | Unhandled exception (generic message) |
| 502/503 | `upstream_unavailable` / `service_unavailable` | Dependency/maintenance |

## 3. Implementation (Laravel)

- Single `ApiExceptionRenderer` registered in `bootstrap/app.php` `withExceptions`: for requests matching `api/*` or `Accept: application/json`, map exceptions (`ValidationException`, `ModelNotFoundException`→404, `AuthenticationException`, `AuthorizationException`, `ThrottleRequestsException`, `HttpException`, fallback) to the envelope.
- `ForceJson` middleware sets `Accept: application/json` on API routes.
- 5xx exceptions are reported (log with context: request_id, route, user id hash) and optionally forwarded to Telegram `website_error` (rate-limited, see [TELEGRAM_NOTIFICATION_SYSTEM.md](TELEGRAM_NOTIFICATION_SYSTEM.md)).
- `APP_DEBUG=false` in production; no exception messages for 500.
- Validation messages customised in `lang/en/validation.php`; attribute names humanised.

## 4. Client (Next.js) Handling

| API result | Frontend behaviour |
|------------|--------------------|
| 404 on detail fetch | `notFound()` |
| 422 from Server Action | Return field errors to form state; focus first invalid field; `aria-live` summary |
| 429 | Show "Too many attempts. Please try again in {n} minutes." using `Retry-After` |
| 5xx / timeout on page render | Use stale cache; else `error.tsx` with request id displayed (small) for support |
| Network failure on analytics beacon | Silent drop |

## 5. Idempotency & Retries

- GET: safe to retry (frontend retries once).
- `POST /contact` and `/newsletter/subscribe` accept optional `Idempotency-Key` header (cached 10 min in Redis) to avoid duplicates on double-submit.
- `/collect` is fire-and-forget; always returns `202` (even for dropped bots) to avoid leaking filter rules.

## 6. Logging Fields

`request_id, method, path, status, duration_ms, user_id|null, ip_hash, error_code, exception_class (5xx only)`. No request bodies for contact/newsletter; no tokens.
