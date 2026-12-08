# GospelReach

GospelReach is a multi-tenant content distribution platform for churches. This repository contains an early, **not production-ready** foundation based on the supplied GospelReach 3.0 PRD.

- `frontend/` — React, Vite, JavaScript and Tailwind CSS
- `backend/` — Laravel REST API and MySQL migrations
- `docs/` — setup and architecture notes

Registration creates a church workspace and owner membership. Login, logout, email verification, password recovery and profile management use the Laravel API. Church access is scoped to membership; content, campaigns and integrations are not implemented. The complete PRD defines eight development phases; Phase 1 is in progress. See [setup](docs/setup.md), [architecture and plan](docs/architecture.md), and the [security review](docs/security-review.md).

This project has not been deployed. Do not use for real users until the outstanding security hardening, mail configuration, legal, functional and deployment work has been completed and tested.
