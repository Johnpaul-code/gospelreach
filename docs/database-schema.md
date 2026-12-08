# Database (early foundation)

Laravel's default users, sessions, password-reset, cache and jobs tables remain. `churches` stores name and country; `church_user` links users to churches with a role and a composite primary key. Sanctum's `personal_access_tokens` stores hashes of bearer tokens. Registration creates the user, church and owner membership in one transaction. Church-owned product data is not implemented yet.
