---
title: CargoTrace
emoji: 🚢
colorFrom: green
colorTo: blue
sdk: docker
app_port: 7860
pinned: false
---

# CargoTrace - Global Shipment Visibility & Tracking Platform

A Laravel web application and REST API for tracking international cargo shipments: lifecycle and status rules,
tracking timeline, live world map, ETA/delay detection, exception management, dashboards, role-based access, and audit logging.

> Web Programming 2 - UAS final project. Built as a portfolio project, not just CRUD.

## Features

| Area | What it does |
|---|---|
| Roles | **Admin** (users, carriers, locations, settings, audit log, assign operators), **Operator** (create/update shipments, tracking events, exceptions), **Customer** (own shipments, ETA, timeline, map, notifications). Authorization is enforced on the server with policies and role middleware. |
| Shipment lifecycle | `CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED` (+ `CANCELLED`). Transitions are validated in `ShipmentService`; terminal states cannot go back. |
| Tracking | Historical events (never overwritten), chronological validation, normal vs. exception events, current location from the latest event with coordinates. |
| ETA & delay | Deterministic rule: `ETA > expected arrival => delayed`. Severity **LOW** (0-6 h), **MEDIUM** (>6-24 h), **HIGH** (>24 h). Thresholds are configurable (`.env` defaults + Admin > Settings). The UI shows the reason and the values used. |
| Exceptions | `CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE`; severity; `OPEN -> INVESTIGATING -> RESOLVED`; detection and resolution timestamps; each exception extends the ETA. |
| Currency | Every country with a port or airport shows its currency and what 1 unit is worth in **Rupiah**, plus a converter (amount + currency -> Rp) and the destination currency per shipment. Rates come from the free Exchange Rate API open endpoint (no key, updated daily, indicative only, attribution required). A location's currency can be set by the admin; otherwise a country default is used. |
| Theme | Dark theme (deep green and chocolate, soft light text, dimmed map tiles); palette values are at the top of `resources/css/app.css`. |
| Navigation | Left sidebar menu (collapses behind a button on small screens). |
| Sea & air freight | Carriers have a mode. Sea freight follows sea-lane waypoints and is shown with a **ship** icon; air freight follows a great-circle arc and is shown with a rotating **aircraft** icon. The map has a legend and every popup shows origin, destination and country. |
| Weather per port/airport | One Open-Meteo request returns the weather for every port and airport; shown as pins on the map, as cards grouped by country, and next to each shipment's destination. |
| Live map | Leaflet with a layer switcher (street / satellite / satellite + labels; OpenStreetMap and Esri imagery): origin/destination, route line, tracking points, moving vessel markers refreshed every 3 s (Fetch API). A speed selector (x1 - x3600) previews movement faster, display only. |
| External APIs | **Open-Meteo** (weather at the vessel position) and **Nominatim** (geocoding in the location form) through Laravel HTTP Client, with timeout, error and empty-data handling. Weather is informational and is **not** used to predict delays. |
| Dashboard | KPIs and charts from the database: totals, in transit, delivered, delayed, open exceptions, by status/carrier, delay/exception rate, on-time rate. |
| Search & filter | Shipment number/cargo, status, carrier, origin, destination, date range, delayed flag, sorting, server-side pagination. |
| Notifications & audit | In-app notifications (optional e-mail copy) and an audit log of important changes (actor, action, time, entity). |
| Languages | English and Indonesian UI with an **EN / ID** switch in the header (session-based, `lang/id.json`, localized validation messages and dates). Technical codes such as `IN_TRANSIT` or `HIGH` stay in English on purpose; the REST API always responds in English. Set the default with `APP_LOCALE=id` in `.env`. |
| REST API | Sanctum token auth, JSON, validation, consistent errors (no stack traces), pagination. See `docs/API.md` and the Postman collection. |

## Tech stack
PHP 8.3, Laravel, MySQL 8, Eloquent (migrations/seeders), Blade, Tailwind CSS (Vite), vanilla JavaScript + Fetch API, Leaflet.js, Chart.js, Laravel Sanctum, Laravel HTTP Client, PHPUnit.

## Quick start (Windows: Laragon or XAMPP; also works on Linux/macOS)
```bash
composer install
cp .env.example .env
php artisan key:generate
# create an empty MySQL database named "cargotrace", then set DB_* in .env
php artisan migrate:fresh --seed
npm install
npm run dev            # terminal 1 (Tailwind/Vite)
php artisan serve      # terminal 2 -> http://127.0.0.1:8000
```

