# KampuDelivery — Project Report

**Location:** `D:\satya project\delivery system with yii\Devlivery_System`
**Branch:** `main1` (combines step3-core-operations, step4-dispatch-execution, step5-live-tracking)
**HEAD commit:** `e0410f9` — feat(ui): integrate KampuDispatch prototype across admin/customer/driver portals
**Date:** 2026-12-10

---

## 1. Overview

KampuDelivery is a Yii2 Advanced application managing end-to-end delivery operations across three portals:

| Portal | URL | Purpose |
|--------|-----|---------|
| **Customer Tracking & Booking** | `http://localhost:8080/` | Public tracking lookup, delivery booking, fee estimate, KHQR/ABA PayWay payment |
| **Driver Mobile** | `http://localhost:8080/driver/dashboard` | Mobile-first job board, lifecycle stepper (accept → pickup → transit → arrived → POD), online toggle |
| **Admin Dispatch** | `http://localhost:8080/admin/` | RBAC-gated dispatch center, KPI cards, queue table, fleet panel, Phnom Penh mini-map, driver assignment |

---

## 2. Architecture

### Tier structure (single-port router `router.php`)

| Prefix | Docroot | Entry | baseUrl |
|--------|---------|-------|---------|
| `/admin` | `backend/web` | `backend/web/index.php` | `/admin` |
| `/api` | `api/web` | `api/web/index.php` | `/api` |
| `` (root) | `frontend/web` | `frontend/web/index.php` | `` |

### Directory layout

```
backend/          # Admin tier (controllers, models, views, assets, config)
frontend/         # Customer + Driver tier (controllers, models, views, assets, config)
common/           # Shared models, components, messages (i18n), config
api/              # API tier
console/          # Console commands/config
web/              # (via router.php single-port entry)
```

### Tech stack

- **Framework:** Yii2 Advanced (Yii 2.x)
- **PHP:** 8.3.33
- **Database:** MySQL (`delivery_system`)
- **Frontend:** Bootstrap 5.3.3, Bootstrap Icons 1.11.3 (CDN), Google Fonts (Plus Jakarta Sans, Kantumruy Pro, JetBrains Mono)
- **Maps:** Leaflet 1.9.4 (live driver tracking)
- **Dev server:** `php -S localhost:8080 router.php`

---

## 3. Authentication & RBAC

### Seed accounts

| Username | Password | Role |
|----------|----------|------|
| `admin` | `Admin@12345` | super_admin |
| `dispatcher1` | `Dispatcher@12345` | dispatcher |
| `driver1` | `Driver@12345` | driver |
| `accountant1` | `Accountant@12345` | accountant |

### RBAC summary

- **5 roles**, **18 permissions**, **4 seed accounts**
- Backend controllers use permission-based `AccessControl`
- `LoginForm` MVC + `LanguageSelector` component
- CSRF validation enabled (separate cookies per tier: `_csrf-frontend`, `_csrf-backend`)

---

## 4. Delivery State Machine (13 statuses)

| Constant | Value | Label |
|----------|-------|-------|
| `STATUS_PENDING` | 10 | Pending |
| `STATUS_CONFIRMED` | 20 | Confirmed |
| `STATUS_READY_FOR_DISPATCH` | 30 | Ready for dispatch |
| `STATUS_ASSIGNED` | 40 | Assigned |
| `STATUS_ACCEPTED` | 50 | Accepted |
| `STATUS_GOING_TO_PICKUP` | 60 | Going to pickup |
| `STATUS_PICKED_UP` | 70 | Picked up |
| `STATUS_IN_TRANSIT` | 80 | In transit |
| `STATUS_ARRIVED` | 90 | Arrived at customer |
| `STATUS_DELIVERED` | 100 | Delivered (requires POD) |
| `STATUS_FAILED` | 110 | Failed |
| `STATUS_RETURNED` | 120 | Returned |
| `STATUS_CANCELLED` | 130 | Cancelled |

