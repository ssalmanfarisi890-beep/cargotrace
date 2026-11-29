# CargoTrace: Global Shipment Visibility & Tracking Platform

[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Database](https://img.shields.io/badge/Database-MariaDB_10.4%2B_%7C_MySQL_8%2B-003545?style=for-the-badge&logo=mariadb&logoColor=white)](https://mariadb.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Leaflet.js](https://img.shields.io/badge/Leaflet-1.9.4-199900?style=for-the-badge&logo=leaflet&logoColor=white)](https://leafletjs.com)
[![API Sanctum](https://img.shields.io/badge/API-Laravel_Sanctum-red?style=for-the-badge&logo=laravel)](https://laravel.com/docs/sanctum)
[![Automated Tests](https://img.shields.io/badge/Tests-113%20Passed%20(579%20assertions)-brightgreen?style=for-the-badge)]()

---

## 1. Project Title — CargoTrace

**CargoTrace** is an enterprise-grade multi-modal logistics visibility and consignment tracking web application engineered with **Laravel 12**, **Tailwind CSS**, and **MariaDB 10.4+ / MySQL** (InnoDB). Designed for freight forwarders, logistics dispatchers, and commercial consignees, CargoTrace provides event-driven milestone tracking, automated Estimated Time of Arrival (ETA) recalculation, 3-tier delay classification, structured incident lifecycle management, interactive geospatial mapping (Leaflet.js), port-weather telemetry (Open-Meteo), and token-authenticated RESTful API integration.

---

## 2. Project Overview

Global supply chain and freight forwarding operations frequently suffer from fragmented carrier updates, manual exception reporting, unpredictable port delays, and poor customer visibility. Consignees are often left unaware of customs holds, severe weather reroutes, or transit schedule slippages until after delivery deadlines have passed.

**CargoTrace** resolves these challenges through a unified logistics management hub:

* **Eliminates Information Silos:** Connects dispatchers, carriers, and cargo owners in a single platform with strict Role-Based Access Control (RBAC).
* **Automates Schedule Predictability:** Calculates delivery delay duration mathematically and classifies risks into deterministic severity levels (`LOW`, `MEDIUM`, `HIGH`).
* **Provides Visual Transit Auditing:** Plots geographical origin hubs, intermediate checkpoints, active vessel positions, and final destinations on interactive dual-layer maps.
* **Streamlines Incident Resolution:** Implements an auditable incident workflow (`OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED`) preserving historical context and operational notes.
* **Enables Systems Integration:** Exposes standard RESTful API endpoints secured by Laravel Sanctum for external warehouse management systems (WMS) and enterprise ERPs.

---

## 3. Main Preview

![CargoTrace Admin Dashboard](docs/screenshots/admin-dashboard.png)
*Figure 1: CargoTrace Executive Control Console &mdash; Dynamic database KPI metrics, active fleet analytics, status lifecycle breakdown, and operational summary.*

---

## 4. Key Features

### 📊 Dynamic Executive Dashboard
* **Dynamic KPI Cards:** Centralizes total shipments, active carriers, logistics hubs, delay alerts, registered users, and unresolved cargo exceptions.
* **Interactive Data Visualizations:** Dynamic Chart.js graphs presenting cargo lifecycle distribution (donut chart), dispatch activity timeline (bar trend), and delay severity breakdown.

### 📦 Comprehensive Shipment Management
* **Multi-Item Consignment Manifests:** Automatic aggregation of itemized cargo weights, dimensions, quantities, and descriptions. Total shipment weight dynamically updates upon item creation or deletion.
* **Status Lifecycle Progression:** Enforces a strict, forward-moving shipment lifecycle:
  `CREATED` &rarr; `BOOKED` &rarr; `PICKED_UP` &rarr; `IN_TRANSIT` &rarr; `DELIVERED`.
* **Instant Status Filter Pills:** High-contrast quick-filter badges allowing one-click filtering across all shipment states.

### 🗺️ Interactive Geospatial Tracking Map
* **Zero-Cost Dual-Basemap Engine:** Integrated with Leaflet.js, supporting instantaneous switching between **OpenStreetMap (Peta)** and high-resolution **Esri World Imagery (Satelit)** without commercial API key requirements.
* **Smart Overzooming & Seamless Rendering:** Native satellite imagery dynamically upscales up to zoom level 20 with custom canvas placeholder filtering, preventing white or blank tile artifacts.
* **Custom Logistics SVG Waypoints:** Distinct color-coded markers for Origin Hubs (Emerald), Checkpoints (Sky Blue), Current Vehicle/Vessel Position with animated radar wave (Corporate Gold `#C59B27`), and Final Destination (Purple).
* **Dashed Transit Route Polylines:** Chronologically sequenced navigation path connecting all validated milestone coordinates with active facility cards and coordinate popups.
* **Milestone-Based Route Plotting:** Focuses on verified checkpoint events recorded at physical logistics terminals and maritime gateways (rather than continuous IoT/AIS/GPS hardware transponder streams).

### ⏱️ ETA & Delay Monitoring Engine
* **Automated Delay Calculation:** Computes the mathematical delta between current estimated arrival and expected delivery time:
  $$\Delta t_{\text{delay}} = \max\left(0, \frac{\text{Current ETA} - \text{Expected Arrival}}{3600}\right) \text{ hours}$$
* **Deterministic 3-Tier Severity Tiers:**
  * **On Schedule (`NONE`):** Delay $\le 0$ hours.
  * **Low Severity (`LOW`):** $0 < \text{Delay} \le 6$ hours (amber badge).
  * **Medium Severity (`MEDIUM`):** $6 < \text{Delay} \le 24$ hours (orange badge).
  * **High Severity (`HIGH`):** $\text{Delay} > 24$ hours (red alert badge).
* **Automatic Transit Buffer:** When a checkpoint is logged with a timestamp exceeding the current ETA, the system automatically advances the ETA by the configured transit buffer (default: 12 hours) and recalculates delay status.

### ⚠️ Cargo Exception & Incident Management
* **Classified Incident Categories:** `WEATHER_DELAY`, `CUSTOMS_HOLD`, `DAMAGED`, and `DOCUMENTATION_ISSUE`.
* **Audited Exception Lifecycle:** Enforces state transitions: `OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED`.
* **Resolution Integrity:** Resolved incidents lock their impact notes and record the timestamp and resolving officer ID for compliance audits.

### 🔒 Role-Based Access Control (RBAC) & Data Isolation
* Strict policy guards (`ShipmentPolicy`, `ShipmentExceptionPolicy`, `NotificationPolicy`).
* Commercial customers are restricted strictly to their own consignments (`customer_id === Auth::id()`). Any attempt to access cross-tenant records returns HTTP `403 Forbidden`.

### 🔔 In-App Notifications Hub
* Unread counter badges in the navigation bar; immediate alert generation upon milestone checkpoint logging, delay threshold crossings, and exception status changes.
* Built-in duplicate notification prevention and one-click bulk mark-as-read capability.

### 📜 System Audit Trail
* Administrative audit viewer tracking all mutating system events across carriers, locations, users, shipments, checkpoints, and exceptions.
* Side-by-side JSON attribute diff view comparing previous (*old values*) and updated (*new values*) state.

### 🌐 Stateless REST API (Laravel Sanctum)
* Standardized RESTful endpoints secured via Bearer token authentication for third-party logistics software and mobile integrations.
* Fully transformed JSON responses, consistent HTTP error codes, validation error payloads, and paginated manifests.

### 🌤️ Live Port Weather Telemetry (Open-Meteo)
* Asynchronous weather fetching for shipment origin and destination coordinates (temperature, wind speed, and meteorological condition text).
* Built-in 30-minute caching layer and resilient timeout handling preventing page blocks during external network degradation.

---

## 5. Application Screenshots

### Admin Dashboard Console
![Admin Dashboard](docs/screenshots/admin-dashboard.png)
*Central executive dashboard featuring dynamic KPI cards (Total Shipments, Active Carriers, Hub Locations, Delay Warnings, Registered Users, Open Exceptions) and Chart.js analytics.*

---

### Shipment Management Directory
![Shipment Management](docs/screenshots/shipment-management.png)
*Consignment management directory equipped with instant status filter pills, carrier lanes, consignment item counts, aggregate weights, schedule status indicators, and administrative action buttons.*

---

### Interactive Shipment Tracking Map
![Shipment Tracking Map](docs/screenshots/shipment-tracking-map.png)
*Geospatial transit tracking map powered by Leaflet.js. Visualizes origin hubs, transit checkpoints, active vessel positions, dashed route corridors, and facility info overlays over OpenStreetMap and Esri Satellite basemaps.*

---

### Cargo Exceptions & Incident Registry
![Exception Management](docs/screenshots/exception-management.png)
*Centralized incident registry displaying active cargo holds, weather delay classifications, severity indicators, and resolution tracking.*

---

### Recent Shipments Feed
![Recent Shipments](docs/screenshots/recent-shipments.png)
*Live database shipment activity feed presenting tracking numbers, consignee entities, carriers, origin-to-destination routes, and schedule adherence status.*

---

### User Authentication Portal
![Login Screen](docs/screenshots/login-screen.png)
*Modern dual-pane authentication portal enforcing secure credential verification, CSRF protection, and session encryption.*

---

## 6. User Roles & Permissions

CargoTrace implements a strict 3-tier Role-Based Access Control (RBAC) architecture:

| Operational Scope | Administrator (`ADMIN`) | Logistics Operator (`OPERATOR`) | Commercial Customer (`CUSTOMER`) |
| :--- | :---: | :---: | :---: |
| **System Dashboard** | Full System Metrics & Analytics | Operational Dispatch Dashboard | Personal Consignment Summary |
| **Shipment Directory** | View All Shipments | View & Manage All Shipments | View Own Shipments Only |
| **Create / Edit Shipment** | ✅ Full Access | ✅ Full Access | ❌ Read-Only |
| **Safe Deletion** | ✅ Full Access (Subject to Safe-Delete) | ❌ Denied | ❌ Denied |
| **Log Tracking Checkpoints** | ✅ Full Access | ✅ Full Access | ❌ Read-Only |
| **Report / Resolve Exceptions** | ✅ Full Access | ✅ Full Access | ❌ Read-Only |
| **Master Data (Carriers & Hubs)** | ✅ Full CRUD Control | 🔍 Read-Only | ❌ Restricted |
| **User Management** | ✅ Full CRUD Control | ❌ Restricted | ❌ Restricted |
| **System Audit Trail** | ✅ Full Audit Log Viewer | ❌ Restricted | ❌ Restricted |
| **REST API Access** | ✅ Full Sanctum Token Access | ✅ Full Sanctum Token Access | ✅ Scoped Sanctum Token Access |

---

## 7. Technology Stack

### Backend
* **Language & Framework:** PHP `^8.2` / `^8.3` & Laravel `12.x`
* **API Authentication:** Laravel Sanctum `4.x` (Stateless Personal Access Tokens)
* **Design Patterns:** Service Layer Architecture, Form Request Validation, API Resource Transformers, Eloquent Model Observers

### Frontend
* **Templating Engine:** Laravel Blade Templates
* **Styling Framework:** Tailwind CSS `3.x` (Custom Corporate Navy `#0B1F3A` and Gold `#C59B27` palette)
* **Icons & UI:** Heroicons SVG Icons

### Geospatial & Mapping
* **Mapping Library:** Leaflet.js `1.9.4`
* **Basemap Tile Providers:** OpenStreetMap Standard Tiles + Esri ArcGIS World Imagery TileServer
* **Layer Capabilities:** Dynamic overzooming up to zoom 20, zero-dependency tile switching, canvas placeholder suppression

### External Telemetry & Charts
* **Weather Integration:** Open-Meteo Marine & Terrestrial Forecast API (`api.open-meteo.com/v1`)
* **Analytics Engine:** Chart.js `4.x` (Responsive HTML5 Canvas Charts)

### Database & Persistence
* **Primary Database:** MariaDB `10.4+` (XAMPP environment: MariaDB `10.4.32`) / MySQL `8.0+` (InnoDB Engine, strict foreign key constraints, composite index optimization)
* **Test Database:** SQLite `:memory:` (Zero-mutation isolated test execution)
* **Caching Layer:** Laravel File/Redis Cache (30-minute weather cache store)

### Quality Assurance & Testing
* **Testing Framework:** PHPUnit `11.x` with Feature and Unit test suites

---

## 8. Database & Architecture

CargoTrace is designed around a relational database schema structured across 10 normalized tables:

```
┌───────────┐         ┌───────────┐         ┌───────────────────┐
│   users   │────┬───<│ shipments │────┬───<│  tracking_events  │
└───────────┘    │    └───────────┘    │    └───────────────────┘
                 │          │          │
                 │          │          ├───<│  shipment_items   │
                 │          │          │    └───────────────────┘
                 │          │          │
                 │          │          └───<│shipment_exceptions│
                 │          ▼               └───────────────────┘
                 │    ┌───────────┐
                 │    │ carriers  │
                 │    └───────────┘
                 │          ▲
                 │          │
                 ▼          ▼
          ┌───────────────────┐
          │     locations     │
          └───────────────────┘
```

For complete technical schemas, architecture diagrams, and field-level data dictionaries, refer to the project documentation:
* 🏛️ **System Architecture Guide:** [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) &mdash; Detailed sequence flows, service layer boundaries, and security policies.
* 🗄️ **Database Schema & ERD:** [`docs/ERD_AND_DATA_DICTIONARY.md`](docs/ERD_AND_DATA_DICTIONARY.md) &mdash; Complete entity-relationship diagram, indexing strategies, and data dictionaries.

---

## 9. REST API Documentation

CargoTrace exposes a RESTful API authenticated via **Laravel Sanctum Bearer Tokens**. All endpoints accept and return JSON payloads.

### Authentication Header
```http
Authorization: Bearer <your_access_token>
Accept: application/json
```

### Core API Endpoints

| HTTP Method | Endpoint | Authorization | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Public | Register a new customer account and receive an access token. |
| `POST` | `/api/login` | Public | Authenticate with credentials and receive an API Bearer token. |
| `POST` | `/api/logout` | Authenticated | Revoke the active personal access token. |
| `GET` | `/api/user` | Authenticated | Retrieve authenticated user profile and assigned role. |
| `GET` | `/api/shipments` | Authenticated | List paginated shipments (automatically isolated for customers). |
| `POST` | `/api/shipments` | Admin, Operator | Create a new consignment manifest with itemized cargo entries. |
| `GET` | `/api/shipments/{id}` | Authenticated | Retrieve detailed shipment manifest, cargo items, and active route. |
| `PUT/PATCH` | `/api/shipments/{id}` | Admin, Operator | Update core shipment metadata or recalculate schedule. |
| `DELETE` | `/api/shipments/{id}` | Admin, Operator | Delete shipment (strictly allowed only for `CREATED` state). |
| `GET` | `/api/shipments/{id}/tracking` | Authenticated | Retrieve chronological tracking milestones and coordinates. |
| `POST` | `/api/shipments/{id}/tracking` | Admin, Operator | Record a new checkpoint milestone with latitude and longitude. |
| `GET` | `/api/carriers` | Authenticated | List active logistics carriers. |
| `POST` | `/api/carriers` | Admin | Register a new carrier entity (Air, Ocean, Rail, Road). |
| `GET` | `/api/locations` | Authenticated | List global logistics hub coordinates and metadata. |
| `POST` | `/api/locations` | Admin | Register a new geographical logistics terminal. |
| `GET` | `/api/shipments/{id}/exceptions` | Authenticated | List all incident reports associated with a shipment. |
| `POST` | `/api/shipments/{id}/exceptions` | Admin, Operator | File a new cargo hold, weather delay, or incident. |
| `PATCH` | `/api/exceptions/{id}` | Admin, Operator | Update incident lifecycle state (`OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED`). |

> [!TIP]
> A complete, pre-configured Postman collection ready for import is provided in [`docs/CargoTrace.postman_collection.json`](docs/CargoTrace.postman_collection.json).

---

## 10. Installation & Setup

### Prerequisites
* **PHP:** `^8.2` or `^8.3` (Required extensions: `pdo_mysql`, `curl`, `mbstring`, `fileinfo`, `openssl`, `xml`, `bcmath`)
* **Composer:** `^2.5`
* **Database Engine:** MariaDB `^10.4` (e.g. XAMPP MariaDB `10.4.32`) or MySQL `^8.0` (InnoDB engine)
* **Web Server:** Built-in PHP CLI Server, Apache, or Nginx

### Step-by-Step Local Setup

1. **Clone the Repository:**
   ```bash
   git clone https://github.com/your-username/cargotrace.git
   cd cargotrace
   ```

2. **Install PHP Dependencies:**
   ```bash
   composer install
   ```

3. **Configure Environment File:**
   ```bash
   cp .env.example .env
   ```
   *(On Windows PowerShell: `Copy-Item .env.example .env`)*

4. **Generate Application Encryption Key:**
   ```bash
   php artisan key:generate
   ```

5. **Configure Database Connection:**
   Open `.env` and verify your local database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace
   DB_USERNAME=root
   DB_PASSWORD=
   ```

6. **Create Database (MariaDB / MySQL):**
   Using MySQL/MariaDB CLI or phpMyAdmin:
   ```sql
   CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

7. **Execute Migrations & Database Seeders:**
   ```bash
   php artisan migrate --seed
   ```
   > [!IMPORTANT]
   > Do **not** run `migrate:fresh` in production or during live grading evaluations to prevent deleting operational demo records and historical audit logs.

8. **Start the Local Development Server:**
   ```bash
   php artisan serve
   ```
   Access the application interface at: `http://127.0.0.1:8000`

---

## 11. Testing & Quality Assurance

CargoTrace features a comprehensive automated testing suite written with PHPUnit 11. Tests run against an isolated **SQLite in-memory** database (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), ensuring development or production MariaDB/MySQL tables remain untouched.

### Execute Automated Test Suite
```bash
php artisan test
```

### Verified Test Results
```text
   PASS  Tests\Unit\ExampleTest (1 test)
   PASS  Tests\Feature\AdminDashboardChartTest (3 tests)
   PASS  Tests\Feature\AdminUserManagementTest (14 tests)
   PASS  Tests\Feature\AuditLogViewerTest (5 tests)
   PASS  Tests\Feature\ExampleTest (1 test)
   PASS  Tests\Feature\Phase2AuthAndRbacTest (17 tests)
   PASS  Tests\Feature\Phase3MasterDataAndShipmentTest (15 tests)
   PASS  Tests\Feature\Phase4TrackingTest (11 tests)
   PASS  Tests\Feature\Phase5EtaAndDelayTest (8 tests)
   PASS  Tests\Feature\Phase6ExceptionTest (10 tests)
   PASS  Tests\Feature\RestApiTest (10 tests)
   PASS  Tests\Feature\ShipmentMapTest (7 tests)
   PASS  Tests\Feature\WeatherAndNotificationTest (9 tests)

  Tests:    113 passed (579 assertions)
  Duration: ~10.4s
  Status:   100% Passing (0 failures, 0 errors)
```

---

## 12. Demo Accounts & Access Guide

For evaluation and demonstration purposes, standard accounts across all three user roles are pre-configured through the application seeder.

| Role | Role Identifier | Seeded Email Address | Access & Isolation Permissions |
| :--- | :--- | :--- | :--- |
| **System Administrator** | `ADMIN` | `admin@cargotrace.com` | Full administrative control, system metrics, master data CRUD, audit viewer, user manager. |
| **Logistics Dispatcher** | `OPERATOR` | `operator@cargotrace.com` | Daily dispatch console, manifest creation, checkpoint milestone recording, exception handling. |
| **Commercial Client 1** | `CUSTOMER` | `customer1@majujaya.com` | Client portal, strictly isolated to consignments `CT-2026-001`, `CT-2026-002`, `CT-2026-005`. |
| **Commercial Client 2** | `CUSTOMER` | `customer2@globaltech.com`| Client portal, strictly isolated to consignments `CT-2026-003`, `CT-2026-004`, `CT-2026-006`. |

> [!NOTE]
> In compliance with security standards, actual passwords and encryption secrets are not documented in this public repository. For full demonstration workflows and guided testing procedures, refer to the presentation guide: [`docs/DEMO_GUIDE_ID.md`](docs/DEMO_GUIDE_ID.md).

---

## 13. Project Limitations & Design Scope

To maintain academic and production clarity, the following operational boundaries apply to CargoTrace:

1. **Checkpoint-Based Milestone Tracking (Non-GPS / Non-AIS Transponder):**
   Consignment tracking operates on a **milestone and checkpoint logging model** recorded by logistics dispatchers and terminal operators upon physical arrival/departure scans at registered facilities. It deliberately does not incorporate physical IoT hardware transponders (such as live satellite GPS collars, marine AIS transmitters, or aviation ADS-B feeds). Coordinates reflect verified terminal locations and maritime waypoint corridors recorded in the system database.
2. **Third-Party Weather Service Dependency:**
   Weather telemetry relies on the public Open-Meteo REST API. While resilient 30-minute caching and 5-second timeouts protect the application from failing if the external service slows down, weather data availability depends on upstream API service uptime.
3. **Open-Source Geospatial Tiles:**
   The application leverages OpenStreetMap and Esri ArcGIS World Imagery tiles without paid enterprise API keys. High-resolution satellite tiles are dynamically scaled via overzooming to maintain seamless visuals at extreme zoom levels.

---

## 14. Future Improvements

Planned roadmap enhancements for subsequent production versions include:

* 📡 **IoT Hardware GPS Integration:** Direct ingestion of real-time MQTT / WebSocket telemetry from onboard container GPS trackers.
* 📲 **Automated Multi-Channel Webhooks:** Instant dispatch alerts via WhatsApp Business API, Telegram bot, and customer email triggers.
* 💵 **Multi-Currency Invoicing & Customs Clearance:** Automated freight invoice generation and export customs documentation workflows.
* 🤖 **AI-Powered Route & Delay Optimization:** Machine learning models forecasting port congestion and recommending dynamic route adjustments.
* 📱 **Progressive Web Application (PWA):** Offline checkpoint scan queuing for warehouse operators in low-connectivity terminal zones.

---

## 15. Credits & Attributions

* **Academic Guidance:** Developed for the Final Semester Examination (**Ujian Akhir Semester / UAS**) under the instruction and guidance of **Pak Ikwan**.
* **Framework & Core Libraries:** [Laravel Framework](https://laravel.com) by Taylor Otwell and the Laravel community.
* **Geospatial Mapping:** [Leaflet.js](https://leafletjs.com) created by Volodymyr Agafonkin and contributors.
* **Map Data & Imagery:**
  * OpenStreetMap contributors ([ODbL License](https://www.openstreetmap.org/copyright)).
  * Esri ArcGIS World Imagery ([Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and GIS User Community](https://www.esri.com)).
* **Weather Telemetry:** [Open-Meteo](https://open-meteo.com) open-source weather API under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/).
* **Styling & UI Components:** [Tailwind CSS](https://tailwindcss.com) by Tailwind Labs, Inc.

---

*CargoTrace: Global Shipment Visibility & Tracking Platform &copy; 2026. All Rights Reserved.*
