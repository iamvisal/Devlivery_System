# Delivery Management System — Final MVP Blueprint
**Project:** Delivery Management System  
**Framework:** Yii2 Advanced Template  
**Architecture:** MVC + Service Layer (Modular Monolith)  
**Database:** MySQL 8 / InnoDB
**Database Management:** phpMyAdmin
**Local Server:** XAMPP (Apache + MySQL)  
**ORM:** Yii2 ActiveRecord  
**UI:** HTML5,CSS,Javascript,Bootstrap  
**Authentication:** Session-based browser authentication + Yii2 RBAC  
**Audience:** OpenCode / AI coding agent  
**Blueprint Version:** 1.0  
**Scope:** Final MVP

---

## 1. Purpose of This Blueprint

This document is the source of truth for implementing the Delivery Management System MVP.

OpenCode must use this blueprint to understand:
- The product concept and business workflow.
- The selected technical architecture.
- The seven functional modules.
- The 25 database tables, their fields, keys, and relationships.
- The business rules and implementation constraints.
- The recommended implementation order.

Do not expand the MVP scope without asking for approval. Do not replace the selected architecture with an API-first or microservices architecture.

## 2. Product Concept

Build a single-company Delivery Management System. The system is used by company staff to register customers and orders, assign drivers and vehicles, monitor delivery progress, record proof of delivery, record cash/COD payments, and review operational activity.

This is **not** a multi-vendor marketplace and does not need vendor accounts.

### 2.1 User roles

| Role | Main responsibilities |
|---|---|
| Super Admin | Full system administration and RBAC management |
| Admin | Manage staff, customers, drivers, vehicles, orders, and reports |
| Staff / Dispatcher | Register customers and orders, assign deliveries, monitor progress |
| Driver | View assigned deliveries, update delivery status, submit GPS locations and proof |
| Customer | No login account in MVP; receives a tracking number to check delivery status |

A Driver is also a system user. A Customer is a business record and does not need a row in `users`.

### 2.2 Selected MVP decisions

| Area | Final decision | MVP behavior |
|---|---|---|
| GPS | Basic GPS | Store driver latitude/longitude samples and display them on a map. No WebSocket live streaming. |
| Payment | Cash + COD | Record cash/COD payment status and amount. No online payment gateway. |
| Customer access | Staff-managed | Staff creates customers and orders. Customer uses public tracking number without login. |
| Dispatch | Manual | Staff/Dispatcher assigns a driver and vehicle. |
| Order-to-delivery | One-to-one | One Order creates at most one Delivery in MVP. |
| Pricing | Staff-entered fee | Staff enters delivery fee on the order. No pricing rules or delivery zones. |
| Architecture | MVC + Service Layer | Server-rendered Yii2 application. No REST API requirement for MVP. |

## 3. Core Business Workflow

1. Staff signs in.
2. Staff creates or selects a Customer.
3. Staff records Pickup and Delivery address snapshots.
4. Staff creates an Order and its Order Items.
5. The system creates one Delivery for the Order.
6. Dispatcher manually assigns a Driver and Vehicle.
7. Driver views assigned delivery.
8. Driver updates delivery status as work progresses.
9. Driver submits GPS location samples while using the delivery interface.
10. Driver records proof of delivery (photo and/or recipient details).
11. Payment is recorded as Cash or COD.
12. Staff/Admin checks delivery history, payments, notifications, and audit records.
13. Customer can check basic status using a secure tracking number.

### 3.1 Suggested status values

These are application-level values. Keep Order, Delivery, and Payment status independent.

**Order status**
- `pending`
- `confirmed`
- `processing`
- `dispatched`
- `completed`
- `cancelled`

**Delivery status**
- `pending`
- `assigned`
- `picked_up`
- `in_transit`
- `delivered`
- `failed`
- `returned`

**Payment status**
- `pending`
- `paid`
- `refunded`

**Payment method**
- `cash`
- `cod`

Use constants or PHP backed enums where compatible with the project PHP version. Validate every status transition in a service layer; do not trust a status value submitted directly by the browser.

## 4. Technical Architecture

### 4.1 Yii2 Advanced application layout

