# Deployment preparation (not deployed)

Frontend: Vercel, framework Vite, root directory `frontend`, build `npm run build`, output `dist`, production branch `main`. `frontend/vercel.json` provides SPA rewrites. Set `VITE_API_BASE_URL` to the public HTTPS Laravel API URL ending in `/api`; it contains no secrets. Verify direct navigation, assets, API calls and mobile layouts after any authorized deployment.

Backend: a separate PHP-compatible host or VPS with HTTPS, PHP 8.2+, Composer, MySQL, storage permissions, scheduler and queue workers. Configure `APP_KEY`, production application settings, MySQL credentials and exact `FRONTEND_ORIGINS` in its environment, never in source control. Redis and a queue worker will be needed for planned background jobs. Mail, Meta and AI provider configuration and credentials will be needed for their respective features. Do not put secrets in Vite variables. Do not deploy this incomplete foundation for public use.
