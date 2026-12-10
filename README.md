# Delivery Management System

<p align="center">
  <img src="https://www.yiiframework.com/image/design/logo/yii2_full_for_light.svg" alt="Yii Framework" height="100">
  <h1 align="center">Delivery Management System</h1>
  <p align="center">
    A Web-Based Delivery Management System Built with Yii2 PHP Framework
  </p>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img src="https://img.shields.io/badge/Yii-2.0-40B3D8?style=for-the-badge&logo=yii&logoColor=white">
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white">
  <img src="https://img.shields.io/badge/License-Academic%20Project-green?style=for-the-badge">
</p>

---

## About the Project

The **Delivery Management System** is a web-based application developed using the **Yii2 PHP Framework** and **MySQL Database**.

The purpose of this project is to simplify and organize delivery operations through a centralized system. It aims to help administrators manage customers, drivers, delivery orders, and delivery processes efficiently.

This project is developed as an academic assignment to demonstrate the practical application of the Yii2 Framework, MVC architecture, database management, and web application development.

## About Yii Framework

**Yii (Yes, It Is!)** is a high-performance, component-based PHP framework designed for developing modern web applications.

Yii2 follows the **Model-View-Controller (MVC)** architectural pattern, which separates application logic, user interface, and data management. This makes applications easier to develop, maintain, and extend.

Official Website: https://www.yiiframework.com/

## Project Objectives

- Understand the fundamentals of the Yii2 PHP Framework.
- Apply the MVC architectural pattern in a real-world project.
- Implement CRUD (Create, Read, Update, Delete) operations.
- Connect and manage data using MySQL.
- Develop a web-based system for managing delivery operations.
- Practice backend and frontend web development.

## Main Features

The planned core modules include:

- **Customer Management** – Manage customer information.
- **Driver Management** – Manage driver profiles and information.
- **Delivery Order Management** – Create, view, update, and manage delivery orders.
- **Delivery Status Management** – Update delivery progress and status.
- **Delivery Tracking** – Monitor delivery progress.
- **Admin Dashboard** – Provide an overview of delivery operations.

## Technologies Used

| Technology | Description |
|---|---|
| PHP 8.3 | Backend Programming Language |
| Yii2 Framework | PHP Web Application Framework |
| MySQL | Relational Database |
| HTML5 | Web Page Structure |
| CSS3 | Web Page Styling |
| JavaScript | Frontend Interactivity |
| Bootstrap | Responsive UI Framework |
| Composer | PHP Dependency Management |
| XAMPP | Local Development Environment |

## MVC Architecture

Yii2 uses the Model-View-Controller (MVC) architecture.

- **Model:** Handles application data and database operations.
- **View:** Displays the user interface.
- **Controller:** Handles user requests and connects Models with Views.

## Directory Structure

```text
delivery-system/
│
├── assets/             # Asset definitions
├── commands/           # Console command classes
├── config/              # Application configuration
├── controllers/         # Web controller classes
├── mail/                # Email view templates
├── models/              # Model classes
├── runtime/             # Runtime-generated files
├── tests/               # Application tests
├── vendor/              # Composer dependencies
├── views/               # View files
├── web/                 # Web entry point and public resources
│
├── composer.json        # Composer dependencies
├── composer.lock        # Locked dependency versions
├── yii                  # Yii console application
└── README.md            # Project documentation
```

## Requirements

Before installing this project, make sure your development environment includes:

- PHP 8.2 or later
- Composer
- MySQL Database
- Apache Web Server or PHP Built-in Server
- XAMPP (recommended for local development)

## Installation

### 1. Clone the Repository

```bash
git clone https://github.com/YOUR-USERNAME/delivery-system.git
```

### 2. Navigate to the Project Directory

```bash
cd delivery-system
```

### 3. Install Dependencies

```bash
composer install
```

### 4. Configure the Database

Create a MySQL database using phpMyAdmin or MySQL:

```sql
CREATE DATABASE delivery_system
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Open `config/db.php` and configure your database connection:

```php
<?php