Use Yii2 Advanced Template with the standard application areas:

```text
delivery-system/
├── backend/                  # Admin and Dispatcher interface
│   ├── controllers/
│   ├── models/
│   ├── views/
│   └── web/
├── frontend/                 # Driver interface and public tracking
│   ├── controllers/
│   ├── models/
│   ├── views/
│   └── web/
├── common/                   # Shared domain code
│   ├── models/               # ActiveRecord models
│   ├── services/             # Business logic / transactions
│   ├── components/
│   └── helpers/
├── console/
│   ├── migrations/
│   └── controllers/
├── environments/
├── vendor/
└── composer.json
```

Recommended ownership:
- `backend`: Admin, Staff, Dispatcher workflows.
- `frontend`: Driver pages and public tracking pages.
- `common/models`: Shared ActiveRecord models.
- `common/services`: Order, Delivery, Assignment, Payment, GPS, and Audit services.
- `console/migrations`: Database migrations.

Do not duplicate business rules in controllers. Controllers should validate request input, call services, and return views or redirects.

### 4.2 Service layer

Create services in `common/services/`, for example:
- `OrderService`
- `DeliveryService`
- `DeliveryAssignmentService`
- `PaymentService`
- `DriverLocationService`
- `AuditLogService`

Use database transactions for multi-table operations. For example, creating an Order should insert the order, items, address snapshots, status history, and initial Delivery atomically where applicable.

### 4.3 Security requirements

- Use Yii2 RBAC authorization on the server for every protected action.
- Use CSRF protection for browser forms.
- Hash passwords using Yii2 security utilities.
- Do not expose customer personal information on public tracking pages.
- Rate-limit public tracking lookups.
- Generate unguessable tracking tokens/numbers; do not use sequential database IDs as public identifiers.
- Store delivery proof files outside the public web root or behind an authorized download controller.
- Validate upload MIME type, extension, and file size.
- Use parameterized ActiveRecord/query methods; avoid unsafe SQL concatenation.
- Use HTTPS in production.
- Keep secrets and environment-specific credentials out of source control.
- Record sensitive administrative actions in `audit_logs`.

## 5. Database Design Standards

- Database engine: InnoDB.
- Character set: `utf8mb4`.
- Primary key: `BIGINT` auto-increment for business tables.
- Money: `DECIMAL(12,2)`; never use FLOAT/DOUBLE for currency.
- Coordinates: `DECIMAL(10,7)` for latitude and longitude is sufficient for typical delivery mapping.
- Use `DATETIME` consistently; store timestamps in UTC and convert for display.
- Add indexes to foreign keys, status fields used in filtering, tracking number, order number, and frequently searched fields.
- Use explicit foreign-key delete/update behavior. Prefer `RESTRICT` for important operational history; use `CASCADE` only for dependent records where deletion is genuinely safe.
- Prefer soft deletion (`deleted_at`) for important business records rather than deleting operational history.
- Use consistent nullable/default rules in migrations.
- Add `created_at` and `updated_at` where appropriate.

**Important Yii2 RBAC note:** The standard Yii2 RBAC migration commonly uses `auth_item`, `auth_item_child`, `auth_assignment`, and `auth_rule`. Confirm the installed Yii2 migration/schema version before generating custom RBAC migrations. Avoid creating duplicate RBAC tables if the standard migration already creates them.

## 6. Database ERD — Seven Modules / 25 Tables

Notation:
- `PK`: Primary Key
- `FK`: Foreign Key
- `UK`: Unique Key
- `NULL`: Nullable
- `1:N`: One-to-many
- `1:1`: One-to-one

### Module 1 — Authentication & RBAC (6 tables)

Tables:
1. `users`
2. `user_profiles`
3. `auth_item`
4. `auth_assignment`
5. `auth_item_child`
6. `auth_rule`

