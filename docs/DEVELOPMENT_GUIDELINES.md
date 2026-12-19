# Development Guidelines

**Purpose:** Working agreements for human and AI contributors: repository layout, workflow, definition of done, documentation upkeep.
**Related:** [CODING_STANDARDS.md](CODING_STANDARDS.md), [TESTING_STRATEGY.md](TESTING_STRATEGY.md), [DEVELOPMENT_PHASES.md](DEVELOPMENT_PHASES.md)

## 1. Repository Layout (monorepo)

```
kmdhrubo/
├─ backend/      # Laravel 12 + Filament (API + admin)
├─ frontend/     # Next.js public site
├─ docs/         # this documentation package
├─ infra/        # nginx/systemd/cron templates, deploy scripts (no secrets)
├─ tests-e2e/    # Playwright suite (shared)
├─ .github/workflows/
└─ README.md
```
Backend and frontend have independent dependency manifests and CI jobs. Shared contracts: `docs/` plus `backend/resources/js/editor/schema/editor-schema.v1.json` (copied/published to `frontend/lib/richtext/` by a script; CI verifies they match).

## 2. Git Workflow

- Trunk-based with short-lived branches: `feat/…`, `fix/…`, `chore/…`, `docs/…`.
- **Conventional Commits** (`feat(posts): add scheduling action`). Scopes = module names.
- PRs ≤ ~400 changed lines where possible; each PR references requirement IDs (FR-/AC-).
- `main` always deployable; tags `vMAJOR.MINOR.PATCH`; CHANGELOG updated per release.
- Protected `main`: required CI, 1 review (self-review checklist when solo).

## 3. Definition of Done

- [ ] Meets referenced FR/AC items; behaviour matches docs (or docs updated in same PR)
- [ ] Tests added/updated; CI green (lint, static, unit, feature, E2E smoke)
- [ ] Authorization via policy + tests
- [ ] Validation + error envelope compliance
- [ ] No N+1 (query-count test) and indexes reviewed
- [ ] Accessibility checked (keyboard, labels, contrast, axe)
- [ ] Both themes verified (no hard-coded colours)
- [ ] SEO metadata/structured data where public
- [ ] Cache tags/revalidation wired for changed content
- [ ] Activity log + Telegram event wired where specified
- [ ] Migrations backward-compatible; seeders updated
- [ ] No secrets, no debug code, `.env.example` updated
- [ ] Docs & CHANGELOG updated

## 4. Local Setup (target)

```
docker compose up -d mysql redis mailpit   # or native services
cd backend && composer install && cp .env.example .env && php artisan key:generate && php artisan migrate --seed
php artisan serve  &  php artisan horizon  &  npm run dev   # Filament assets/editor via Vite
cd ../frontend && npm ci && cp .env.example .env.local && npm run dev
```
Seed creates demo content (`DemoContentSeeder`) and a local admin (credentials printed to console only in `local`).

## 5. Implementation Principles

1. **Docs first:** if reality needs to deviate, update `ASSUMPTIONS_AND_DECISIONS.md` (new ADR) before coding the deviation.
2. **Vertical slices:** deliver each content type end-to-end (migration → model → policy → Action → Filament resource → API resource/endpoint → frontend page → tests).
3. **Single source of truth:** rich text JSON; enums defined once (PHP enum + TS union generated/mirrored with a test that compares values).
4. **Fail safe:** notification/analytics/revalidation failures must never block editorial actions.
5. **Privacy by default:** no new personal data collection without updating privacy docs.
6. **Monochrome UI:** never introduce hue; use tokens only.
7. **Boring tech:** prefer first-party Laravel/Next features over new dependencies; every new dependency needs justification in PR.

## 6. Guidance for AI Coding Agents

- Read [README.md](README.md) order; treat ADRs as binding.
- Work phase by phase ([DEVELOPMENT_PHASES.md](DEVELOPMENT_PHASES.md)); don't start a later phase's modules early except to unblock.
- Before pinning packages, verify current versions and compatibility from official docs (ADR-014) and record them in CHANGELOG.
- Generate code with tests in the same change; run linters/tests locally before declaring done.
- Never invent API fields: change [API_SPECIFICATION.md](API_SPECIFICATION.md) first.
- Do not create placeholder lorem content in production seeders.
- When unsure, choose the simplest option consistent with the docs and note the assumption in the PR description and ASM list.
- Never print or commit secrets; use `.env.example`.

## 7. Documentation Maintenance

Any change to schema, API, permissions, settings keys, scheduler, queues, or env vars requires updating the matching doc (DATABASE_DESIGN, API_SPECIFICATION, USER_ROLES_AND_PERMISSIONS, ENVIRONMENT_CONFIGURATION, BACKEND_ARCHITECTURE). PR template has a "Docs updated?" checkbox. Documentation lint in CI: markdown link check, Mermaid syntax check (`mmdc`), and a script validating that every endpoint in code appears in the API spec (route list diff).

## 8. Code Review Focus

Security (authz, validation, escaping), data privacy, cache invalidation correctness, migration safety, accessibility, performance (queries, bundle size), consistency with docs.

## 9. Release Process

1. Freeze → run full CI + nightly suites.
2. Update CHANGELOG, bump version tag.
3. Deploy to staging → smoke + manual checklist.
4. Deploy to production (see [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md) §7) → post-deploy smoke.
5. Monitor errors/CWV for 24 h; rollback plan ready.
