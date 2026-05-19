# URL Shortener — Laravel 10 API

A role-based URL shortening service built with **Laravel 10** and **Laravel Sanctum** (token authentication).

---

## Roles & Permissions Summary

| Role        | Create URL | View URLs                              | Invite Users              |
|-------------|------------|----------------------------------------|---------------------------|
| SuperAdmin  | ❌          | ❌ (cannot view any)                   | ✅ (Sales/Manager/Member)  |
| Admin       | ❌          | ✅ (only URLs **not** in own company)  | ✅ (Sales/Manager only)    |
| Member      | ❌          | ✅ (only URLs **not** created by self) | ❌                         |
| Sales       | ✅          | ✅ (own company)                       | ✅ (Member only)           |
| Manager     | ✅          | ✅ (own company)                       | ✅ (Member only)           |

> Short URLs are **not publicly resolvable** — authentication is always required.

---

## Requirements

- PHP >= 8.1
- Composer >= 2.x
- SQLite (default) **or** MySQL 8.x
- Node.js (optional, for frontend assets)

---

## Local Setup

### 1. Clone the repository

```bash
git clone https://github.com/YOUR_USERNAME/url-shortener.git
cd url-shortener
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

#### Using SQLite (default — easiest):

```bash
touch database/database.sqlite
```

The `.env.example` already has:
```
DB_CONNECTION=sqlite
```

#### Using MySQL:

Edit `.env`:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=url_shortener
DB_USERNAME=root
DB_PASSWORD=your_password
```

Then create the database:
```bash
mysql -u root -p -e "CREATE DATABASE url_shortener CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 4. Run migrations

```bash
php artisan migrate
```

### 5. Seed the SuperAdmin (raw SQL seeder)

```bash
php artisan db:seed
```

This creates the SuperAdmin account:
- **Email:** `superadmin@urlshortener.com`
- **Password:** `SuperAdmin@123`

### 6. Start the development server

```bash
php artisan serve
```

The API is now available at: `http://localhost:8000`

---

## Running Tests

```bash
php artisan test
```

Or for verbose output:

```bash
php artisan test --verbose
```

Tests use an **in-memory SQLite** database (configured in `phpunit.xml`) — no separate setup needed.

### Test coverage includes:
- ✅ Admin cannot create short URLs
- ✅ Member cannot create short URLs
- ✅ SuperAdmin cannot create short URLs
- ✅ Sales and Manager can create short URLs
- ✅ Admin sees only URLs **not** from their own company
- ✅ Member sees only URLs **not** created by themselves
- ✅ SuperAdmin cannot see any short URL list
- ✅ Short URLs are **not publicly resolvable** (returns 401 without auth)
- ✅ SuperAdmin cannot invite Admin
- ✅ Admin cannot invite another Admin or Member
- ✅ Login / Logout / Auth flows

---

## Postman Setup

Two files are included:

| File | Purpose |
|------|---------|
| `URL_Shortener.postman_collection.json` | All API endpoints with tests |
| `URL_Shortener.postman_environment.json` | Environment variables |

### Import into Postman:

1. Open Postman → **Import**
2. Import both JSON files
3. Select the **"URL Shortener - Local"** environment (top-right dropdown)
4. Run **"Login (SuperAdmin)"** first — the token is saved automatically
5. Test other endpoints

### Workflow:
1. **Login (SuperAdmin)** → token auto-saved
2. **Create Company** → company_id auto-saved
3. **Send Invitation** → invitation_token auto-saved
4. **Accept Invitation** → creates a new user
5. **Login (Any User)** with new user's credentials
6. Test role-specific endpoints

---

## API Reference

Base URL: `http://localhost:8000/api`

All protected routes require: `Authorization: Bearer {token}`

### Authentication

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/auth/login` | ❌ | Login |
| POST | `/auth/logout` | ✅ | Logout |
| GET | `/auth/me` | ✅ | Current user info |

### Companies

| Method | Endpoint | Roles | Description |
|--------|----------|-------|-------------|
| GET | `/companies` | SuperAdmin | List all companies |
| POST | `/companies` | SuperAdmin | Create company |
| GET | `/companies/{id}` | SuperAdmin, Admin, Manager | View company |
| DELETE | `/companies/{id}` | SuperAdmin | Delete company |

### Invitations

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/invitations` | ✅ | List invitations |
| POST | `/invitations` | ✅ | Send invitation |
| POST | `/invitations/accept/{token}` | ❌ | Accept invitation |
| DELETE | `/invitations/{id}` | ✅ | Cancel invitation |

### Short URLs

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/short-urls` | ✅ | List (role-filtered) |
| POST | `/short-urls` | Sales/Manager | Create short URL |
| GET | `/short-urls/{id}` | ✅ | View short URL |
| PUT | `/short-urls/{id}` | Creator only | Update short URL |
| DELETE | `/short-urls/{id}` | Creator only | Delete short URL |
| GET | `/resolve/{code}` | ✅ | Resolve short URL |

---

## Project Structure

```
url-shortener/
├── app/
│   ├── Http/Controllers/
│   │   ├── AuthController.php          # Login, logout, me
│   │   ├── CompanyController.php       # Company CRUD (SuperAdmin)
│   │   ├── InvitationController.php    # Invite users, accept invitation
│   │   └── ShortUrlController.php      # URL CRUD + resolve
│   └── Models/
│       ├── Company.php
│       ├── Invitation.php
│       ├── ShortUrl.php
│       └── User.php
├── database/
│   ├── factories/                      # Test factories
│   ├── migrations/                     # All DB migrations
│   └── seeders/
│       └── DatabaseSeeder.php          # SuperAdmin via raw SQL
├── routes/
│   └── api.php                         # All API routes
├── tests/
│   └── Feature/
│       ├── AuthTest.php
│       ├── InvitationTest.php
│       └── ShortUrlTest.php
├── URL_Shortener.postman_collection.json
├── URL_Shortener.postman_environment.json
└── README.md
```

---

## Key Business Rules

1. **Short URL creation** — Only `sales` and `manager` roles can create short URLs
2. **Admin visibility** — Admins see URLs from *other* companies, not their own
3. **Member visibility** — Members see URLs from their company *except* their own
4. **SuperAdmin** — Cannot create or view any short URLs; manages companies and sends non-admin invitations
5. **URL resolution** — Requires authentication; no public redirect
6. **Invitation rules** — SuperAdmin cannot invite Admin; Admin cannot invite Admin or Member
