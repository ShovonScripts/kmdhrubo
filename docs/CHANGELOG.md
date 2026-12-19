# Changelog

All notable changes to the **documentation package and, later, the application** are recorded here. Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versioning: Semantic Versioning for the application, `docs-x.y.z` tags for documentation-only revisions.

## [Unreleased]
### Added (Phase 0 — Foundation)
- Monorepo structure (`backend/`, `frontend/`, `infra/`, `tests-e2e/`), `.gitignore`, root `README.md`, PR template, GitHub Actions CI lint workflow, and `.githooks/pre-commit`.
- `docker-compose.yml` for MySQL 8.4, Redis 7, and Mailpit, plus `.env.example` for both `backend/` and `frontend/`.
- Laravel 12 backend scaffolded with Filament 4 admin panel, neutral monochrome palette (`Color::Neutral`), dark mode, `/api/v1/health` endpoint, and configurable host-based routing (`ADMIN_DOMAIN`, `API_DOMAIN`).
- Next.js App Router frontend scaffolded with `lib/env.ts` (zod), custom image loader (`lib/image/loader.ts`), `Newsreader`/`Inter`/`JetBrains Mono` fonts, monochrome Light/Dark CSS tokens, `prose-editorial` styles, `ThemeProvider`, `ThemeToggle`, and `/api/health`.

### Verified Versions (ADR-014)
- **PHP:** `8.2.12` (local XAMPP CLI; Laravel 12.x supported, CI targets 8.3)
- **Laravel Framework:** `12.77.0` (`laravel/laravel` `v12.12.2`)
- **Filament:** `4.0.0` (`livewire/livewire` `v3.8.15`, `ueberdosis/tiptap-php` `2.2.1`, `pragmarx/google2fa` `v8.0.3`)
- **Node.js:** `24.14.0` (npm `11.9.0`)
- **Next.js:** `16.5.3` (React `19.3.1`, React DOM `19.3.1`)
- **Tailwind CSS:** `4.3.3` (`@tailwindcss/turbopack` `4.3.3`)
- **Frontend libs:** `zod`, `next-themes`, `lucide-react`
- **Local DB:** MariaDB `10.4.32` (XAMPP); `docker-compose.yml` targets MySQL `8.4` & Redis `7`

## [docs-1.0.0] — Documentation baseline
### Added
- Complete documentation package (36 required files) covering scope, requirements, architecture, data model, API, editor, media, analytics, Telegram, SEO, security, performance, testing, deployment, operations, standards, roadmap and acceptance criteria.
- Architecture decisions ADR-001…ADR-023 and assumptions ASM-01…ASM-18.
- Mermaid diagrams: system context, ER diagrams (5 domains), workflow state machine, deployment topology, ingestion and autosave sequences, timeline.
### Notes
- No application code, migrations or dummy files were created in this phase (per project rules).
- Package versions are **baselines** pending verification against official documentation at implementation start.
- Open questions OQ-01…OQ-06 carry documented defaults.
