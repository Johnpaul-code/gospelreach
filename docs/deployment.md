# Deployment preparation (not deployed)

Frontend: Vercel, framework Vite, root directory `frontend`, build `npm run build`, output `dist`, production branch `main`. `frontend/vercel.json` provides SPA rewrites. Set `VITE_API_BASE_URL` to the public HTTPS Laravel API URL ending in `/api`; it contains no secrets. Verify direct navigation, assets, API calls and mobile layouts after any authorized deployment.

Backend: a separate PHP-compatible host or VPS with HTTPS, PHP 8.2+, Composer, MySQL, storage permissions, scheduler and queue workers. Configure `APP_KEY`, production application settings, MySQL credentials and exact `FRONTEND_ORIGINS` in its environment, never in source control. Redis and a queue worker will be needed for planned background jobs. Mail, Meta and AI provider configuration and credentials will be needed for their respective features. Do not put secrets in Vite variables. Do not deploy this incomplete foundation for public use.

## Production closure checklist (not yet completed)

### Email and account recovery

1. Select and configure a production mail provider and verified sender. Supply Laravel's `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME`, or the equivalent provider-specific settings, only through the backend's secret store. Do not commit them or share credentials in chat. `MAIL_MAILER=log` is strictly local: logs contain sensitive links.
2. Set the backend's public HTTPS `APP_URL`, frontend's exact HTTPS `FRONTEND_URL` and `FRONTEND_ORIGINS`. Configure trusted reverse proxies so Laravel generates valid HTTPS signed links. Keep system clocks synchronized and set production `APP_DEBUG=false`.
3. With a real mailbox, confirm receipt, delivery errors and expiry of verification and reset messages. Verify new-email re-verification and that password reset revokes sessions. Configure SPF/DKIM/DMARC as required by the chosen provider and monitor failures. Registration currently sends mail synchronously after the database transaction; plan resilient delivery and recovery from mail-provider outages.

### Browser-based end-to-end testing

The CI smoke test exercises Vite's proxy, Laravel and MySQL with HTTP requests; it is **not** an automated browser test. Before release, run browser tests against production-like HTTPS origins and a disposable database/mail inbox: registration, verification link, login/logout, wrong and expired links, recovery, password change, profile and email change, token revocation, and two users in separate churches attempting direct access to each other's records. Check errors, refresh and deep links, CORS, keyboard access, responsive layouts and all supported browsers. Never use production personal data for test fixtures. Record the actual test results rather than treating the proxy smoke test as browser coverage.

### Additional release requirements

Review token storage and XSS/CSRF strategy, add a suitable CSP, monitor and rate-limit abuse using a shared production cache, configure backups and alerting, and provide reviewed terms/privacy policy and durable consent records. Validate dependency vulnerabilities, production secrets, backend hosting, queue workers and Redis when needed. Recheck tenant authorization for each future resource and administrative operation. Vercel deployment, domain changes and production rollout have not been performed.