return [
    'class' => 'yii\db\Connection',
    'dsn' => 'mysql:host=localhost;dbname=delivery_system',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8',
];
```

Update the username and password according to your MySQL configuration.

### 5. Run the Application

Start the Yii2 development server:

```bash
php yii serve
```

Open your browser and visit:

```text
http://localhost:8080/
```

## Configuration

Application configuration files are located in the `config/` directory.

Important configuration files:

- `config/web.php` – Web application configuration.
- `config/db.php` – Database connection configuration.
- `config/console.php` – Console application configuration.

You can modify these files to customize the application.

## Testing

The project uses **Codeception** for automated testing.

Run the test suite with:

```bash
vendor/bin/codecept run
```

## Step 4 — Dispatch & Delivery Execution

Step 4 wires the delivery execution layer across all tiers on the same
state machine, so the admin web UI, the driver mobile web, and the REST
API can never disagree about a delivery's status.

### Delivery status machine (13 statuses)

`deliveries.status` (SMALLINT) and `common/services/DeliveryService.php`:

| # | Status | Value | Entered from |
|---|---|---|---|
| 1 | `pending` | 10 | created on order confirm |
| 2 | `confirmed` | 20 | pending |
| 3 | `ready_for_dispatch` | 30 | confirmed |
| 4 | `assigned` | 40 | ready_for_dispatch (re-assignment re-enters 40) |
| 5 | `accepted` | 50 | assigned |
| 6 | `going_to_pickup` | 60 | accepted |
| 7 | `picked_up` | 70 | going_to_pickup |
| 8 | `in_transit` | 80 | picked_up |
| 9 | `arrived` | 90 | in_transit |
| 10 | `delivered` | 100 | arrived (PoD capture or successful attempt) |
| 11 | `failed` | 110 | in_transit / arrived (failed attempt) |
| 12 | `returned` | 120 | failed / arrived (return-to-sender record) |
| 13 | `cancelled` | 130 | any active status |

Rules:

- Every mutation is transactional with a `SELECT ... FOR UPDATE` row lock
  on the delivery, and every transition is appended to
  `delivery_status_history` (old/new status, acting driver, note, timestamp).
- Re-assigning a driver **closes** the previous `delivery_assignments` row
  (`status = reassigned`, `unassigned_at` set) and inserts a new ACTIVE row
  — assignment history is never overwritten.
- A driver can only hold one active delivery; terminals (`delivered`,
  `failed`, `returned`, `cancelled`) close the active assignment
  (`completed` / `revoked`) and release the driver to AVAILABLE.
- Invalid transitions throw `InvalidCallException` (HTTP 409 via the API).

### Admin dispatch center — `backend/controllers/DispatchController.php`

Three-panel operations view (`/admin/dispatch`):

1. **Delivery queue** — all active deliveries with order, customer, fee,
   current driver; click to select.
2. **Live map placeholder + driver list** — driver availability, current
   delivery; GPS live tracking lands in Step 5 (`driver_locations` +
   websocket feed).
3. **Selected delivery** — addresses, fee, status history, and status-
   dependent actions: confirm, ready-for-dispatch, assign/reassign driver
   (+ optional vehicle), return-to-sender, cancel.

### Driver mobile web — `frontend/controllers/DriverController.php`

Mobile-first Bootstrap 5 (large 56px+ touch targets, 540px column) under
`/driver/...`:

- `GET /driver/dashboard` — active jobs + recently finished
- `GET /driver/job?id=` — addresses, order, attempts, proofs, history and
  the next action button for the current status
- `POST /driver/accept`, `POST /driver/status?id=&to=`, 
  `POST /driver/attempt` (failed attempt w/ outcome + note + GPS)
- `POST /driver/proof` — photo (`capture="environment"`) + canvas-drawn
  signature; server-side MIME/size validation
  (photo: jpeg/png/webp ≤ 8 MB; signature: png/jpeg ≤ 1 MB). Files land
  **outside every web root** at `@storage/delivery-proofs/{id}/…` and
  `@storage/signatures/{id}/…` (relative path stored in
  `delivery_proofs`), and are streamed back through the guarded
  `GET /driver/proof-file?id=&type=` action.

### REST API v1 (Bearer tokens, same `DeliveryService`)

- `POST /api/v1/auth/login` `{username, password}` → `{token, expires_at, user, driver}`
  (7-day token, sha256 hash stored in `user_sessions`)
- `POST /api/v1/auth/logout` (revoke) · `GET /api/v1/auth/me`
- `GET /api/v1/dispatch/queue?status=` · `POST /api/v1/dispatch/assign`
  `{delivery_id, driver_id, vehicle_id?}` · `POST /api/v1/dispatch/confirm` ·
  `POST /api/v1/dispatch/ready` · `POST /api/v1/dispatch/cancel`
  `{delivery_id, note?}` · `GET /api/v1/dispatch/drivers`
- `GET /api/v1/delivery?status=&driver_id=` · `GET /api/v1/delivery/{id}`
  (full detail incl. history/proofs/attempts) ·
  `GET /api/v1/delivery/{id}/history` · `POST /api/v1/delivery/{id}/return`
- `GET /api/v1/driver/jobs?active=1` · `POST /api/v1/driver/jobs/{id}/accept`
  · `POST /api/v1/driver/jobs/{id}/status` `{to}` ·
  `POST /api/v1/driver/jobs/{id}/attempt` `{outcome,…}` ·
  `POST /api/v1/driver/jobs/{id}/proof` (multipart `photo` + `signature`)

All driver endpoints require the token's user to hold an active driver
profile; state changes return the delivery after the transition and 409
Conflict with the reason on an illegal transition.

## Future Improvements

Possible improvements for the system include:

- User Authentication and Authorization
- Role-Based Access Control (RBAC)
- Delivery History
- Payment Management
- RESTful API Integration
- Delivery Reports and Analytics

## Academic Information

**Project:** Delivery Management System  
**Framework:** Yii2 PHP Framework  
**Project Type:** Academic Assignment  
**Database:** MySQL

## License

This project is developed for educational and academic purposes.

