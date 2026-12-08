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
- Rate limiting requires an appropriate shared cache for multiple backend instances. Configure backups, monitoring, audit logs, abuse detection and operational secret rotation before release. Registration mail is sent synchronously after account creation; mail delivery failures need operational monitoring and a resilient delivery strategy.
- No Composer lockfile is present because Composer is unavailable locally; resolve and commit it in a PHP/Composer environment before production. CI currently resolves dependencies dynamically.
