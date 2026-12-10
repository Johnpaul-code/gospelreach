# Phase 1 API

All endpoints accept JSON and return JSON, except the signed email-verification link, which redirects to the frontend. Authentication uses `Authorization: Bearer <token>`. Tokens expire after one day; only their hashes are stored. Rate limits apply to authentication and email endpoints. Validation failures return 422.

- `POST /api/register`: `name`, `email`, `password`, `password_confirmation`, `church_name`, `country`, `terms`. Creates the user, church and owner membership atomically, attempts verification delivery, and returns user, memberships, token and `verification_email_queued` (false if enqueue failed; true does not guarantee delivery).
- `POST /api/login`: `email`, `password`; returns user, memberships and token.
- `GET /api/me`: authenticated account and memberships, including email verification state.
- `POST /api/logout`: authenticated; revokes the current token.
- `POST /api/email/verification-notification`: authenticated; enqueue a resend when unverified. The temporary signed email link verifies the matching current email address and redirects to `/email-verified` on the configured frontend.
- `POST /api/forgot-password`: `email`; returns the same response for existing and missing accounts. Subject to request and broker throttles.
- `POST /api/reset-password`: `email`, `token`, `password`, `password_confirmation`. A successful reset revokes all access tokens and consumes the reset token. Profile password or email changes also invalidate outstanding reset tokens.
- `PATCH /api/profile`: authenticated; `current_password` required, plus optional `name`, `email`, `password`, `password_confirmation`. Email change clears verification and attempts a new link; `verification_email_queued` reports failure; email or password changes revoke all tokens and require login again.
- `GET /api/churches/{id}`: authenticated and email-verified; resolves only a church belonging to the requester (404 for non-members).
- `PATCH /api/churches/{id}`: same membership check; only owner or admin may change `name` and `country` (403 for other members).

Content, Community Discovery and campaign-draft endpoints exist. Invitations, distribution tasks and other future church-owned resources are not yet implemented. Every future resource must independently enforce membership and appropriate role permissions, including child records and background jobs.

### Campaign drafts (Increment 1)

Verified church members may `GET/POST /api/churches/{church}/campaigns` and `GET/PUT /api/churches/{church}/campaigns/{campaign}`. Create/update accept `name`, optional `description`, and `content_post_id`; updates also require the current `version`. Only available, non-trashed content drafts from that church can be selected. Owners/admins may edit any church draft; members may edit only their own. Stale updates return 409. Campaigns are planning drafts only; no publishing, confirmation, communities or tasks are implemented. Content is not retained by a campaign: archived content is shown as archived, trashed content is unavailable, and permanent content cleanup nulls the reference without preventing deletion.

### Campaign destinations and captions

Verified members can list destinations on a church campaign. Owners and admins may modify any church draft; members may modify only drafts they created. `GET/POST /api/churches/{church}/campaigns/{campaign}/destinations` list or add, and `PATCH/DELETE .../destinations/{destination}` edit or remove. Mutations require the current campaign `version`; stale versions and duplicate destinations return 409. Adds require an available shared-directory `community_id`; verification is independent. `caption_mode` is `inherited` (stored caption null; resolves from the current source) or `manual` (non-empty text up to 5,000 characters; whitespace-only captions are rejected). Source replacement marks manual captions for review. Suspended destinations remain visible and editable/removable but cannot be newly added. Permanent source cleanup leaves manual captions intact and inherited captions unavailable; no source snapshot is created. `GET /campaigns?editable=1` returns only drafts editable by the caller. These endpoints do not create tasks, publish or establish platform eligibility.