```mermaid
erDiagram
    users ||--|| user_profiles : has
    users ||--o{ auth_assignment : assigned
    auth_item ||--o{ auth_assignment : receives
    auth_item ||--o{ auth_item_child : parent
    auth_item ||--o{ auth_item_child : child
    auth_rule o|--o{ auth_item : validates

    users {
        BIGINT id PK
        VARCHAR username UK
        VARCHAR email UK
        VARCHAR password_hash
        VARCHAR auth_key
        SMALLINT status
        DATETIME created_at
        DATETIME updated_at
    }

    user_profiles {
        BIGINT id PK
        BIGINT user_id FK,UK
        VARCHAR full_name
        VARCHAR phone
        VARCHAR avatar
        DATETIME created_at
        DATETIME updated_at
    }

    auth_item {
        VARCHAR name PK
        SMALLINT type
        TEXT description
        VARCHAR rule_name FK
        TEXT data
        INT created_at
        INT updated_at
    }

    auth_assignment {
        VARCHAR item_name PK,FK
        BIGINT user_id PK,FK
        INT created_at
    }

    auth_item_child {
        VARCHAR parent PK,FK
        VARCHAR child PK,FK
    }

    auth_rule {
        VARCHAR name PK
        TEXT data
        INT created_at
        INT updated_at
    }
```

Field notes:
- `users.status`: active/inactive/blocked state. Define numeric values centrally.
- `user_profiles.user_id`: unique FK to `users.id`.
- `auth_assignment` composite primary key: (`item_name`, `user_id`).
- `auth_item_child` composite primary key: (`parent`, `child`).
- `auth_item.rule_name` references `auth_rule.name` and is nullable.
- Yii2 RBAC may define `user_id` using a type matching the configured identity key. Ensure it matches `users.id`.

Relationships:
- `users` 1:1 `user_profiles`
- `users` 1:N `auth_assignment`
- `auth_item` 1:N `auth_assignment`
- `auth_item` 1:N `auth_item_child` through `parent`
- `auth_item` 1:N `auth_item_child` through `child`
- `auth_rule` 1:N `auth_item` (optional)

### Module 2 — Customer & Fleet Management (6 tables)

Tables:
7. `customers`
8. `customer_addresses`
9. `customer_contacts`
10. `drivers`
11. `vehicles`
12. `driver_vehicles`

```mermaid
erDiagram
    customers ||--o{ customer_addresses : has
    customers ||--o{ customer_contacts : has
    users ||--o| drivers : linked_to
    drivers ||--o{ driver_vehicles : assigned
    vehicles ||--o{ driver_vehicles : assigned_to

    customers {
        BIGINT id PK
        VARCHAR customer_code UK
        VARCHAR customer_name
        VARCHAR phone
        VARCHAR email
        TEXT notes
        DATETIME created_at
        DATETIME updated_at
    }

    customer_addresses {
        BIGINT id PK
        BIGINT customer_id FK
        VARCHAR label
        TEXT address
        DECIMAL latitude
        DECIMAL longitude
        BOOLEAN is_default
        DATETIME created_at
        DATETIME updated_at
    }

    customer_contacts {
        BIGINT id PK
        BIGINT customer_id FK
        VARCHAR contact_name
        VARCHAR phone
        VARCHAR relationship
        DATETIME created_at
        DATETIME updated_at
    }

    drivers {
        BIGINT id PK
        BIGINT user_id FK,UK
        VARCHAR license_number UK
        VARCHAR availability_status
        DATE license_expiry
        DATETIME created_at
        DATETIME updated_at
    }

    vehicles {
        BIGINT id PK
        VARCHAR plate_number UK
        VARCHAR vehicle_type
        VARCHAR model
        VARCHAR status
        DATETIME created_at
        DATETIME updated_at
    }

    driver_vehicles {
        BIGINT id PK
        BIGINT driver_id FK
        BIGINT vehicle_id FK
        DATETIME assigned_at
        DATETIME unassigned_at
    }
```

Field notes:
- `customers` are business records, not login accounts.
- `customer_addresses` stores reusable customer addresses. Order addresses are separately snapshotted in Module 3.
- `drivers.user_id` is a unique FK to `users.id`; a driver must have a login user.
- `driver_vehicles` is assignment history. Do not overwrite past assignments.
- To enforce one current vehicle per driver, validate that no other row for that driver has `unassigned_at IS NULL` before assigning. Add a similar rule for a vehicle if one active driver per vehicle is required.

