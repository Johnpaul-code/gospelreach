# Phase 1 security review

## Implemented controls

- Registration validates fields and accepted terms, normalizes email and creates owner/membership in a transaction. Passwords are hashed by Laravel; authentication endpoints are rate limited. Failed login and password recovery use generic messages.
- Sanctum stores token hashes, bearer tokens expire after one day, and logout revokes the current token. Password reset, password change and email change revoke all access tokens. Password and email changes require the current password.
- Verification uses expiring Laravel-signed URLs, validates the current email hash, and is required for church API access. Reset tokens use Laravel's hashed, time-limited, single-use password broker. Public recovery endpoints and verification resend are rate limited.
- Church routes resolve through the authenticated user's membership, return 404 for non-members and require owner/admin for edits; tests cover foreign IDs and viewer write attempts. Validation and role checks are on the server.
- CORS is limited to configured origins and bearer requests do not rely on cookies. Secrets stay out of frontend variables and `.env` is ignored.

## Residual risks and release blockers

- This is a development security review, not an independent audit or penetration test. Future resources, file uploads, workers and administrative operations require their own tenant scoping, role checks and tests; no blanket guarantee applies to unimplemented modules.
- The browser token is in sessionStorage and can be stolen by script running on the origin. Before production, assess a cookie-based Sanctum SPA architecture and CSRF protection, implement a strong Content Security Policy and review third-party scripts. Use HTTPS, trusted origins and secure server configuration. A failed logout request clears the browser token but cannot guarantee server-side revocation.
- Configure a real outbound mail provider and verified sender, a publicly reachable HTTPS `APP_URL`, and an exact `FRONTEND_URL`. The default `log` mailer is for local development and logs sensitive reset/verification links; do not use it in production. SMTP delivery has not been tested here. Signed links depend on correct proxy/HTTPS configuration and server clocks.
- Terms acceptance is validated but there is no approved terms text or durable/versioned consent record; privacy and terms pages must be supplied and reviewed before public registration.
- Rate limiting requires an appropriate shared cache for multiple backend instances. Configure backups, monitoring, audit logs, abuse detection and operational secret rotation before release. Account mail is queued; the worker and failed-job store require operational monitoring and protected retention.
- Composer dependencies are locked in `backend/composer.lock`. Keep the lockfile under review, update it deliberately, and run dependency vulnerability checks before release.

## Corrective review: authentication, email and reset links

A profile password or email change now deletes outstanding password-reset tokens as well as Sanctum access tokens. Laravel's password broker deletes a successfully used reset token; regression tests cover both cases. Environment ignore rules exclude `.env`, `.env.*` and `*.local`, except `.env.example` templates.

**HttpOnly cookie migration remains outstanding.** The current browser still stores a one-day bearer token in `sessionStorage`, which is accessible to injected scripts; a content security policy reduces but does not eliminate that risk. Sanctum's first-party SPA authentication is preferable when the frontend and API share an appropriate registrable domain. It requires stateful-domain configuration, credentialed CORS with exact trusted origins, `Secure`, `HttpOnly` and appropriate `SameSite` session cookies, an initial CSRF-cookie request, the XSRF header on state-changing requests, session regeneration/revocation, and CSRF and cross-origin tests. Vercel preview domains and a separately hosted API may not share a site; cross-site cookies can be blocked by browsers. A shared HTTPS domain or carefully designed same-origin backend-for-frontend is needed before safely migrating without breaking login. No cookie or CSRF implementation is claimed here. Do not treat this as ready for real users.

Verification and reset messages are queued as encrypted Laravel jobs after commit. Enqueue success is not delivery confirmation. A worker retries up to three attempts with backoff; terminal failures use sanitized exceptions. Production refuses `log`/`array` transports (including composite mailers containing them). Recovery keeps a generic response to limit account enumeration. A reset job checks the token is still valid and the address unchanged before sending. Verification and reset links must also be redacted from reverse-proxy, access, tracing and mail-provider logs; the application alone cannot guarantee third-party logging behavior.

Privacy policy, terms text and durable versioned consent records are not implemented or legally approved. This is a developer review, not an independent security audit.

For deployment constraints and explicit unimplemented CSRF/session protections, see [authentication architecture](authentication-architecture.md). Queue payload encryption depends on safeguarding APP_KEY and queue/database access; queue delivery is at-least-once, so duplicates can occur after a worker crash. External logging and mail-provider behavior are not controlled by this application.

The production account-mail path rejects the `sync` queue and requires a persistent configured worker. Tests exercise encrypted queued payloads, stale reset-token checks, sanitized failure records and retrying a failed job. Bearer-only API tests also check that a forged session cookie/CSRF header without a bearer token cannot authorize a protected endpoint; this is **not** a substitute for CSRF tests of an eventual cookie implementation.
