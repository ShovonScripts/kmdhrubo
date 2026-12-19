# KM Dhrubo Digital Platform

Monorepo for the KM Dhrubo personal-branding, journalism, research, photography, and publishing platform.

## Structure

- `backend/` — Laravel 12 REST API (`api.kmdhrubo.com`) and Filament Admin (`admin.kmdhrubo.com`)
- `frontend/` — Next.js App Router public site (`kmdhrubo.com`)
- `docs/` — Architecture, requirements, API, database, and design system documentation ([docs/README.md](docs/README.md))
- `infra/` — Nginx, systemd, and deployment templates
- `tests-e2e/` — Shared Playwright E2E test suite

## Local Development

See [docs/DEVELOPMENT_GUIDELINES.md](docs/DEVELOPMENT_GUIDELINES.md) for setup instructions and conventions.
