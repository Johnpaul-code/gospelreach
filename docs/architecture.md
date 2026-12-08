# Architecture and provisional plan

The provided 24-page GospelReach 3.0 PDF ends at the heading “18.2 Campaign” and contains no roadmap. The remaining sections and official phase definitions are needed before the complete roadmap can be confirmed.

The repository is a monorepo with an independently deployable React/Vite frontend and modular Laravel API. MySQL is the intended production database. Church membership is represented by a `church_user` pivot with a role; all future church-owned records and endpoints must enforce membership and role authorization server-side. The current `/api/me` only returns churches belonging to the authenticated user. A Sanctum bearer token, expiring after one day, is stored in session storage for the current browser tab; this has XSS exposure and must be reviewed as part of production security hardening. Logout revokes the current token when the backend is reachable. No client-side check substitutes for backend authorization.

## Proposed phases

1. Foundation: registration, authentication, church and membership foundation, tenant isolation, real API integration and tests. **In progress**, not production-ready. Email verification, password reset, onboarding, profile management, robust security review and complete tenant authorization remain.
2. Onboarding and team: church profile, invitations, roles and permissions, preferences and notifications.
3. Content and communities: real content management, public/authorized community data, moderation and explainable recommendations.
4. Campaigns and assisted distribution: campaign creation, task status and confirmation, with no unofficial Facebook Group automation. Prepared, opened, user-confirmed and externally verified statuses must remain distinct.
5. Integrations and reporting: official Meta Page publishing, AI provider abstraction, queues/Redis, real analytics and subscriptions as specified in the full PRD.
6. Release: end-to-end and security tests, backend hosting and Vercel frontend deployment, with explicit approval before deployment.

The current marketing page describes future functionality as planned; it does not demonstrate working content, publishing or analytics. Terms text, privacy policy, consent records, email delivery and account recovery must be addressed before public registration. No Meta, AI, payment or mail credentials have been configured.
