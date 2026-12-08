# Local setup

## Prerequisites

- Node.js 20.19+ or 22.12+ and npm (see Vite's requirements)
- PHP 8.2+ with Laravel's required extensions, including `pdo_mysql`
- Composer 2
- MySQL and a local database user with access to a `gospelreach` database
- For backend tests, PHP's `pdo_sqlite` extension (the default test configuration uses an in-memory SQLite database)

## Database and backend

Create a MySQL database named `gospelreach` and grant your local database user access to it. For example, using an appropriately privileged MySQL account:

```sql
CREATE DATABASE gospelreach CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then configure and run Laravel:

```sh
cd backend
cp .env.example .env
# Edit DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env.
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

Do not commit `.env` or real credentials. The included migrations are Laravel defaults, not GospelReach product tables. The server defaults to `http://127.0.0.1:8000`; Laravel's built-in health check is at `/up`.

To run backend tests: `cd backend && php artisan test`.

## Frontend

In a separate terminal:

```sh
cd frontend
npm ci
npm run dev
```

Use the URL printed by Vite. Run `npm run build` for a production build and `npm run lint` to lint. The frontend is a placeholder and does not yet communicate with the backend; no API or deployment configuration has been defined.

## Early authentication foundation

`composer install` must install Laravel Sanctum, newly listed in `backend/composer.json`; no Composer lockfile could be generated in the current environment. Run migrations after installing dependencies. Vite proxies `/api` to the local Laravel server. If using a separately hosted API, set `VITE_API_BASE_URL` in `frontend/.env.local` and set the backend's `FRONTEND_ORIGINS` to the exact comma-separated browser origins; restart both servers after changes. The frontend requires a live backend and database for registration and login.

The current registration is an early foundation, not ready for real users: legal terms and consent records, email verification, password recovery, onboarding, comprehensive authorization and production security review are outstanding. The complete PRD defines eight development phases; Phase 1 remains in progress. See [architecture](architecture.md).
