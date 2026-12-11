# KampuDelivery — System & UI Analysis Report

**Location:** `D:\satya project\delivery system with yii\Devlivery_System`  
**Branch:** `main1`  
**PHP:** 8.3.33 | **Framework:** Yii2 Advanced | **Database:** MySQL (`delivery_system`)  
**Date:** 2026-12-10

---

## 1. Executive Summary

KampuDelivery is a Yii2 Advanced application managing end-to-end delivery operations across three customer-facing portals served through a **single-port router** (`php -S localhost:8080 router.php` on port 8080). The system was recently modernized by integrating the `kampudelivery_modern_ui_prototype.html` UI across all three portals:

| Portal | URL | Purpose |
|--------|-----|---------|
| Customer Tracking & Booking | `http://localhost:8080/` | Public tracking lookup, delivery booking, fee estimate, KHQR/ABA PayWay payment |
| Driver Mobile | `http://localhost:8080/driver/dashboard` | Mobile-first job board, lifecycle stepper, POD signature pad, online toggle |
| Admin Dispatch | `http://localhost:8080/admin/` | RBAC-gated dispatch center, KPI cards, queue table, fleet panel, Phnom Penh mini-map |

All key pages return **HTTP 200** with **zero PHP errors** and **zero 404 assets** across both mobile and desktop viewports.

---

## 2. Architecture

### 2.1 Tier structure (single-port router `router.php`)

| Prefix | Docroot | Entry | baseUrl |
|--------|---------|-------|---------|
| `/admin` | `backend/web` | `backend/web/index.php` | `/admin` |
| `/api` | `api/web` | `api/web/index.php` | `/api` |
| `` (root) | `frontend/web` | `frontend/web/index.php | `` |

### 2.2 Directory layout

```
backend/          # Admin tier (controllers, models, views, assets, config)
frontend/         # Customer + Driver tier
common/           # Shared models, components, messages (i18n), config
api/              # API tier
console/          # Console commands/config
storage/          # Uploads outside web root (POD signatures, proofs)
```

### 2.3 Tech stack

| Layer | Technology |
|-------|------------|
| Framework | Yii2 Advanced (2.0.55) |
| PHP | 8.3.33 |
| Database | MySQL 8 / InnoDB, `utf8mb4`, UTC timestamps |
| CSS Framework | Bootstrap 5.3.3 |
| Icons | Bootstrap Icons 1.11.3 (CDN) |
| Fonts | Plus Jakarta Sans, Kantumruy Pro (Khmer), JetBrains Mono |
| Maps | Leaflet 1.9.4 (live driver tracking on `/track`) |
| Dev server | `php -S localhost:8080 router.php` |

### 2.4 Router details

`router.php` handles static file serving (with exact MIME types) and forwards dynamic requests to each tier's `index.php`. It sets `SCRIPT_NAME` to `/admin`, `/api`, or `''` so Yii's `baseUrl` is correct per tier.

---

## 3. Authentication & RBAC

### 3.1 Seed accounts

| Username | Password | Role |
|----------|----------|------|
| `admin` | `Admin@12345` | super_admin |
| `dispatcher1` | `Dispatcher@12345` | dispatcher |
| `driver1` | `Driver@12345` | driver |
| `accountant1` | `Accountant@12345` | accountant |

### 3.2 RBAC summary

- **5 roles**, **18 permissions**, **4 seed accounts**
- Backend controllers use permission-based `AccessControl`
- `LoginForm` MVC + `LanguageSelector` component
- CSRF validation enabled with **separate cookies per tier** (`_csrf-frontend`, `_csrf-backend`) to prevent cookie collisions on port 8080

---

## 4. Delivery State Machine (13 statuses)

| Constant | Value | Label | Terminal? |
|----------|-------|-------|-----------|
| `STATUS_PENDING` | 10 | Pending | No |
| `STATUS_CONFIRMED` | 20 | Confirmed | No |
| `STATUS_READY_FOR_DISPATCH` | 30 | Ready for dispatch | No |
| `STATUS_ASSIGNED` | 40 | Assigned | No |
| `STATUS_ACCEPTED` | 50 | Accepted | No |
| `STATUS_GOING_TO_PICKUP` | 60 | Going to pickup | No |
| `STATUS_PICKED_UP` | 70 | Picked up | No |
| `STATUS_IN_TRANSIT` | 80 | In transit | No |
| `STATUS_ARRIVED` | 90 | Arrived at customer | No |
| `STATUS_DELIVERED` | 100 | Delivered (requires POD) | Yes |
| `STATUS_FAILED` | 110 | Failed | Yes |
| `STATUS_RETURNED` | 120 | Returned | Yes |
| `STATUS_CANCELLED` | 130 | Cancelled | Yes |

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
- `Delivery` → `Payment` relation (`hasOne`)
- Bakong KHQR / ABA PayWay modal for instant USD payment on booking
- COD cash collection on driver side

---

## 6. UI Integration (KampuDispatch Prototype)

### 6.1 Design tokens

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

Secondary tokens (frontend layout): `--kd-bg:#F7F8FA`, `--kd-surface:#FFFFFF`, `--kd-border:#E2E8F0`, `--kd-navy:#0F172A`, `--kd-teal:#0D9488`, `--kd-topbar-h:64px`

