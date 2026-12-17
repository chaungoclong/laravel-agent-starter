# HTTP API Design

Standard conventions for all endpoints in `routes/api.php` and `app/Modules/<Module>/<Slice>/`.

## 1. Routing & URLs

- Register routes in `routes/api.php`; Laravel applies the `/api` prefix automatically (never repeat `/api` in route paths).
- Use plural kebab-case nouns for collections (`/products`, `/order-items`) and kebab-case sub-resources (`/products/{productId}/pricing-summary`).
- Bind each route directly to a slice's single-action invokable controller (`<Slice>Controller::__invoke`).
- Name route parameters in `camelCase` matching the controller argument (`{productId}` -> `int $productId`).
- Constrain positive integer ID route parameters with `->where('<param>', '[1-9][0-9]{0,17}')` so invalid, zero, negative, or overflowing IDs return `404` before reaching the application layer.
- Use standard HTTP verbs: `GET` (read), `POST` (create or non-idempotent command), `PUT` (full replace), `PATCH` (partial update), `DELETE` (remove).

## 2. Request Input & Validation

- Use `snake_case` for query parameters and JSON request body fields.
- Validate query parameters and request body fields in a Laravel `FormRequest`. Read the validated fields with `validated()` in the controller.
- Construct a typed `<Slice>Command` or `<Slice>Query` from validated input and pass it to `<Slice>Handler::handle()`.
- Validate optional query parameters with `['sometimes', 'required', ...]` so omitted params use defaults while empty or malformed values fail with `422`.
- Explicitly bound string lengths and integer ranges (for pagination `page`, cap at `intdiv(PHP_INT_MAX, self::MAX_PER_PAGE)`).

## 3. Response Envelopes & Serialization

- Always return `Illuminate\Http\JsonResponse` (JSON exception rendering for `/api/*` is configured in `bootstrap/app.php`).
- Use `snake_case` for all JSON response keys.
- **Single resource or summary** (`GET /resources/{id}`, `POST`, `PUT`, `PATCH`): return a flat JSON object with no `data` wrapper (for example, `{"id": 1, "price": "199.90", "currency": "USD"}`).
- **Paginated collection** (`GET /resources`): return `{"data": [...], "meta": {"current_page": int, "per_page": int, "total": int, "last_page": int}}`.
- **Empty collection**: return `200 OK` with `data: []` and valid `meta` (`total: 0`, `last_page: 1`), never `404`.
- **No-body success** (`DELETE` or void command): return `204 No Content` with an empty body (`new JsonResponse(null, 204)`).
- Serialize resource data through response DTOs and map them explicitly to arrays in the controller or a slice-local mapper.

## 4. Data Types & Formatting

- IDs: positive integers (`int`).
- Money and fixed-precision decimals: decimal strings (for example, `"12.50"`), never floats.
- Currency: 3-letter uppercase ISO 4217 strings (for example, `"USD"`).
- Timestamps: ISO 8601 UTC strings (for example, `"2026-01-15T08:30:00Z"`).
- Booleans: JSON booleans (`true` / `false`), never `0` / `1`.
- Nulls: preserve consistent keys with explicit `null` for nullable fields instead of omitting keys conditionally.
- Enums: serialize backed enum values consistently.

## 5. Pagination, Filtering & Sorting

- Standard pagination query params: `page` (optional, default `1`, min `1`) and `per_page` (optional, default `15`, min `1`, max `100`).
- Always apply deterministic ordering (default `id` ascending) so page boundaries are stable.
- Use flat, explicit filter query params (for example, `?sku=DEMO-001`), exact-match unless documented otherwise, applied before pagination.
- Allow-list all filter and sort fields; never pass raw user input as SQL column names.

## 6. HTTP Status Codes

- `200 OK`: successful `GET`, `PUT`, `PATCH`, or synchronous command returning data.
- `201 Created`: successful `POST` creating a resource (return the created resource payload).
- `204 No Content`: successful `DELETE` or command with no payload.
- `401 Unauthorized` / `403 Forbidden`: unauthenticated / unauthorized (when authentication is enabled).
- `404 Not Found`: missing resource or invalid constrained route parameter.
- `409 Conflict`: domain state conflict (duplicate unique key, invalid state transition).
- `422 Unprocessable Content`: validation failure.
- `429 Too Many Requests`: rate limited (include `Retry-After`).
- `503 Service Unavailable`: transient contention or dependency unavailability (include `Retry-After`, such as `LockTimeoutException` in `bootstrap/app.php`).

## 7. Error Responses

- All `/api/*` errors render as JSON (`bootstrap/app.php`).
- Standard error shape: `{"message": "<safe human-readable message>"}`, plus `"errors": {"<field>": ["<message>"]}` for `422` validation errors.
- Map domain exceptions to HTTP status codes in `bootstrap/app.php` or the controller; never leak stack traces, SQL errors, or internals.
- Preserve existing exception mappings (`ModelNotFoundException` -> `404`, `ValidationException` -> `422`, `LockTimeoutException` -> `503` with `Retry-After`).

## 8. Contract Compatibility & Verification

- Preserve existing endpoint payloads, types, and error semantics unless the task explicitly requires a breaking change.
- Add or update feature tests in `tests/Feature/Modules/<Module>/<Slice>Test.php` using `*Json` helpers, asserting exact JSON shape, status codes, and failure paths (`404`, `422`, `409`, `503` as applicable).
