# CargoTrace: System Architecture & Design Documentation

This document describes the architectural design, layer responsibilities, data flow, security model, and integration patterns for **CargoTrace: Global Shipment Visibility & Tracking Platform**.

---

## 1. High-Level Architecture Overview

CargoTrace follows a modern, service-oriented monolithic architecture built on **Laravel 12**, employing a layered pattern to decouple presentation, business logic, authorization, and data persistence.

```mermaid
flowchart TD
    subgraph Clients["Presentation & Client Layer"]
        Browser["Desktop & Mobile Web Browser\n(Blade + Tailwind CSS + Leaflet.js)"]
        ExternalClient["Third-Party Logistics / ERP / Mobile API\n(Postman, curl, Mobile Apps)"]
    end

    subgraph Entrypoint["Routing & Middleware Layer"]
        WebRoutes["Web Routes (/routes/web.php)\n• Session State\n• CSRF Protection\n• Authenticate (Web)"]
        ApiRoutes["API Routes (/routes/api.php)\n• Stateless JSON\n• auth:sanctum\n• RoleMiddleware"]
    end

    subgraph Controllers["Controller & Resource Layer"]
        WebControllers["Web Controllers\n(CarrierController, ShipmentController,\nTrackingEventController, ExceptionController)"]
        ApiControllers["API Controllers\n(Api\\AuthController, Api\\ShipmentController,\nApi\\TrackingController, Api\\ExceptionController)"]
        ApiResources["API Resources\n(ShipmentResource, TrackingEventResource,\nLocationResource, CarrierResource)"]
    end

    subgraph PoliciesLayer["Security & Authorization Layer"]
        ShipmentPolicy["ShipmentPolicy\n(Customer Data Isolation)"]
        ExceptionPolicy["ShipmentExceptionPolicy"]
        NotificationPolicy["NotificationPolicy"]
    end

    subgraph ServiceLayer["Business Logic & Service Layer"]
        ShipmentService["ShipmentService\n• Manifest Creation\n• Weight Aggregation"]
        TrackingService["TrackingService\n• Checkpoint Progression\n• Transit Buffer Logic"]
        EtaService["EtaService\n• ETA Delta Evaluation\n• Delay Severity Categorization"]
        ExceptionService["ExceptionService\n• Incident Lifecycle\n• Resolution Stamping"]
        MapService["ShipmentMapService\n• Coordinate Geo-Sequencing\n• Polyline GeoJSON Builder"]
        WeatherService["WeatherService\n• Open-Meteo API Client\n• 30-min Cache Store"]
        NotificationService["NotificationService\n• In-App Alerts\n• Deduplication"]
        AuditService["AuditLogService\n• Immutable Activity Logs"]
    end

    subgraph StorageLayer["Data & Persistence Layer"]
        Database[("MariaDB 10.4+ / MySQL Database\nInnoDB Engine, Foreign Keys & Indexes")]
        CacheStore[("Application Cache\n(File / Redis Store)")]
    end

    subgraph ExternalServices["External Providers"]
        OpenMeteo["Open-Meteo Weather API\n(api.open-meteo.com)"]
    end

    Browser --> WebRoutes
    ExternalClient --> ApiRoutes

    WebRoutes --> WebControllers
    ApiRoutes --> ApiControllers

    WebControllers -.->|Gate / Authorize| PoliciesLayer
    ApiControllers -.->|Gate / Authorize| PoliciesLayer

    WebControllers --> ServiceLayer
    ApiControllers --> ServiceLayer
    ApiControllers --> ApiResources

    ServiceLayer --> Database
    ServiceLayer --> CacheStore
    WeatherService --> OpenMeteo
```

---

## 2. Layer Responsibilities

### 2.1 Routing & Middleware Layer
- **`RoleMiddleware` (`app/Http/Middleware/RoleMiddleware.php`)**:
  - Validates user role against defined PHP Backed Enums (`UserRole::ADMIN`, `UserRole::OPERATOR`, `UserRole::CUSTOMER`).
  - Supports multiple roles per route using comma separation (e.g. `role:ADMIN,OPERATOR`).
  - Gracefully redirects unauthenticated guests to `/login`, while returning HTTP `403 Forbidden` (in Blade or JSON depending on request type) when authorization fails.
- **`auth:sanctum` Guard**:
  - Validates personal access tokens issued to mobile devices and external services.

### 2.2 Form Request & Validation Layer
All incoming mutation payloads are filtered through specialized `FormRequest` classes before reaching controllers:
- `StoreShipmentRequest` & `UpdateShipmentRequest`: Validate unique tracking numbers, foreign keys, timestamps, and item array structures.
- `StoreTrackingEventRequest`: Ensures events adhere to forward status progression and valid decimal geographic coordinates.
- `StoreShipmentExceptionRequest` & `UpdateShipmentExceptionRequest`: Guarantees valid incident enum types and prevents mutations on resolved incidents.
- `StoreCarrierRequest` & `StoreLocationRequest`: Validates uniqueness of carrier codes and coordinate bounds (-90 to +90 lat, -180 to +180 lng).

### 2.3 Service Layer (Domain Logic)
By encapsulating business logic inside dedicated services, both Web Controllers and API Controllers share identical logic without code duplication:

| Service | Primary Responsibility |
| :--- | :--- |
| **`ShipmentService`** | Handles shipment manifest creation, safe updates, safe deletions (blocking deletion if already dispatched), and synchronizes total consignment weights. |
| **`TrackingService`** | Records chronological tracking events, updates current shipment status, applies automated transit buffers if checkpoints occur after current ETA, and triggers notifications. |
| **`EtaService`** | Calculates duration differences between `expected_arrival` and `current_eta`, determines boolean `is_delayed`, categorizes delay into severity levels (`NONE`, `LOW`, `MEDIUM`, `HIGH`), and dispatches delay alerts. |
| **`ExceptionService`** | Enforces incident state transitions (`OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED`), assigns resolver timestamps, and registers notifications. |
| **`ShipmentMapService`** | Extracts and formats latitude/longitude coordinates for origin, destination, and intermediate checkpoints into a chronological map payload with marker icons and XSS-safe popup HTML. |
| **`WeatherService`** | Calls Open-Meteo Forecast API with a configurable 5-second timeout, caches weather data for 30 minutes, translates WMO meteorological weather codes into human-readable text, and provides non-breaking fallback cards when the network is unreachable. |
| **`NotificationService`**| Centralizes in-app notification creation with automatic deduplication preventing redundant alert spam. |
| **`AuditLogService`** | Creates immutable historical records capturing action name, auditable model, old/new attributes (JSON), actor ID, IP address, and User-Agent. |

### 2.4 Authorization & Policy Layer
- **`ShipmentPolicy` (`app/Policies/ShipmentPolicy.php`)**:
  - `view`: Administrators and Operators have global visibility. Customers can **only** view shipments where `$shipment->customer_id === $user->id`.
  - `create`, `update`, `delete`: Restricted to `ADMIN` and `OPERATOR`.
- **`ShipmentExceptionPolicy`**:
  - Customers can view exceptions linked only to their own shipments.
  - Updating or resolving exceptions is restricted to `ADMIN` and `OPERATOR`.
- **`NotificationPolicy`**:
  - Users can only read and mark their own notifications as read.

---

## 3. Data Flow Diagrams

### 3.1 Tracking Event & ETA Recalculation Flow

```mermaid
sequenceDiagram
    autonumber
    actor Operator as Logistics Operator
    participant API as TrackingController
    participant Service as TrackingService
    participant Eta as EtaService
    participant DB as MariaDB / MySQL Database
    participant Notif as NotificationService
    actor Customer as Consignee Customer

    Operator->>API: POST /api/shipments/{id}/tracking (Status, Location, Timestamp)
    API->>Service: recordEvent(shipment, payload, user)
    Service->>DB: INSERT INTO tracking_events
    Service->>DB: UPDATE shipments (current_status)
    Service->>Eta: evaluateAndAdjustEta(shipment, eventTimestamp)

    alt Event Timestamp > Current ETA
        Eta->>DB: UPDATE shipments (current_eta += 12h buffer)
    end

    Eta->>Eta: calculateDelay(shipment)
    Eta->>DB: UPDATE shipments (is_delayed, delay_hours, delay_severity)

    alt Delay Detected or Severity Changed
        Eta->>Notif: notifyCustomerDelay(shipment)
        Notif->>DB: INSERT INTO notifications
        Notif-->>Customer: In-App Alert Displayed
    end

    Service->>DB: Log Audit Trail (AuditLogService)
    Service-->>API: Return Updated Shipment & Event
    API-->>Operator: 201 Created (TrackingEventResource)
```

---

## 4. Security & Hardening Architecture

1. **Customer Data Isolation**:
   - Implemented at both database query scope and policy gate level.
   - Prevents Horizontal Privilege Escalation (IDOR). Even if a malicious customer submits `/shipments/1` or `/api/shipments/1`, the system rejects the request with HTTP `403 Forbidden`.
2. **Cross-Site Scripting (XSS) Prevention**:
   - Blade templates strictly use `{{ ... }}` for HTML escaping.
   - Dynamic JavaScript rendering in Leaflet.js popups uses strict `e()` or `json_encode` escaping to prevent injection of malicious script tags from location names or descriptions.
3. **Cross-Site Request Forgery (CSRF)**:
   - All state-altering Web routes (`POST`, `PUT`, `PATCH`, `DELETE`) require `@csrf` verification tokens.
4. **Mass Assignment Protection**:
   - All Eloquent models strictly declare `$fillable` arrays. Sensitive fields like `role`, `is_delayed`, `delay_severity` are never exposed to uncontrolled mass-assignment.
5. **SQL Injection Defense**:
   - All queries use Laravel Eloquent ORM and PDO prepared statements with parameter binding.
6. **Network & External API Fault Tolerance**:
   - The Open-Meteo Weather integration features an explicit 5-second HTTP timeout and comprehensive `try/catch` wrappers. If the weather service is unreachable or rate-limited, the application degrades gracefully without interrupting shipment tracking workflows.

---

## 5. Caching Strategy

```mermaid
flowchart LR
    Request["Weather Request (Lat, Lng)"] --> CacheCheck{"Cache Key Exists?\n'weather_{lat}_{lng}'"}
    CacheCheck -- Yes --> ReturnCache["Return Cached Telemetry\n(Instant Response)"]
    CacheCheck -- No --> CallAPI["Call Open-Meteo API\n(5s Timeout)"]
    CallAPI -- Success --> StoreCache["Store in Cache (30 min)\n& Return Data"]
    CallAPI -- Failure / Timeout --> ReturnFallback["Return Safe Fallback\n('Unavailable' Badge)"]
```
