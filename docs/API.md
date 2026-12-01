# REST API

Base URL: `http://127.0.0.1:8000/api`. All requests/responses are JSON. Authenticated endpoints need `Authorization: Bearer <token>`.
Status codes: 200/201 success, 204 deleted, 401 unauthenticated, 403 forbidden, 404 not found, 422 validation error. Errors never include stack traces.
Import `CargoTrace.postman_collection.json` for ready-made requests.

| Method | Path | Who | Notes |
|---|---|---|---|
| POST | /register | public | creates a **customer** only |
| POST | /login | public | returns token; deactivated users get 401 |
| POST | /logout, GET /user | auth | |
| GET | /shipments | auth | filters: `q,status,carrier_id,origin_id,destination_id,from,to,delayed(0/1),sort,dir,per_page`; customers only see their own |
| POST | /shipments | admin, operator | validated; route sea-lane resolved automatically |
| GET | /shipments/{id} | owner customer, staff | includes ETA/delay assessment with reason |
| PUT/PATCH | /shipments/{id} | admin; operator if assigned/unassigned | route/carrier locked after pick-up |
| DELETE | /shipments/{id} | admin | soft delete |
| POST | /shipments/{id}/assign | admin | `operator_id` (nullable) |
| GET/POST | /shipments/{id}/tracking | view: owner/staff; add: staff | invalid transitions and out-of-order times return 422 |
| GET/POST | /shipments/{id}/exceptions | view: owner/staff; add: staff | |
| PATCH | /exceptions/{id} | staff | `status`: OPEN -> INVESTIGATING -> RESOLVED |
| GET | /carriers, /locations | auth | |
| POST | /carriers, /locations | admin | |
| GET | /shipments/{id}/weather | owner/staff | Open-Meteo at current position; informational only |
| GET | /live/positions, /live/stats | auth | map and dashboard data (positions include mode sea/air, heading, destination) |
| GET | /live/weather | auth | weather at every port/airport (Open-Meteo, one request, cached 10 min) |
| GET | /live/currency | auth | currency per country and its value in Rupiah (Exchange Rate API, cached 6 h) |
