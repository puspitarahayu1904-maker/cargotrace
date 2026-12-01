# Architecture

```mermaid
flowchart LR
    B[Browser: Blade + Tailwind + Fetch API + Leaflet + Chart.js] --> R[Routes + Middleware<br/>auth, EnsureActive, RoleMiddleware, ForceJson, throttle]
    C[API client / Postman] --> R
    R --> K[Controllers: Web + Api<br/>validation + authorization]
    K --> P[Policies / Gate]
    K --> S[Service layer]
    S --> M[Eloquent models]
    M --> D[(MySQL)]
    S --> X[HTTP Client]
    X --> W[Open-Meteo weather]
    X --> G[Nominatim geocoding]
```

## Layers
- **HTTP layer:** routes, middleware and thin controllers (validation + authorization). No business rules here.
- **Service layer (`app/Services`):**
  - `ShipmentService` - create/update/assign/delete, status transition table, route lock rule.
  - `TrackingService` - event validation (time order, no future events, terminal shipments) and status changes in a DB transaction.
  - `ExceptionService` - exception lifecycle, ETA recalculation, alerts.
  - `EtaService` - deterministic ETA/delay/severity rules and thresholds.
  - `PositionService` - route polyline and simulated vessel position.
  - `StatsService`, `Notifier`, `WeatherService`, `GeocodingService`.
- **Persistence:** Eloquent models, migrations and seeders. Mass assignment is restricted: `status`, `role`, `active` and timing fields are never mass-assignable.

## Key flows
1. **Add tracking event:** controller validates input -> `Gate::authorize('update')` -> `TrackingService::add` (checks order/transition, saves event, updates status, refreshes ETA, audit, notify) -> response.
2. **Report exception:** `ExceptionService::create` saves the exception and an exception event, `EtaService::refresh` moves the ETA by `delay_hours`, stakeholders are notified; at or above the alert threshold an extra delay alert is sent.
3. **Live map:** the browser polls `/live/positions?at=...` every 3 s; the server computes positions from schedule, lane and exceptions and returns JSON; markers glide to the new position.

## Security
Password hashing, session auth + CSRF for web, Sanctum tokens for API, server-side policies and role middleware, deactivated accounts blocked, request validation, Blade escaping and escaped popups (XSS), Eloquent/query builder (SQL injection), mass-assignment protection, rate-limited login, `.env` excluded from Git.
