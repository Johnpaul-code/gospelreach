# Architecture and development roadmap

GospelReach is a monorepo with an independently deployable React/Vite frontend and modular Laravel API. MySQL is the intended production database. Church membership is represented by a `church_user` pivot with a role; all future church-owned records and endpoints must enforce membership and role authorization server-side. The current `/api/me` only returns churches belonging to the authenticated user. A Sanctum bearer token, expiring after one day, is stored in session storage for the current browser tab; this has XSS exposure and must be reviewed as part of production security hardening. Logout revokes the current token when the backend is reachable. No client-side check substitutes for backend authorization.

## PRD development phases

1. **Foundation:** repository, frontend/backend setup, MySQL and environments, authentication, multi-tenancy, migrations and API communication. In progress: registration, verification, recovery, profile management, current workspace authorization, migrations and API communication are implemented. See the security review for production blockers and scope limitations.
2. **UI and dashboard:** public website, login and registration UX, onboarding, dashboard, sidebar and responsive design system. Some initial UI exists but is incomplete.
3. **Content management:** library, creation and editing, media uploads, drafts and categories.
4. **Community discovery:** directory, search, filters, details, saved communities and submissions.
5. **Distribution engine:** campaigns, recommendations, caption assistant, queue, assisted manual sharing, duplicate prevention and assignment.
6. **Integrations and analytics:** Meta, AI, analytics, reports and notifications.
7. **Admin and SaaS:** platform administration, churches, moderation, subscriptions, usage limits and audit logs.
8. **Production deployment:** verify GitHub source, connect Vercel, configure Vite/SPA routing and environment, deploy and verify, and prepare the separate Laravel backend.

Each phase needs implementation and testing before the next is considered complete. Facebook Group sharing must be assisted, never automated using unofficial APIs or browser automation. Prepared, opened, user-confirmed and externally verified statuses must remain distinct. Analytics must not fabricate engagement or reach. No Meta, AI, payment or mail credentials have been configured.

The current marketing page describes future functionality as planned; it does not demonstrate working content, publishing or analytics. Terms text, privacy policy, consent records, email delivery and account recovery must be addressed before public registration.

Authentication design and the unimplemented Sanctum cookie migration are described in [authentication architecture](authentication-architecture.md).

### Stage 3 workspace setup

A verified church owner or administrator completes the church-information wizard. Name and country are required; description, location, website and a JPG/PNG/WebP logo (up to 2 MB) are optional. The verified, membership-scoped onboarding API persists these fields and a completion timestamp on the church; returning users see the dashboard once that timestamp exists. Existing churches have no timestamp after the migration and need an owner/admin to complete setup. Other members are told to contact an owner/admin. Logos are stored privately and can be retrieved only through a verified, membership-scoped API; durable private file storage and backups must be configured before production. The application currently selects the first authorized workspace; workspace switching is not implemented.

Facebook Page connections, team invitations, community preferences and module-specific dashboard actions are deferred to their future stages. No activity or metrics are fabricated. Completing this initial church profile does not mean those later PRD onboarding capabilities have been completed.

Stage 4 content uses church-scoped content posts, categories, private media and normalized church-scoped tags. Owners and admins manage content; members can view, create drafts, and edit or duplicate their own drafts/content as permitted by the API. Text, Image and Video formats are derived from attachments; Mixed Media is reserved until a compatible attachment combination is supported. Published and Scheduled filters do not implement publishing or scheduling. Media uses private local development storage; durable storage, backup and request-size configuration are production prerequisites.

Deleted content is retained in Trash for 30 days. Owners and administrators can restore it (including media) within that period. The daily `content:cleanup` scheduler permanently purges expired records and files and retries pending attachment deletions; failed file operations are logged and remain retryable. Attachment removal is marked pending in the database before file deletion, so failures are not silently orphaned. Video uploads require server-side FFprobe inspection and FFmpeg decoding; these executables must be provisioned and monitored on the backend host.
