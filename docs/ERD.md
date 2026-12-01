# ERD and data dictionary

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id"
    users |o--o{ shipments : "operator_id (assigned)"
    users |o--o{ shipments : "created_by"
    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin_id"
    locations ||--o{ shipments : "destination_id"
    shipments ||--o{ shipment_items : "has"
    shipments ||--o{ tracking_events : "has (history)"
    shipments ||--o{ shipment_exceptions : "has"
    locations |o--o{ tracking_events : "location_id"
    users |o--o{ tracking_events : "created_by"
    users ||--o{ app_notifications : "receives"
    shipments |o--o{ app_notifications : "about"
    users |o--o{ audit_logs : "actor"
    users { bigint id PK
            string role "admin|operator|customer"
            boolean active }
    carriers { bigint id PK
               string code UK }
    locations { bigint id PK
                string code UK
                decimal latitude
                decimal longitude }
    shipments { bigint id PK
                string shipment_number UK
                string status
                datetime expected_arrival_at
                datetime estimated_arrival_at
                json route_waypoints }
    tracking_events { bigint id PK
                      string event_type
                      datetime occurred_at }
    shipment_exceptions { bigint id PK
                          string type
                          string severity
                          string status
                          int delay_hours }
    settings { string key PK
               string value }
```

## Cardinality and design decisions
| Relation | Cardinality | Reason |
|---|---|---|
| users -> shipments (customer) | 1 : N | A customer owns many shipments; each shipment has exactly one customer. This is the basis of customer data isolation. |
| users -> shipments (operator) | 0..1 : N | Nullable: an unassigned shipment can be handled by any operator; an assigned one only by its operator (and admins). |
| carriers / locations -> shipments | 1 : N | Reference data. Locations are referenced twice (origin and destination). Foreign keys use RESTRICT, so used carriers/locations cannot be deleted. |
| shipments -> tracking_events | 1 : N | Events are an append-only history; the shipment keeps only the current `status`. Index on `(shipment_id, occurred_at)`. |
| shipments -> shipment_exceptions | 1 : N | One shipment can have several incidents, each with its own lifecycle. `delay_hours` is the delay each one adds to the ETA. |
| shipments -> shipment_items | 1 : N | Cargo lines; deleted with the shipment (cascade). |
| shipments soft delete | - | Shipments use soft deletes so audit history and reports stay intact. |
| `settings` | - | Small key/value table for admin-editable delay thresholds (falls back to `.env`). |

`route_waypoints` (JSON) stores the sea-lane intermediate points used by the position simulation.

## Data dictionary (key columns)
| Table | Columns |
|---|---|
| users | id, name, email (unique), password (hashed), role, company, active, timestamps |
| carriers | id, name (unique), code (unique), mode, active |
| locations | id, name, code (unique UN/LOCODE), country, type, latitude, longitude |
| shipments | id, shipment_number (unique), customer_id, carrier_id, origin_id, destination_id, cargo_type, weight_kg, volume_cbm, status (indexed), expected_departure_at, expected_arrival_at (indexed), departed_at, estimated_arrival_at (indexed), delivered_at, route_waypoints, created_by, operator_id, timestamps, deleted_at |
| shipment_items | id, shipment_id, description, quantity, weight_kg |
| tracking_events | id, shipment_id, event_type, occurred_at, location_id, location_name, latitude, longitude, description, is_exception, created_by |
| shipment_exceptions | id, shipment_id, type, severity, status, description, delay_hours, detected_at, resolved_at, created_by |
| app_notifications | id, user_id, shipment_id, message, read_at |
| audit_logs | id, user_id, action, entity_type, entity_id, changes (JSON), created_at |
| settings | key (PK), value |