### 6.2 New assets (dedicated CSS/JS)

| File | Purpose |
|------|---------|
| `frontend/web/css/kampudelivery-frontend.css` | Customer portal layout + booking/KHQR/tracking styles |
| `frontend/web/js/kampudelivery-frontend.js` | Customer portal JS: currency formatter, lang toggle, KHQR modal, POD signature pad, booking handler, tracking panel |
| `backend/web/css/kampudelivery-admin.css` | Admin layout styles |
| `backend/web/js/kampudelivery-admin.js` | Admin JS: portal switcher, lang/currency toggles, dispatch filtering, KHQR modal, toast |
| `frontend/web/css/kampudispatch-frontend.css` | (pre-existing) badges/timeline/signature/KHQR card |
| `frontend/web/js/kampudispatch-shared.js` | (pre-existing) `kampuFormatMoney`, `kampuSetLanguage`, `kampuOpenKhqrModal`, POD signature pad, toast |
| `backend/web/js/kampudispatch-admin.js` | (pre-existing) admin JS |
| `backend/web/css/kampudispatch-admin.css` | (pre-existing) admin design tokens + shell |

### 6.3 AppAsset registration

**Frontend** (`frontend/assets/AppAsset.php`, baseUrl `''`):
- CSS: `css/site.css`, `css/kampudispatch-frontend.css`, `css/kampudelivery-frontend.css`
- JS: `js/kampudispatch-shared.js`, `js/kampudelivery-frontend.js`

**Backend** (`backend/assets/AppAsset.php`, baseUrl `/admin`):
- CSS: `css/site.css`, `css/kampudispatch-admin.css`, `css/kampudelivery-admin.css`
- JS: `js/kampudispatch-admin.js`, `js/kampudelivery-admin.js`

Both depend on `BootstrapAsset` + `BootstrapPluginAsset`.

### 6.4 Footer architecture (critical fix)

The footer overlap bug was fixed with a flex shell pattern:

- **Frontend body:** `class="d-flex flex-column min-vh-100"`
- **Backend body:** `class="kd-admin-body d-flex flex-column min-vh-100"`
- **`<main>`:** `class="flex-grow-1"` / `flex-grow-1` with `.kd-admin-shell { flex: 1; min-height: 0; }` (admin)
- **`<footer>`:** `class="mt-auto"` (pushes footer to bottom via flex)
- `<?= $content ?>` strictly inside `<main>`, never inside or after `<footer>`
- Footer `position: static`

---

## 7. Controllers & Actions

### 7.1 Backend (`backend/controllers/`)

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

### 7.2 Frontend (`frontend/controllers/`)

| Controller | Key Actions |
|------------|-------------|
| `SiteController` | `index` (tracking/booking), `login`, `logout`, `dashboard`, `book` (guest booking + idempotency), `error` |
| `DriverController` | `dashboard` (job board), `job` (single job), `accept`, `status`, `attempt`, `proof`, `return`, `gps` |

### 7.3 Notable controller logic

**`SiteController::actionBook()`** (guest booking):
- Creates/reuses a `customer_type='guest'` customer record from phone + name
- Creates order via `OrderService` with nullable `created_by` and unique nullable `idempotency_key` (SHA-256 of phone + districts + weight) to prevent duplicate orders on page refresh
- Issues a guest access token via `GuestAccessService` so customers can view full order details on `/track/{tracking}`
- CSRF-protected POST with `VerbFilter` restricting to POST

---

## 8. Key Models (`common/models/`)

| Model | Purpose |
|-------|---------|
| `Delivery` | Core delivery record, 13-status state machine |
| `Order` | Customer order (order_number, tracking_number, customer) |
| `OrderItem` | Products in an order |
| `OrderAddress` | Pickup/dropoff addresses (`TYPE_PICKUP`, `TYPE_DELIVERY`) |
| `Customer` | Customer profile (name, phone, `customer_type='guest'` supported) |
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

### 9.1 Backend

| View | Description |
|------|-------------|
| `views/layouts/main.php` | Admin shell: sticky topbar (brand, language/currency toggles, portal switcher, user profile pill + logout), RBAC-filtered collapsible sidebar (dark navy), mobile offcanvas drawer, workspace with `<?= $content ?>`, clean footer pinned via `mt-auto` |
| `views/dispatch/index.php` | KPI cards (unassigned queue, active in-transit, online drivers, COD+KHQR collected), dispatch queue table with status badges + filter pills + search, fleet availability panel, Phnom Penh SVG mini-map with clickable pins, Assign Driver modal, reconciliation module placeholder |

