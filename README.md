#  URL Shortener API (Laravel 10)

A role-based URL shortening service built using **Laravel 10** and **Laravel Sanctum** for secure API authentication.

This project demonstrates scalable backend architecture, role-based access control, and secure API design.

---

##  Features

*  Token-based authentication (Laravel Sanctum)
*  Role-based access control (SuperAdmin, Admin, Manager, Sales, Member)
*  Short URL generation and management
*  Invitation-based user onboarding
*  Multi-company support
*  No public URL access (authentication required)
*  Feature test coverage included

---

##  Tech Stack

* PHP 8.1+
* Laravel 10
* MySQL / SQLite
* Laravel Sanctum (API Auth)
* PHPUnit (Testing)

---

##  Installation Guide

### 1. Clone the repository

```bash
git clone https://github.com/accky9026/url-shortener-laravel.git
cd url-shortener-laravel
```

---

### 2. Install dependencies

```bash
composer install
```

---

### 3. Setup environment

```bash
cp .env.example .env
php artisan key:generate
```

---

### 4. Configure database

#### Option A: SQLite (Recommended for quick setup)

```bash
touch database/database.sqlite
```

Update `.env`:

```env
DB_CONNECTION=sqlite
```

---

#### Option B: MySQL

Update `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=url_shortener
DB_USERNAME=root
DB_PASSWORD=
```

---

### 5. Run migrations

```bash
php artisan migrate
```

---

### 6. Seed database

```bash
php artisan db:seed
```

Default SuperAdmin credentials:

```
Email: superadmin@urlshortener.com
Password: SuperAdmin@123
```

---

### 7. Run the server

```bash
php artisan serve
```

API Base URL:

```
http://127.0.0.1:8000/api
```

---

##  Authentication

All protected routes require:

```
Authorization: Bearer {token}
```

---

##  API Endpoints Overview

### Auth

| Method | Endpoint         |
| ------ | ---------------- |
| POST   | /api/auth/login  |
| POST   | /api/auth/logout |
| GET    | /api/auth/me     |

---

### Companies

| Method | Endpoint            |
| ------ | ------------------- |
| GET    | /api/companies      |
| POST   | /api/companies      |
| GET    | /api/companies/{id} |


---

### Invitations

| Method | Endpoint                        |
| ------ | ------------------------------- |
| POST   | /api/invitations                |
| POST   | /api/invitations/accept/{token} |

---

### Short URLs

| Method | Endpoint             |
| ------ | -------------------- |
| POST   | /api/short-urls      |
| GET    | /api/resolve/{code}  |

---

##  Business Rules

* Only **Sales** and **Manager** can create short URLs
* Admin can view URLs from other companies only
* Member cannot view own created URLs
* SuperAdmin cannot view or create URLs
* All URL resolutions require authentication

---

##  Running Tests

```bash
php artisan test
```

---

## Postman Collection

Included in project:

* `URL_Shortener.postman_collection.json`
* `URL_Shortener.postman_environment.json`

---

## Author

**Aditya Kumar**

---

##  Notes

* `.env` file is excluded for security
* Storage and logs are ignored via `.gitignore`
* Project is optimized for API-only usage

---

## 📎 Repository Link

https://github.com/accky9026/url-shortener-laravel

---