Relationships:
- `customers` 1:N `customer_addresses`
- `customers` 1:N `customer_contacts`
- `users` 1:0..1 `drivers`
- `drivers` 1:N `driver_vehicles`
- `vehicles` 1:N `driver_vehicles`

### Module 3 — Order Management (4 tables)

Tables:
13. `orders`
14. `order_items`
15. `order_addresses`
16. `order_status_history`

```mermaid
erDiagram
    customers ||--o{ orders : places
    users ||--o{ orders : creates
    orders ||--o{ order_items : contains
    orders ||--o{ order_addresses : snapshots
    orders ||--o{ order_status_history : tracks

    orders {
        BIGINT id PK
        VARCHAR order_number UK
        VARCHAR tracking_number UK
        BIGINT customer_id FK
        BIGINT created_by FK
        DECIMAL delivery_fee
        DECIMAL total_amount
        VARCHAR status
        TEXT notes
        DATETIME created_at
        DATETIME updated_at
    }

    order_items {
        BIGINT id PK
        BIGINT order_id FK
        VARCHAR item_name
        INT quantity
        DECIMAL unit_price
        DECIMAL subtotal
        DATETIME created_at
    }

    order_addresses {
        BIGINT id PK
        BIGINT order_id FK
        VARCHAR address_type
        VARCHAR recipient_name
        VARCHAR recipient_phone
        TEXT full_address
        DECIMAL latitude
        DECIMAL longitude
        DATETIME created_at
    }

    order_status_history {
        BIGINT id PK
        BIGINT order_id FK
        VARCHAR old_status
        VARCHAR new_status
        BIGINT changed_by FK
        TEXT remarks
        DATETIME created_at
    }
```

Field notes:
- `orders.customer_id` references `customers.id`.
- `orders.created_by` references `users.id`.
- `order_number` and `tracking_number` must be unique.
- `order_items.subtotal` should equal `quantity * unit_price`; calculate and validate server-side.
- `order_addresses.address_type` is `pickup` or `delivery`.
- Add `UNIQUE(order_id, address_type)` so an order has at most one pickup and one delivery snapshot.
- Preserve address snapshots even if the customer's saved address changes later.
- `total_amount` should be calculated server-side. Define clearly whether it includes item totals plus delivery fee.

Relationships:
- `customers` 1:N `orders`
- `users` 1:N `orders` through `created_by`
- `orders` 1:N `order_items`
- `orders` 1:N `order_addresses` (maximum two rows under the address-type constraint)
- `orders` 1:N `order_status_history`

### Module 4 — Delivery Operations (5 tables)

Tables:
17. `deliveries`
18. `delivery_assignments`
19. `delivery_status_history`
20. `delivery_proofs`
21. `delivery_attempts`

```mermaid
erDiagram
    orders ||--o| deliveries : generates
    deliveries ||--o{ delivery_assignments : assignment_history
    drivers ||--o{ delivery_assignments : receives
    vehicles ||--o{ delivery_assignments : uses
    users ||--o{ delivery_assignments : assigns
    deliveries ||--o{ delivery_status_history : tracks
    users ||--o{ delivery_status_history : changes
    deliveries ||--o{ delivery_proofs : has
    users ||--o{ delivery_proofs : uploads
    deliveries ||--o{ delivery_attempts : attempts

    deliveries {
        BIGINT id PK
        BIGINT order_id FK,UK
        VARCHAR delivery_number UK
        VARCHAR status
        DATETIME scheduled_at
        DATETIME picked_up_at
        DATETIME delivered_at
        TEXT remarks
        DATETIME created_at
        DATETIME updated_at
    }

    delivery_assignments {
        BIGINT id PK
        BIGINT delivery_id FK
        BIGINT driver_id FK
        BIGINT vehicle_id FK
        BIGINT assigned_by FK
        DATETIME assigned_at
        DATETIME unassigned_at
    }

    delivery_status_history {
        BIGINT id PK
        BIGINT delivery_id FK
        VARCHAR old_status
        VARCHAR new_status
        BIGINT changed_by FK
        TEXT remarks
        DATETIME created_at
    }

    delivery_proofs {
        BIGINT id PK
        BIGINT delivery_id FK
        VARCHAR proof_type
        VARCHAR file_path
        VARCHAR recipient_name
        VARCHAR recipient_phone
        BIGINT uploaded_by FK
        DATETIME created_at
    }

    delivery_attempts {
        BIGINT id PK
        BIGINT delivery_id FK
        INT attempt_number
        VARCHAR failure_reason
        TEXT remarks
        DATETIME attempted_at
    }
```