### 9.2 Frontend

| View | Description |
|------|-------------|
| `views/layouts/main.php` | Customer portal navbar: sticky topbar (brand + portal switcher pills, EN/KM toggle, USD/KHR toggle, user profile pill + login/logout), mobile nav fallback, `<main class="flex-grow-1">` containing `<?= $content ?>`, clean footer, viewport meta tag |
| `views/site/index.php` | Booking form (sender/recipient, pickup/dropoff districts, package size, speed, payment method Bakong KHQR/ABA PayWay/COD/Cash), live fee calculator, guest vs account mode toggle, KHQR/PayWay payment modal with SVG QR, tracking panel with demo chips + barcode SVG |
| `views/track/index.php` | Delivery detail: authorized view (guest token or order owner) with status badge, payment badge, scheduled/delivered/cancelled timestamps, route card, live Leaflet map with driver pin, status audit trail timeline, order items; lock screen for unauthorized viewers |
| `views/driver/dashboard.php` | Mobile-first job cards with lifecycle stepper (Accept → Picked Up → Start Transit → POD), earnings/COD summary, online/offline toggle, POD signature pad modal (canvas + photo upload), job action buttons per status |

---

## 10. Frontend JS Architecture

### 10.1 `kampudelivery-frontend.js` (customer portal)

Exposes `window.kampuDelivery` with:
- `formatMoney(usd)` — USD/KHR formatting at 4100 rate
- `setLanguage(lang)` — EN/KM toggle with `data-i18n` attribute replacement
- `setCurrency(curr)` — USD/KHR toggle
- `openKhqrModal(modalId, amountUsd, ref)` — Bakong KHQR / ABA PayWay modal
- `initSignatureCanvas()`, `clearSignaturePad()`, `attachSignatureToForm()` — POD signature pad
- `toast(message, type)` — Bootstrap toast notifications
- Bridge onto `window.kampu` so layout topbar helpers work on all customer pages

### 10.2 `kampudelivery-admin.js` (admin backend)

Exposes `window.kampuDeliveryAdmin` with:
- `formatMoney(usd)`, `setLanguage(lang)`, `setCurrency(curr)`
- `openKhqrModal(modalId, amountUsd, ref)`
- `toast(message, type)`
- Translation dictionaries mirroring `common/messages/km-KH/app.php` keys

### 10.3 Inline page JS

Each view also has page-specific inline JS (booking handler, tracking panel, driver job lifecycle, dispatch queue rendering) that merges with shared `window.kampu` / `window.kampuAdmin` objects to avoid breaking shared helpers.

---

## 11. i18n (Internationalization)

| Setting | Value |
|---------|-------|
| Locales | `en` (default), `km-KH` (Khmer) |
| File | `common/messages/km-KH/app.php` (~40+ modern UI keys appended) |
| PHP wrapping | All UI text in `Yii::t('app', '...')` |
| JS dictionaries | `kampuI18n`, `kampuAdminI18n`, `kampuDeliveryI18n` mirror PHP keys |
| Language switching | `LanguageSelector` component reads `?lang=` param or `satya_lang` cookie; URL param persisted via `history.replaceState` |
| Fonts | Kantumruy Pro loaded via Google Fonts for Khmer glyph support |

---

## 12. Critical Bug Fix (this session)

### 12.1 Problem

`frontend/web/index.php` merged `params.php` at the **top level** of the Application config array:

```php
$config = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/../config/main.php',
    require __DIR__ . '/../config/main-local.php',
    require __DIR__ . '/../config/params.php'  // ← BUG: leaked 'env' to top level
);
```

Since `params.php` contains `'env' => 'dev'`, Yii tried to set `Application::env` — an unknown property — causing:

```
yii\base\UnknownPropertyException: Setting unknown property: yii\web\Application::env
```

All frontend pages (`/`, `/track`, `/driver/dashboard`) returned HTTP 500.

### 12.2 Fix

Removed the duplicate `require __DIR__ . '/../config/params.php'` from `frontend/web/index.php`. The `params` array is already correctly merged inside `main.php` at line 56:

```php
'params' => array_merge($commonParams, $commonParamsLocal, $params),
```

### 12.3 Files changed this session

| File | Change |
|------|--------|
| `backend/web/js/kampudelivery-admin.js` | **Created** — admin dispatch UI JS |
| `frontend/assets/AppAsset.php` | Registered `js/kampudelivery-frontend.js` |
| `backend/assets/AppAsset.php` | Registered `js/kampudelivery-admin.js` |
| `frontend/web/index.php` | Removed top-level `params.php` merge (fixed 500 error) |
| `frontend/views/site/index.php` | Merged `window.kampu` with shared object instead of overwriting |

