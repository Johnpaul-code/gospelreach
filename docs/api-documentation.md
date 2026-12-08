# API (early foundation)

All endpoints accept and return JSON. `POST /api/register` accepts `name`, `email`, `password`, `password_confirmation`, `church_name`, `country` and accepted `terms`, returning a user, their church, and a one-day bearer token. `POST /api/login` accepts `email` and `password`, returning the same shape. `GET /api/me` and `POST /api/logout` require `Authorization: Bearer <token>`; logout revokes that token. Registration and login are rate limited. Validation errors return 422.

These endpoints are not yet verified in this environment; do not expose them to production before completing and testing account recovery, verification, consent, authorization and security requirements.
