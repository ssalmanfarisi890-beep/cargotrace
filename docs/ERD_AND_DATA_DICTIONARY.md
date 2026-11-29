# CargoTrace: Entity-Relationship Diagram & Data Dictionary

This document details the database schema, relational structure, indexes, and comprehensive data dictionary for all 10 database tables in **CargoTrace: Global Shipment Visibility & Tracking Platform**.

---

## 1. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ shipments : "owns as customer"
    users ||--o{ tracking_events : "logged by"
    users ||--o{ shipment_exceptions : "reported/resolved by"
    users ||--o{ notifications : "receives"
    users ||--o{ audit_logs : "triggered by"
    users ||--o{ personal_access_tokens : "owns tokenable"

    carriers ||--o{ shipments : "carries"

    locations ||--o{ shipments : "origin hub"
    locations ||--o{ shipments : "destination hub"
    locations ||--o{ tracking_events : "checkpoint location"

    shipments ||--|{ shipment_items : "contains"
    shipments ||--o{ tracking_events : "lifecycle milestones"
    shipments ||--o{ shipment_exceptions : "flags incidents"
    shipments ||--o{ notifications : "references"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "ADMIN, OPERATOR, CUSTOMER"
        timestamp email_verified_at
        timestamps created_at_updated_at
    }

    carriers {
        bigint id PK
        string name
        string code UK
        string type "Air, Ocean, Rail, Road"
        text description
        boolean is_active
        timestamps created_at_updated_at
    }

    locations {
        bigint id PK
        string name
        string city
        string country
        decimal latitude
        decimal longitude
        timestamps created_at_updated_at
    }

    shipments {
        bigint id PK
        string tracking_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string cargo_category
        decimal total_weight
        timestamp expected_departure
        timestamp expected_arrival
        timestamp current_eta
        enum current_status
        boolean is_delayed
        integer delay_hours
        enum delay_severity
        timestamps created_at_updated_at
    }

    shipment_items {
        bigint id PK
        bigint shipment_id FK
        string item_name
        string cargo_category
        integer quantity
        decimal weight
        timestamps created_at_updated_at
    }

    tracking_events {
        bigint id PK
        bigint shipment_id FK
        bigint location_id FK
        enum status
        string location_name
        decimal latitude
        decimal longitude
        text description
        timestamp event_timestamp
        bigint created_by FK
        timestamps created_at_updated_at
    }

    shipment_exceptions {
        bigint id PK
        bigint shipment_id FK
        enum exception_type
        text description
        enum status
        text resolution_notes
        bigint reported_by FK
        bigint resolved_by FK
        timestamp resolved_at
        timestamps created_at_updated_at
    }

    notifications {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string title
        text message
        boolean is_read
        timestamps created_at_updated_at
    }

    audit_logs {
        bigint id PK
        bigint user_id FK
        string action
        string auditable_type
        bigint auditable_id
        json old_values
        json new_values
        string ip_address
        text user_agent
        timestamps created_at_updated_at
    }

    personal_access_tokens {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        string name
        string token UK
        text abilities
        timestamp last_used_at
        timestamp expires_at
        timestamps created_at_updated_at
    }
```

---

## 2. PHP Backed Enums Specification

### `UserRole` (`app/Enums/UserRole.php`)
- `ADMIN = 'ADMIN'`: Full system administrator with master data management, global visibility, and audit access.
- `OPERATOR = 'OPERATOR'`: Logistics coordinator; manages shipments, logs tracking milestones, adjusts ETAs, and processes exceptions.
- `CUSTOMER = 'CUSTOMER'`: Cargo consignee/shipper; isolated read access to own shipments, tracking, notifications, and exception statuses.

### `ShipmentStatus` (`app/Enums/ShipmentStatus.php`)
- `CREATED = 'CREATED'`: Shipment registered in system; manifest items being added.
- `BOOKED = 'BOOKED'`: Space confirmed with carrier; awaiting cargo pickup.
- `PICKED_UP = 'PICKED_UP'`: Consignment loaded at origin facility.
- `IN_TRANSIT = 'IN_TRANSIT'`: Traveling through logistics network and intermediate waypoints.
- `DELIVERED = 'DELIVERED'`: Cargo safely handed over at destination hub. Sealed state.

### `ExceptionType` (`app/Enums/ExceptionType.php`)
- `WEATHER_DELAY = 'WEATHER_DELAY'`: Adverse meteorological conditions (typhoons, heavy storms, marine fog).
- `CUSTOMS_HOLD = 'CUSTOMS_HOLD'`: Regulatory compliance inspection, tariff review, or import documentation hold.
- `DAMAGED = 'DAMAGED'`: Physical damage detected during transit inspection or transshipment.
- `DOCUMENTATION_ISSUE = 'DOCUMENTATION_ISSUE'`: Mismatched manifests, bill of lading errors, or missing transit permits.

### `ExceptionStatus` (`app/Enums/ExceptionStatus.php`)
- `OPEN = 'OPEN'`: Incident reported, waiting for carrier/operator triage.
- `INVESTIGATING = 'INVESTIGATING'`: Operator actively resolving with field dispatch or customs officials.
- `RESOLVED = 'RESOLVED'`: Problem cleared, transit resumed or insurance logged. Terminal state.

### `DelaySeverity` (`app/Enums/DelaySeverity.php`)
- `NONE = 'NONE'`: $\text{delay\_hours} \le 0$
- `LOW = 'LOW'`: $0 < \text{delay\_hours} \le 6$ hours
- `MEDIUM = 'MEDIUM'`: $6 < \text{delay\_hours} \le 24$ hours
- `HIGH = 'HIGH'`: $\text{delay\_hours} > 24$ hours

---

## 3. Data Dictionary

### Table 1: `users`
Stores user identities, credentials, and access roles.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Unique user identifier |
| `name` | VARCHAR(255) | No | None | None | User's full name or company name |
| `email` | VARCHAR(255) | No | None | UNIQUE INDEX | User email address for authentication |
| `email_verified_at`| TIMESTAMP | Yes | NULL | None | Email verification timestamp |
| `password` | VARCHAR(255) | No | None | None | Bcrypt-hashed password |
| `role` | VARCHAR(50) | No | `'CUSTOMER'` | UserRole Enum | RBAC Role (`ADMIN`, `OPERATOR`, `CUSTOMER`) |
| `remember_token` | VARCHAR(100) | Yes | NULL | None | Session persistence token |
| `created_at` | TIMESTAMP | Yes | NULL | None | Record creation timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Last update timestamp |

---

### Table 2: `carriers`
Stores logistics carriers and transportation partners.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Carrier identifier |
| `name` | VARCHAR(255) | No | None | None | Carrier legal name |
| `code` | VARCHAR(50) | No | None | UNIQUE INDEX | Unique standard carrier code (e.g. `CTE`, `NGL`) |
| `type` | VARCHAR(50) | No | None | None | Transport mode (e.g., `Air`, `Ocean`, `Road`, `Rail`) |
| `description` | TEXT | Yes | NULL | None | Additional carrier notes or contact info |
| `is_active` | BOOLEAN | No | `TRUE` | INDEX | Whether carrier is eligible for new shipments |
| `created_at` | TIMESTAMP | Yes | NULL | None | Record creation timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Last update timestamp |

---

### Table 3: `locations`
Geographic logistics hubs, ports, and transit checkpoints.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Location hub identifier |
| `name` | VARCHAR(255) | No | None | None | Hub name (e.g., Port of Tanjung Priok) |
| `city` | VARCHAR(255) | No | None | INDEX | City name |
| `country` | VARCHAR(255) | No | None | INDEX | ISO Country or display country |
| `latitude` | DECIMAL(10, 7) | No | None | None | Latitude coordinate (-90.0 to 90.0) |
| `longitude` | DECIMAL(10, 7) | No | None | None | Longitude coordinate (-180.0 to 180.0) |
| `created_at` | TIMESTAMP | Yes | NULL | None | Record creation timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Last update timestamp |

---

### Table 4: `shipments`
Core consignment records capturing transit lanes, scheduling, ETA recalculations, and status.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Shipment record ID |
| `tracking_number` | VARCHAR(255) | No | None | UNIQUE INDEX | Unique tracking code (e.g., `CT-2026-001`) |
| `customer_id` | BIGINT UNSIGNED | No | None | FK &rarr; `users.id` (RESTRICT) | Consignee / customer user |
| `carrier_id` | BIGINT UNSIGNED | No | None | FK &rarr; `carriers.id` (RESTRICT) | Assigned logistics partner |
| `origin_location_id` | BIGINT UNSIGNED | No | None | FK &rarr; `locations.id` (RESTRICT) | Origin transit hub |
| `destination_location_id`| BIGINT UNSIGNED | No | None | FK &rarr; `locations.id` (RESTRICT) | Destination transit hub |
| `cargo_category` | VARCHAR(255) | No | None | INDEX | Category (e.g., Electronics, Perishables) |
| `total_weight` | DECIMAL(10, 2) | No | `0.00` | None | Aggregated gross weight (kg) |
| `expected_departure` | TIMESTAMP | No | None | None | Scheduled departure datetime |
| `expected_arrival` | TIMESTAMP | No | None | None | Baseline scheduled arrival datetime |
| `current_eta` | TIMESTAMP | No | None | None | Current estimated arrival datetime |
| `current_status` | VARCHAR(50) | No | `'CREATED'` | ShipmentStatus Enum | Current operational status |
| `is_delayed` | BOOLEAN | No | `FALSE` | INDEX | Flag indicating whether current_eta > expected_arrival |
| `delay_hours` | INT | No | `0` | None | Calculated delay magnitude in hours |
| `delay_severity` | VARCHAR(50) | No | `'NONE'` | DelaySeverity Enum | Severity level (`NONE`, `LOW`, `MEDIUM`, `HIGH`) |
| `created_at` | TIMESTAMP | Yes | NULL | None | Record creation timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Last update timestamp |

---

### Table 5: `shipment_items`
Itemized manifest contents for each shipment.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Line item identifier |
| `shipment_id` | BIGINT UNSIGNED | No | None | FK &rarr; `shipments.id` (CASCADE) | Parent shipment reference |
| `item_name` | VARCHAR(255) | No | None | None | Item description / product name |
| `cargo_category` | VARCHAR(255) | No | None | None | Item cargo classification |
| `quantity` | INT | No | None | None | Package count or unit pieces |
| `weight` | DECIMAL(10, 2) | No | None | None | Weight per unit in kilograms |
| `created_at` | TIMESTAMP | Yes | NULL | None | Record creation timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Last update timestamp |

---

### Table 6: `tracking_events`
Chronological milestone events and physical checkpoints along the shipment route.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Tracking checkpoint identifier |
| `shipment_id` | BIGINT UNSIGNED | No | None | FK &rarr; `shipments.id` (CASCADE) | Parent shipment reference |
| `location_id` | BIGINT UNSIGNED | Yes | NULL | FK &rarr; `locations.id` (SET NULL) | Associated hub location |
| `status` | VARCHAR(50) | No | None | ShipmentStatus Enum | Shipment status attained at this event |
| `location_name` | VARCHAR(255) | No | None | None | Hub name or physical location snapshot |
| `latitude` | DECIMAL(10, 7) | Yes | NULL | None | Checkpoint latitude coordinate |
| `longitude` | DECIMAL(10, 7) | Yes | NULL | None | Checkpoint longitude coordinate |
| `description` | TEXT | Yes | NULL | None | Operational remarks / milestone details |
| `event_timestamp` | TIMESTAMP | No | None | INDEX | Date and time when checkpoint occurred |
| `created_by` | BIGINT UNSIGNED | No | None | FK &rarr; `users.id` (RESTRICT) | Dispatcher / operator who entered event |
| `created_at` | TIMESTAMP | Yes | NULL | None | Record creation timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Last update timestamp |

---

### Table 7: `shipment_exceptions`
Disruptions, damaged cargo, regulatory holds, and resolution lifecycle.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Exception incident identifier |
| `shipment_id` | BIGINT UNSIGNED | No | None | FK &rarr; `shipments.id` (CASCADE) | Parent shipment reference |
| `exception_type` | VARCHAR(50) | No | None | ExceptionType Enum | Incident type (`WEATHER_DELAY`, etc.) |
| `description` | TEXT | No | None | None | Full details of the disruption |
| `status` | VARCHAR(50) | No | `'OPEN'` | ExceptionStatus Enum | Workflow state (`OPEN`, `INVESTIGATING`, `RESOLVED`) |
| `resolution_notes`| TEXT | Yes | NULL | None | Notes detailing how incident was resolved |
| `reported_by` | BIGINT UNSIGNED | No | None | FK &rarr; `users.id` (RESTRICT) | User who flagged the incident |
| `resolved_by` | BIGINT UNSIGNED | Yes | NULL | FK &rarr; `users.id` (SET NULL) | User who closed and resolved incident |
| `resolved_at` | TIMESTAMP | Yes | NULL | None | Timestamp of resolution |
| `created_at` | TIMESTAMP | Yes | NULL | None | Record creation timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Last update timestamp |

---

### Table 8: `notifications`
In-app notification messages delivered to stakeholders.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Notification ID |
| `user_id` | BIGINT UNSIGNED | No | None | FK &rarr; `users.id` (CASCADE) | Recipient user |
| `shipment_id` | BIGINT UNSIGNED | Yes | NULL | FK &rarr; `shipments.id` (CASCADE) | Associated shipment |
| `title` | VARCHAR(255) | No | None | None | Notification title |
| `message` | TEXT | No | None | None | Detailed message body |
| `is_read` | BOOLEAN | No | `FALSE` | INDEX | Unread flag |
| `created_at` | TIMESTAMP | Yes | NULL | None | Delivery timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Read update timestamp |

---

### Table 9: `audit_logs`
Immutable audit trail capturing write/delete events across all entities.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Audit log record ID |
| `user_id` | BIGINT UNSIGNED | Yes | NULL | FK &rarr; `users.id` (SET NULL) | Actor who triggered the action |
| `action` | VARCHAR(255) | No | None | INDEX | Action tag (e.g. `carrier.created`, `shipment.updated`) |
| `auditable_type`| VARCHAR(255) | No | None | INDEX | Target Eloquent model class |
| `auditable_id` | BIGINT UNSIGNED | No | None | INDEX | Target model primary key |
| `old_values` | JSON | Yes | NULL | None | Previous state snapshot |
| `new_values` | JSON | Yes | NULL | None | Mutated state snapshot |
| `ip_address` | VARCHAR(45) | Yes | NULL | None | Client IP address |
| `user_agent` | TEXT | Yes | NULL | None | Client browser/HTTP user agent |
| `created_at` | TIMESTAMP | Yes | NULL | None | Action timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Record update timestamp |

---

### Table 10: `personal_access_tokens`
Sanctum tokens enabling stateless REST API authentication.

| Column | Type | Nullable | Default | Constraints & Relationships | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT | PRIMARY KEY | Token identifier |
| `tokenable_type`| VARCHAR(255) | No | None | INDEX | Polymorphic owner type (`App\Models\User`) |
| `tokenable_id` | BIGINT UNSIGNED | No | None | INDEX | Polymorphic owner ID |
| `name` | VARCHAR(255) | No | None | None | Token label (e.g., `api-token`) |
| `token` | VARCHAR(64) | No | None | UNIQUE INDEX | SHA-256 hashed token string |
| `abilities` | TEXT | Yes | NULL | None | Granted token abilities / scopes |
| `last_used_at` | TIMESTAMP | Yes | NULL | None | Last API request timestamp |
| `expires_at` | TIMESTAMP | Yes | NULL | None | Token expiration date |
| `created_at` | TIMESTAMP | Yes | NULL | None | Creation timestamp |
| `updated_at` | TIMESTAMP | Yes | NULL | None | Update timestamp |