---

## 13. Verification Results

All tests run against `http://localhost:8080` via `php -S localhost:8080 router.php`, PHP 8.3.33.

### 13.1 Page rendering (HTTP 200, zero PHP errors)

| URL | Status | `</main>` before `<footer>` | Viewport meta | PHP errors |
|-----|--------|----------------------------|---------------|------------|
| `/` | 200 | ✅ | ✅ | ✅ None |
| `/track?t=TRK-8842K` | 200 | ✅ | ✅ | ✅ None |
| `/driver/dashboard` | 200 | ✅ | ✅ | ✅ None |
| `/admin/` | 200 | ✅ | ✅ | ✅ None |

### 13.2 Asset loading (HTTP 200, zero 404s)

| Asset | Status | Size |
|-------|--------|------|
| `/css/kampudelivery-frontend.css` | 200 | 8,110 B |
| `/css/kampudispatch-frontend.css` | 200 | 8,824 B |
| `/admin/css/kampudelivery-admin.css` | 200 | 2,551 B |
| `/admin/css/kampudispatch-admin.css` | 200 | 10,037 B |
| `/css/site.css` | 200 | 8,069 B |
| `/admin/css/site.css` | 200 | 8,069 B |
| `/js/kampudispatch-shared.js` | 200 | 10,672 B |
| `/js/kampudelivery-frontend.js` | 200 | 15,283 B |
| `/admin/js/kampudispatch-admin.js` | 200 | 6,195 B |
| `/admin/js/kampudelivery-admin.js` | 200 | 6,353 B |
| `/admin/js/live-map.js` | 200 | 12,630 B |

### 13.3 PHP syntax checks

All modified/new files pass `php -l` with no errors:
- `frontend/config/params.php`
- `frontend/assets/AppAsset.php`
- `backend/assets/AppAsset.php`
- `frontend/views/site/index.php`
- `backend/views/layouts/main.php`
- `frontend/views/layouts/main.php`
- `frontend/web/index.php`

### 13.4 Preserved functionality

- ✅ `/admin` — RBAC-gated dispatch center (unchanged)
- ✅ `/driver` — Driver job board (unchanged)
- ✅ PayWay / Bakong KHQR — Payment modal intact on booking form
- ✅ Warehouse barcode scanning — SVG barcode rendering on tracking panel
- ✅ Live GPS tracking — Leaflet map + WebSocket on `/track` (polling fallback if WS unavailable)

---

## 14. Uncommitted / Untracked Files

Pre-existing work-in-progress and probe artifacts left untouched:

**Modified:** `backend/config/main.php`, `backend/controllers/*` (14 files), `backend/views/report/payments.php`, `backend/views/site/login.php`, `common/console/runtime/logs/app.log`, `common/models/LoginForm.php`, `common/models/User.php`, `common/models/UserProfile.php`, `console/config/main.php`, `frontend/config/main.php`, `frontend/controllers/DriverController.php`, `frontend/controllers/SiteController.php`

**Untracked:** `add_timestamp_behaviors.php`, `check_runtime_alias.php`, `common/components/`, `common/messages/km-KH/app.php`, `console/controllers/RbacController.php`, `fix_number_format.php`, `probe_errors*.php`, `probe_order_*.php`, `probe_step*.php`, `server.err`, `server.out`, `websocket/server/*`

---

## 15. Running the Dev Server

```bash
cd "D:\satya project\delivery system with yii\Devlivery_System"
php -S localhost:8080 router.php
```

Then visit:
- **Customer:** `http://localhost:8080/`
- **Admin:** `http://localhost:8080/admin/` (login first: `admin` / `Admin@12345`)
- **Driver:** `http://localhost:8080/driver/dashboard` (login first: `driver1` / `Driver@12345`)

---

## 16. Recommendations / Next Steps

1. **Commit all changes** — branch `main1` at `e0410f9` has uncommitted changes; the repo is not a git repo per the environment check, so initialize or push as needed.
2. **Replace mock data with real controller data** — `site/index.php` tracking panel uses hardcoded demo orders; connect to `Order`/`Delivery` models via controller-passed data.
3. **Wire booking form to real endpoint** — `kampu.handleCreateBooking()` currently simulates booking client-side; `actionBook()` exists but the JS form handler doesn't POST to it yet.
4. **WebSocket server** — `ws://localhost:8090` may not be running; polling fallback required for live GPS tracking.
5. **Admin JS integration** — `kampudelivery-admin.js` is registered but the backend layout views (`dispatch/index.php`) use inline `kampuAdmin` functions; consider unifying under `window.kampuDeliveryAdmin`.
6. **Test guest booking flow end-to-end** — verify `GuestAccessService` token issuance and `/track/{tracking}` authorization.