Field notes:
- `deliveries.order_id` is a unique FK. MVP rule: one order has zero or one delivery.
- `delivery_assignments` preserves assignment/reassignment history.
- `assigned_by` references the staff user who made the assignment.
- `delivery_status_history.changed_by` references the user who changed status.
- `delivery_proofs.file_path` stores a private file path, not a public URL.
- `proof_type` may be `photo`, `signature`, or `recipient_confirmation`.
- `delivery_attempts.attempt_number` should be unique per delivery: `UNIQUE(delivery_id, attempt_number)`.
- A failed attempt does not automatically mean the delivery is permanently failed; business rules decide whether it can be retried.

Relationships:
- `orders` 1:0..1 `deliveries`
- `deliveries` 1:N `delivery_assignments`
- `drivers` 1:N `delivery_assignments`
- `vehicles` 1:N `delivery_assignments`
- `users` 1:N `delivery_assignments` through `assigned_by`
- `deliveries` 1:N `delivery_status_history`
- `users` 1:N `delivery_status_history` through `changed_by`
- `deliveries` 1:N `delivery_proofs`
- `users` 1:N `delivery_proofs` through `uploaded_by`
- `deliveries` 1:N `delivery_attempts`

### Module 5 — Basic GPS Tracking (1 table)

Table:
22. `driver_locations`

```mermaid
erDiagram
    drivers ||--o{ driver_locations : reports

    driver_locations {
        BIGINT id PK
        BIGINT driver_id FK
        DECIMAL latitude
        DECIMAL longitude
        DECIMAL accuracy
        DECIMAL speed
        DECIMAL heading
        DATETIME recorded_at
        DATETIME created_at
    }
```

Field notes:
- `latitude`: decimal latitude coordinate.
- `longitude`: decimal longitude coordinate.
- `accuracy`: GPS accuracy in meters; nullable if unavailable.
- `speed`: speed reported by device; nullable if unavailable.
- `heading`: direction in degrees; nullable if unavailable.
- `recorded_at`: time the device recorded the location.
- Add index: (`driver_id`, `recorded_at`).
- Validate coordinate ranges: latitude -90..90, longitude -180..180.
- Do not claim continuous background tracking. Browser GPS may pause when the tab is backgrounded or the device is locked.
- Basic GPS means storing samples and refreshing the map; no WebSocket or dedicated tracking service in MVP.

Relationship:
- `drivers` 1:N `driver_locations`

### Module 6 — Cash & COD Payment (1 table)

Table:
23. `payments`

```mermaid
erDiagram
    orders ||--o{ payments : has
    users o|--o{ payments : receives

    payments {
        BIGINT id PK
        BIGINT order_id FK
        BIGINT received_by FK
        DECIMAL amount
        VARCHAR payment_method
        VARCHAR payment_status
        DATETIME paid_at
        TEXT remarks
        DATETIME created_at
        DATETIME updated_at
    }
```

Field notes:
- `order_id` references `orders.id`.
- `received_by` references `users.id` and is nullable while payment is pending.
- `amount` uses `DECIMAL(12,2)`.
- `payment_method`: `cash` or `cod`.
- `payment_status`: `pending`, `paid`, or `refunded`.
- `paid_at` is nullable until payment is received.
- No online gateway, payment transaction table, QR payment, or provider callback in MVP.
- If partial payments are not required, enforce one payment row per order with `UNIQUE(order_id)`. If partial payments may be needed, keep 1:N and calculate paid balance in the service layer. **Recommended MVP default:** one payment record per order; use `UNIQUE(order_id)`.