- `ACTIVE_STATUSES` = [10,20,30,40,50,60,70,80,90]
- `TERMINAL_STATUSES` = [100,110,120,130]
- State transitions enforced by `DeliveryService`

---

## 5. Payments

| Constant | Value |
|----------|-------|
| `METHOD_CASH` | `cash` |
| `METHOD_COD` | `cod` |
| `METHOD_BAKONG_KHQR` | `bakong_khqr` |
| `METHOD_ABA_PAYWAY_MODAL` | `aba_payway_modal` |
| `METHOD_ABA_PAYWAY_LINK` | `aba_payway_link` |

- Exchange rate: `KHR_RATE = 4100` (USD → KHR)
- `Payment` model: `payment_method`, `amount`, `currency`, `status`, `payway_tran_id`, `khqr_string`
- `Delivery` has `getPayment()` relation (`hasOne(Payment, ['delivery_id' => 'id'])`)
- Bakong KHQR / ABA PayWay modal for instant USD payment

---

## 6. UI Integration (KampuDispatch Prototype)

### Design tokens

| Token | Value |
|-------|-------|
| `--kd-canvas` | `#F5F7F9` |
| `--kd-panel` | `#FFFFFF` |
| `--kd-ink` | `#0F1C2E` |
| `--kd-muted` | `#52637A` |
| `--kd-border` | `#DCE2E8` |
| `--kd-cobalt` | `#005B96` |
| `--kd-emerald` | `#0E8A5F` |
| `--kd-amber` | `#D97706` |
| `--kd-crimson` | `#C81E3A` |
| `--kd-radius` | `6px` |

### New assets

| File | Purpose |
|------|---------|
| `backend/web/css/kampudispatch-admin.css` | Admin design tokens + shell styles |
| `backend/web/js/kampudispatch-admin.js` | Admin currency/language toggle, KHQR modal, toast |
| `frontend/web/css/kampudispatch-frontend.css` | Frontend tokens + badges/timeline/signature/KHQR card |
| `frontend/web/js/kampudispatch-shared.js` | `kampuFormatMoney`, `kampuSetLanguage`, `kampuOpenKhqrModal`, POD signature pad (`kampuInitSignatureCanvas`, `kampuAttachSignatureToForm`), toast |

### AppAsset registration

- **Backend:** `css/site.css`, `css/kampudispatch-admin.css`; `js/kampudispatch-admin.js`; baseUrl `/admin`
- **Frontend:** `css/site.css`, `css/kampudispatch-frontend.css`; `js/kampudispatch-shared.js`; baseUrl ``
- Both depend on `BootstrapAsset` + `BootstrapPluginAsset`
- Bootstrap Icons loaded via CDN (`bootstrap-icons@1.11.3`)

---

## 7. Controllers & Actions

### Backend (`backend/controllers/`)

| Controller | Key Actions |
|------------|-------------|
| `SiteController` | `index`, `login`, `logout` |
| `DispatchController` | `index` (queue+drivers), `assign`, `confirm`, `ready`, `cancel`, `return` |
| `DriverController` | `dashboard`, `index` |
| `CustomerController` | `index` |
| `OrderController` | `index` |
| `PaymentController` | `index`, `view`, `mark-paid`, `mark-failed`, `verify`, `refund` |
| `DriverCashCollectionController` | cash collection management |
| `DeliveryZoneController` | zones |
| `PricingRuleController` | pricing rules |
| `ReportController` | reports |
| `VehicleController` | vehicles |
| `TrackingController` | tracking |
| `DashboardController` | dashboard |

### Frontend (`frontend/controllers/`)

| Controller | Key Actions |
|------------|-------------|
| `SiteController` | `index` (tracking/booking), `login`, `logout`, `dashboard` |
| `DriverController` | `dashboard` (job board), `job` (single job), `accept`, `status`, `attempt`, `proof`, `return`, `gps` |

---

## 8. Key Models (`common/models/`)

