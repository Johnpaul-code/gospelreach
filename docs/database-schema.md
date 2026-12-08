# Phase 1 database

Laravel's default users, sessions, password-reset, cache and jobs tables remain. `churches` stores name and country. `church_user` links users to churches with a role, timestamps, cascading foreign keys and a composite primary key; each user may belong to multiple churches. Sanctum `personal_access_tokens` stores token hashes and expiration timestamps. Laravel `password_reset_tokens` stores hashed reset tokens. Registration creates the user, church and owner membership in a transaction. Church-owned product data is not implemented yet.

CI runs migration fresh, rollback and reapply against MySQL and tests relationship and membership behavior. Tests use disposable database fixtures. Future tables need tenant keys, foreign keys, appropriate indexes and authorization checks.