Relationships:
- `orders` 1:1 `payments` under the recommended unique constraint; otherwise 1:N if partial payments are explicitly approved.
- `users` 1:N `payments` through nullable `received_by`.

### Module 7 — System Management (2 tables)

Tables:
24. `notifications`
25. `audit_logs`

```mermaid
erDiagram
    users o|--o{ notifications : receives
    users o|--o{ audit_logs : performs

    notifications {
        BIGINT id PK
        BIGINT user_id FK
        VARCHAR title
        TEXT message
        VARCHAR type
        DATETIME read_at
        DATETIME created_at
    }

    audit_logs {
        BIGINT id PK
        BIGINT user_id FK
        VARCHAR action
        VARCHAR entity_type
        BIGINT entity_id
        JSON old_values
        JSON new_values
        VARCHAR ip_address
        DATETIME created_at
    }
```

Field notes:
- `notifications.user_id` references `users.id`; nullable only if system-wide notifications are required. Otherwise make it NOT NULL.
- `audit_logs.user_id` may be nullable for system-generated events.
- `audit_logs.entity_type` and `entity_id` form a polymorphic reference. They do not use a normal FK because the entity may belong to different tables.
- Avoid storing passwords, auth keys, payment secrets, or other sensitive values in audit JSON.
- Use JSON columns only if supported by the target MySQL version; MySQL 8 supports JSON.

Relationships:
- `users` 1:0..N `notifications`
- `users` 1:0..N `audit_logs`

## 7. Overall Relationship Overview

```mermaid
flowchart TD
    U[users] --> UP[user_profiles]
    U --> RBAC[auth_assignment]
    AI[auth_item] --> RBAC
    AI --> AIC[auth_item_child]
    AR[auth_rule] --> AI

    C[customers] --> CA[customer_addresses]
    C --> CC[customer_contacts]
    U --> D[drivers]
    D --> DV[driver_vehicles]
    V[vehicles] --> DV

    C --> O[orders]
    U --> O
    O --> OI[order_items]
    O --> OA[order_addresses]
    O --> OSH[order_status_history]

    O --> DE[deliveries]
    DE --> DAS[delivery_assignments]
    D --> DAS
    V --> DAS
    U --> DAS
    DE --> DSH[delivery_status_history]
    U --> DSH
    DE --> DP[delivery_proofs]
    U --> DP
    DE --> DAT[delivery_attempts]

    D --> DL[driver_locations]
    O --> P[payments]
    U --> P
    U --> N[notifications]
    U --> AL[audit_logs]
```

## 8. Final Table Inventory — 25 Tables

| # | Module | Table |
|---:|---|---|
| 1 | Authentication & RBAC | `users` |
| 2 | Authentication & RBAC | `user_profiles` |
| 3 | Authentication & RBAC | `auth_item` |
| 4 | Authentication & RBAC | `auth_assignment` |
| 5 | Authentication & RBAC | `auth_item_child` |
| 6 | Authentication & RBAC | `auth_rule` |
| 7 | Customer & Fleet | `customers` |
| 8 | Customer & Fleet | `customer_addresses` |
| 9 | Customer & Fleet | `customer_contacts` |
| 10 | Customer & Fleet | `drivers` |
| 11 | Customer & Fleet | `vehicles` |
| 12 | Customer & Fleet | `driver_vehicles` |
| 13 | Order Management | `orders` |
| 14 | Order Management | `order_items` |
| 15 | Order Management | `order_addresses` |
| 16 | Order Management | `order_status_history` |
| 17 | Delivery Operations | `deliveries` |
| 18 | Delivery Operations | `delivery_assignments` |
| 19 | Delivery Operations | `delivery_status_history` |
| 20 | Delivery Operations | `delivery_proofs` |
| 21 | Delivery Operations | `delivery_attempts` |
| 22 | Basic GPS Tracking | `driver_locations` |
| 23 | Cash & COD Payment | `payments` |
| 24 | System Management | `notifications` |
| 25 | System Management | `audit_logs` |

## 9. Features Explicitly Deferred to Phase 2

