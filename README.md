# GospelReach

GospelReach is a multi-tenant content distribution platform for churches. This repository contains an early, **not production-ready** foundation based on the supplied GospelReach 3.0 PRD.

- `frontend/` — React, Vite, JavaScript and Tailwind CSS
- `backend/` — Laravel REST API and MySQL migrations
- `docs/` — setup and architecture notes

Registration creates a church workspace and owner membership. Login, logout and a minimal workspace view use the Laravel API; content, campaigns and integrations are not implemented. The supplied PRD ends mid-section 18.2 and contains no development roadmap, so the phased plan is provisional. See [setup](docs/setup.md) and [architecture and plan](docs/architecture.md).

This project has not been deployed. Do not use for real users until the outstanding security, verification, legal, functional and deployment work has been completed and tested.