| Model | Purpose |
|-------|---------|
| `Delivery` | Core delivery record, 13-status state machine |
| `Order` | Customer order (order_number, tracking_number, customer) |
| `OrderItem` | Products in an order |
| `OrderAddress` | Pickup/dropoff addresses (`TYPE_PICKUP`, `TYPE_DELIVERY`) |
| `Customer` | Customer profile (name, phone) |
| `Driver` | Driver profile (driver_code, license_number, availability) |
| `Vehicle` | Vehicle record |
| `DeliveryZone` | Service zones |
| `PricingRule` | Pricing engine |
| `Payment` | Payment record (method, amount, status) |
| `DeliveryAssignment` | Driver→delivery assignment |
| `DeliveryStatusHistory` | Status audit trail |
| `DeliveryProof` | POD photo + signature (`TYPE_DELIVERY`) |
| `DeliveryAttempt` | Failed delivery attempts |
| `DeliveryReturn` | Return-to-sender records |
| `LoginForm` | Login form |
| `User` / `UserProfile` | User accounts |

---

## 9. Views Summary

### Backend
- `views/layouts/main.php` — Admin shell: sticky topbar (brand, language/currency toggles), RBAC-filtered collapsible sidebar, mobile offcanvas, logout form in footer
- `views/dispatch/index.php` — KPI cards, dispatch queue table with status badges, fleet availability panel, Phnom Penh SVG mini-map, Assign Driver modal

### Frontend
- `views/layouts/main.php` — Customer portal navbar (brand, Home/Track/My Jobs, language/currency toggles, login/logout)
- `views/site/index.php` — Tracking lookup, booking form with fee estimate, KHQR/ABA PayWay modal
- `views/track/index.php` — Delivery detail: status badges, payment badge, timeline, route card, live Leaflet map
- `views/driver/dashboard.php` — Mobile-first job cards, lifecycle stepper, earnings/COD summary, online toggle

---

## 10. i18n

- **Locales:** `en` (default), `km-KH` (Khmer)
- **File:** `common/messages/km-KH/app.php`
- All UI strings wrapped in `Yii::t('app', '...')`
- `LanguageSelector` component reads `?lang=` param or `satya_lang` cookie
- JS-side translation dictionaries mirror PHP keys (`kampuI18n`, `kampuAdminI18n`)

---

## 11. Verification Results

| URL | Status | Notes |
|-----|--------|-------|
| `http://localhost:8080/` | 200 | Customer portal loads, all assets OK |
| `http://localhost:8080/admin/` | 302 → login | RBAC-protected (expected) |
| `http://localhost:8080/driver/dashboard` | 302 → login | Driver-role protected (expected) |
| CSS/JS assets | 200 | Zero 404s |
| Bootstrap Icons CDN | Loaded | Via `cdn.jsdelivr.net` |

---

## 12. Uncommitted / Untracked Files

Pre-existing work-in-progress and probe artifacts (left untouched):

**Modified:** backend/config/main.php, backend/controllers/* (14 files), backend/views/report/payments.php, backend/views/site/login.php, common/console/runtime/logs/app.log, common/models/LoginForm.php, common/models/User.php, common/models/UserProfile.php, console/config/main.php, frontend/config/main.php, frontend/controllers/DriverController.php, frontend/controllers/SiteController.php

**Untracked:** add_timestamp_behaviors.php, check_runtime_alias.php, common/components/, common/messages/km-KH/app.php, console/controllers/RbacController.php, fix_number_format.php, probe_errors*.php, probe_order_*.php, probe_step*.php, server.err, server.out, websocket/server/*

---

## 13. Running the Dev Server

```bash
cd "D:\satya project\delivery system with yii\Devlivery_System"
php -S localhost:8080 router.php
```

Then visit:
- Customer: `http://localhost:8080/`
- Admin: `http://localhost:8080/admin/` (login first: admin / Admin@12345)
- Driver: `http://localhost:8080/driver/dashboard` (login first: driver1 / Driver@12345)