Do not implement these in MVP unless the project owner approves:
- WebSocket real-time GPS broadcasting.
- GPS sessions and geofence events.
- Automatic driver assignment.
- Route optimization.
- Delivery zones and advanced pricing rules.
- Online payment gateways, ABA PayWay, QR payment, provider transactions.
- Driver cash reconciliation and expense management.
- Customer self-service login and customer portal.
- Return management beyond basic delivery failure/return status.
- Advanced notification template management.
- Multi-company or multi-vendor support.
- REST API as the primary application architecture.

## 10. Implementation Rules for OpenCode

OpenCode must follow these rules:

1. Read this blueprint before generating or modifying project code.
2. Inspect the actual repository and installed Yii2 Advanced Template version before making assumptions about files, namespaces, migrations, and RBAC schema.
3. Do not overwrite existing working code without inspecting it first.
4. Do not create duplicate Yii2 RBAC tables if the standard migration already provides them.
5. Implement the MVP only: seven modules and the 25-table target, subject to the schema checks described in this document.
6. Build migrations in dependency order: users/RBAC, customer/fleet, orders, deliveries, GPS, payments, system management.
7. Ensure every FK column has the same type and signedness as its referenced PK.
8. Add unique constraints and indexes described in this blueprint.
9. Implement ActiveRecord relations for every FK.
10. Keep business logic in services, not controllers or views.
11. Use DB transactions for multi-table workflows.
12. Enforce RBAC server-side.
13. Validate all inputs and status transitions.
14. Use private storage for proof files.
15. Do not expose private customer data through public tracking.
16. Create seed data for roles and a development administrator only when requested or when a safe development seeder is appropriate. Never hardcode production credentials.
17. After each implementation phase, run migrations/tests and report files changed, commands executed, and any unresolved assumptions.
18. If a requirement conflicts with this blueprint, stop and ask for clarification rather than silently changing the schema or scope.

## 11. Recommended Development Sequence

### Phase 1 — Project and database foundation
- Verify Yii2 Advanced Template installation.
- Configure local MySQL connection.
- Confirm identity table and Yii2 RBAC migration.
- Create shared ActiveRecord base conventions and migration standards.

### Phase 2 — Authentication and access control
- Login/logout.
- User and profile management.
- RBAC roles and permissions.
- Server-side access rules.

### Phase 3 — Customer and fleet
- Customer CRUD.
- Customer address/contact management.
- Driver and vehicle CRUD.
- Driver-vehicle assignment history.

### Phase 4 — Order management
- Order creation and validation.
- Order items.
- Pickup/delivery address snapshots.
- Order status history.
- Tracking number generation.

### Phase 5 — Delivery operations
- Create Delivery for an Order.
- Manual driver/vehicle assignment.
- Delivery status workflow.
- Delivery attempt and proof-of-delivery upload.

### Phase 6 — GPS and payments
- Driver GPS location submission.
- Map display and location history.
- Cash/COD payment recording.

### Phase 7 — System management and quality
- Notifications.
- Audit logs.
- Dashboard and basic reports.
- Security review, validation, testing, and deployment preparation.

## 12. Open Questions / Schema Decisions to Confirm Before Migrations

The 25-table count is the agreed MVP target, but these implementation details must be fixed before final migrations:

1. **Payment cardinality:** Recommended one payment row per order (`UNIQUE(order_id)`). If partial payments are required, remove this unique constraint and keep `orders 1:N payments`.
2. **Order total formula:** Confirm whether `total_amount = sum(order_items.subtotal) + delivery_fee`, and whether discounts/tax are out of scope.
3. **Driver/vehicle active assignment:** Confirm whether a driver can have only one active vehicle and whether a vehicle can have only one active driver.
4. **Delivery status transition rules:** Confirm permitted transitions and whether `returned` is a final state or a workflow requiring a future return module.
5. **Notifications:** Decide whether every notification must belong to one user (`user_id NOT NULL`) or whether system-wide notifications are needed.
6. **Soft deletion:** Decide which master records use `deleted_at`; never hard-delete records that are referenced by operational history.

Until these are confirmed, use the recommended MVP defaults stated in this blueprint and document any assumptions in the implementation report.

---

**End of Blueprint — Delivery Management System Final MVP**
