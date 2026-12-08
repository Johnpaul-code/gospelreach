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

### Disposable registration test inbox (outside CI)

Use a disposable local MySQL database and dummy accounts, never real credentials. With Docker installed, one way to start Mailpit is:

```sh
docker run --rm --name gospelreach-mailpit -p 1025:1025 -p 8025:8025 axllent/mailpit:v1.21
```

Set these values in `backend/.env` (do not commit it):

```dotenv
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
FRONTEND_ORIGINS=http://localhost:5173
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gospelreach
DB_USERNAME=<your-local-mysql-user>
DB_PASSWORD=<your-local-mysql-password>
QUEUE_CONNECTION=database
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
```

Create the MySQL database and user first, as above, and run `composer install`, `php artisan key:generate` (only for a new local environment), and `php artisan migrate` from `backend`. Run `php artisan serve --host=127.0.0.1 --port=8000` and `php artisan queue:work --sleep=1 --tries=3 --timeout=30` in separate terminals. Restart the worker after changing configuration. For a separate API host, set the actual externally reachable `APP_URL` and frontend URL/origin instead; verification links use these URLs.

Start Vite from `frontend` with `npm ci` and `npm run dev`. Its default `/api` requests are proxied to `http://127.0.0.1:8000`. For a separate Laravel service, set `VITE_API_BASE_URL` in `frontend/.env.local` to the API base including `/api`, for example `https://your-api.example/api`, and configure the matching exact `FRONTEND_ORIGINS` on Laravel. Restart Vite after changing frontend environment variables; Vite environment values are embedded at build time. Do not put secrets in `VITE_` variables. For a Vercel build, set this URL in its build environment; the Vite development proxy is not present there.

Check `curl -i http://localhost:8000/up` and, with Vite running, `curl -i -H 'Accept: application/json' http://localhost:5173/api/me`. The first should return 200 and the second Laravel's JSON 401 unauthenticated response (not a 502 or HTML page). For a separate origin, also check the browser's network console and an OPTIONS preflight with the exact frontend Origin; Laravel must return a matching `Access-Control-Allow-Origin`. Then register a fresh dummy user at `/register`, check the new user and church in the disposable database, and open `http://localhost:8025` to inspect the verification message. If mail is missing, check that the queue worker and Mailpit are running, and inspect private Laravel logs and failed jobs. Keep the test inbox and logs private; this is not a production email setup.

### Temporary dashboard review preview

While running the Vite **development server**, the login page offers a read-only “Preview Dashboard” link at `/preview-dashboard`. It uses fictional in-memory data, does not initialize the real session or call the API, and has no account, profile or integration actions. This preview is guarded by a Vite compile-time constant that is true only for the development server, not an environment variable or build mode: it is removed from production builds and is unavailable with `vite preview` or a deployed Vite production build. Never run the Vite development server as a production service. The normal dashboard remains protected by the existing authentication flow.

To open the dedicated review server directly on the dashboard rather than the public homepage, run `npm run dev -- --mode review --host 0.0.0.0 --port 4175 --strictPort`. Its root `/` and `/preview-dashboard` show the actual dashboard with fictional data; `/preview-onboarding` shows the actual church-information form in read-only mode. Both bypass session initialization only for this isolated fictional UI and make no API calls. Production builds never include these routes or data, even if built with `--mode review`; the default development server's public homepage remains unchanged.

### Content media storage and uploads

Content attachments are stored on Laravel's private `local` disk and retrieved through authenticated, verified, church-scoped API requests. Local storage is suitable for development only: before production, configure durable private storage and tested, access-controlled backups for both files and database records. Configure PHP `upload_max_filesize` to at least 100M and `post_max_size` above the total upload plus multipart overhead (for example 110M); align web server/proxy request limits and timeouts. Defaults often reject approved media before Laravel can validate it. Never expose the private storage directory publicly.

### Trash, media cleanup and MP4 inspection

Owners and administrators can restore a deleted post and its attachments from Trash for 30 days. After the deadline the post cannot be restored and the cleanup task permanently removes the post and its media. Configure Laravel's scheduler on the backend host (for example, run `php artisan schedule:run` every minute via cron from the backend directory). The scheduled `content:cleanup` task runs daily; it also retries failed removal of attachments and rollback cleanup. A failed deletion is logged, its retry record is retained and the command exits nonzero. Monitor logs and scheduler failures; run `php artisan content:cleanup` to retry after fixing storage permissions. Use a single scheduler or a shared lock-capable cache for multiple workers. Test restoration, backups and cleanup before real use.

MP4 uploads require both `ffprobe` and `ffmpeg` installed on the backend host. Configure `CONTENT_FFPROBE` and `CONTENT_FFMPEG` as executable paths when not on the PHP process PATH; `CONTENT_VIDEO_TIMEOUT` controls inspection timeout in seconds (default 120). Files are inspected and decoded as data, not executed. Missing tools, timeouts and invalid videos fail closed; configure process isolation and resource limits appropriate for untrusted media. PHP's temporary uploads are discarded at the end of the request; rejected files are not moved into the private store.

The 100 MiB limit requires configuration in the *serving* PHP-FPM/Apache process, not only the Artisan CLI parent: set `upload_max_filesize` to at least `100M` and `post_max_size` to at least `110M`, and verify effective values through the actual serving environment. Set the reverse proxy/web-server request-body limit above 100 MiB plus multipart overhead (for example Nginx `client_max_body_size 110m`; configure equivalent Apache or hosting-provider limits), timeouts and temporary-disk capacity. PHP-FPM worker and file permissions, FFmpeg installation, persistent private storage, backups, monitoring and scheduler operation still require manual production setup. CI uses a directly configured PHP development server and exercises real multipart boundary requests; it does not verify any production host.
