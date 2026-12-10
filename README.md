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