### Configuration (`.env`)
```ini
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=

# CargoTrace
DELAY_LOW_MAX=6          # hours: 0 < delay <= 6  => LOW
DELAY_MEDIUM_MAX=24      # hours: 6 < delay <= 24 => MEDIUM, above => HIGH
DELAY_ALERT_HOURS=12     # notify stakeholders when delay >= 12 h
VESSEL_SPEED_KMH=32      # sea freight speed used by the position simulation
AIR_SPEED_KMH=800        # air freight speed
TOMTOM_API_KEY=          # optional: adds a street layer whose labels follow the UI language (id-ID / en-GB)
EXCHANGE_URL=https://open.er-api.com/v6/latest/USD
CARGOTRACE_CA_BUNDLE=         # optional: full path of cacert.pem (e.g. D:/laragon/etc/ssl/cacert.pem) when PHP has no CA bundle
CARGOTRACE_HTTP_VERIFY=true   # false = local dev only, when PHP has no CA bundle (cURL error 60)
CARGOTRACE_EMAIL=false   # true = also send e-mail (MAIL_MAILER=log writes to storage/logs)
```
No API key is needed (Open-Meteo and Nominatim are keyless). Never commit `.env`.

### Demo accounts (password: `password`)
| Role | Email |
|---|---|
| Admin | admin@cargotrace.test |
| Operator | operator@cargotrace.test, operator2@cargotrace.test |
| Customer | customer1@cargotrace.test, customer2@cargotrace.test |

Run `php artisan migrate:fresh --seed` before a demo: all dates are generated relative to "now", so ships are always mid-voyage.

## Troubleshooting external APIs
If weather, exchange rates or geocoding show "unavailable", run:
```bash
php artisan cargotrace:check-network
```
It calls each API and prints the HTTP status or the exact error. The most common cause on Windows (Laragon/XAMPP) is `cURL error 60: SSL certificate problem`: download `https://curl.se/ca/cacert.pem` and either set `curl.cainfo` / `openssl.cafile` in `php.ini` to its path, or simply put `CARGOTRACE_CA_BUNDLE=<full path>` in `.env`, then run `php artisan config:clear`. With `APP_DEBUG=true` the dashboard also shows the reason next to the message.

## Tests
```bash
php artisan test
```
Covers authentication, authorization (401/403), shipment CRUD and validation, tracking and invalid status transitions, ETA/delay rules, operator assignment, admin-only pages, deactivated accounts, and settings. Tests use in-memory SQLite (enable `pdo_sqlite`).

## Documentation
- `docs/ERD.md` - ERD, cardinality, data dictionary and design decisions
- `docs/ARCHITECTURE.md` - layers and request flow
- `docs/API.md` and `CargoTrace.postman_collection.json` - REST API
- `docs/DEPLOYMENT.md` - deployment notes

## About the data (important)
- **Real:** port names and coordinates (UN/LOCODE), weather (Open-Meteo), map tiles (OpenStreetMap), geocoding (Nominatim).
- **Synthetic but consistent:** carriers (fictional), shipments, tracking events, exceptions, and vessel positions. Positions are a deterministic simulation: progress along a sea-lane polyline computed from departure time, planned transit time and exception stalls. There is no physical GPS or live carrier/AIS integration (out of scope per the brief).

## Known limitations & future work
- Positions are simulated; a real AIS/telemetry feed could replace `PositionService`.
- Sea lanes are hand-defined waypoints for the demo routes; unknown routes fall back to a straight line.
- E-mail is optional and synchronous (queue it for production). No CI/CD or Docker setup yet.
- Operator permission model is assignment-based (assigned or unassigned shipments only).
- Notification and audit texts are stored in English at creation time (they are not re-translated when the language is switched). Map labels come from OpenStreetMap tiles in local languages.

## External sources and AI assistance
- Third-party libraries and services are listed under *Attribution*. No other repository or template was copied.
- Parts of this project (code, tests and documentation) were developed with the help of an AI assistant (Claude, by Anthropic). All code was run, tested and reviewed by the team, and every member can explain the modules assigned to them. _Adjust this paragraph to your lecturer's AI policy and your actual workflow._

## Attribution
Exchange Rate API (exchangerate-api.com, open endpoint; attribution required), Leaflet (BSD-2-Clause), OpenStreetMap contributors (ODbL; tile usage policy applies), Esri World Imagery (satellite tiles, attribution required), TomTom (optional street layer, API key required), Open-Meteo (CC BY 4.0), Nominatim/OpenStreetMap, Chart.js (MIT), IBM Plex Sans (OFL), Laravel (MIT), Tailwind CSS (MIT).
