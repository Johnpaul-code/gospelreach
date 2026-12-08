# Local setup

## Prerequisites

- Node.js 20.19+ or 22.12+ and npm (Vite requirements).
- PHP 8.2+ with Laravel extensions including `pdo_mysql`, and Composer 2.
- MySQL with a `gospelreach` database and an appropriately privileged database user.
- For the default local test configuration, PHP `pdo_sqlite`; CI instead tests against MySQL.

## Database and backend

Create the database and grant your local database user access:

```sql
CREATE DATABASE gospelreach CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```sh
cd backend
cp .env.example .env
# Set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env.
# Set APP_URL to the actual backend origin and FRONTEND_URL to the frontend origin.
composer install # installs the versions recorded in composer.lock
php artisan key:generate
php artisan migrate
php artisan serve
# In a second terminal: php artisan queue:work --tries=3 --timeout=30
```

Do not commit `.env` or credentials. The example uses `MAIL_MAILER=log` for development; run the queue worker and find verification/reset links in `backend/storage/logs/laravel.log` and keep those logs private. Use an actual mail provider and verified sender for production; email delivery is not configured. The default test backend URL is `http://localhost:8000` and frontend URL is `http://localhost:5173`. Laravel's health check is at `/up`. Run tests with `php artisan test`.

## Frontend

```sh
cd frontend
npm ci
npm run dev
```

Vite proxies `/api` to the local Laravel server. For a separate backend, set `VITE_API_BASE_URL` in `frontend/.env.local` to its HTTPS API URL and configure the backend's `FRONTEND_ORIGINS` to exact comma-separated browser origins; restart both servers after environment changes. Run `npm run build` and `npm run lint`.

CI uses MySQL, checks migration rollback/reapply, exercises the Vite proxy against a live Laravel API, and runs Chromium account flows against a disposable Mailpit inbox. See [security review](security-review.md) before considering any public release. Redis and a queue worker are needed for later background-processing features.

### Registration connectivity troubleshooting

Registration sends `POST /api/register` through Vite's development proxy to Laravel on port 8000. The frontend preview alone does not start Laravel, MySQL, or a queue worker; without them the proxy returns 502 and no account can be created. Start the backend and services described above before testing registration. A Vercel frontend has no Vite proxy: set `VITE_API_BASE_URL` at build time to the separately hosted HTTPS Laravel API ending in `/api`, and configure its exact frontend origin in `FRONTEND_ORIGINS`. A frontend-only preview cannot provide working authentication. Never enter real credentials in a test environment. None of this implies that a backend has been deployed or approved for production.
