# Development Phases

**Purpose:** Ordered, dependency-aware task breakdown with acceptance gates per phase. Estimates assume one experienced developer/AI-assisted workflow (ideal days, ±30 %).
**Related:** [PROJECT_ROADMAP.md](PROJECT_ROADMAP.md), [ACCEPTANCE_CRITERIA.md](ACCEPTANCE_CRITERIA.md), [ADMIN_CMS_SPECIFICATION.md](ADMIN_CMS_SPECIFICATION.md) §8

```mermaid
flowchart LR
  P0[P0 Foundation] --> P1[P1 Core backend & admin shell]
  P1 --> P2[P2 Editorial core + public shell]
  P2 --> P3[P3 Content modules]
  P2 --> P4[P4 Engagement & intelligence]
  P3 --> P4
  P3 --> P5[P5 Ops & hardening]
  P4 --> P5
  P5 --> P6[P6 Launch]
```

Task ID format `P{phase}-{nn}`; "Deps" lists prerequisite tasks.

## Phase 0 — Foundation (≈ 4 days)

| ID | Task | Deps | Output |
|----|------|------|--------|
| P0-01 | Create monorepo, git hooks, CI skeleton, PR template | — | Running CI (lint only) |
| P0-02 | Scaffold Laravel 12 + Filament; verify versions (ADR-014) and record in CHANGELOG | P0-01 | App boots, `/admin` login page |
| P0-03 | Scaffold Next.js (TS, Tailwind 4, ESLint) with `lib/env.ts` | P0-01 | Hello page |
| P0-04 | Docker compose for MySQL/Redis/Mailpit; `.env.example` for both apps | P0-02/03 | One-command local env |
| P0-05 | Design tokens, fonts, `prose-editorial`, ThemeProvider, base layout | P0-03 | Light/Dark shell, contrast test |
| P0-06 | Filament neutral theme, host-based panel/API routing | P0-02 | Domains behave per ADR-022 |
**Gate:** CI green; theme toggle works without flash; admin and API respond on separate hosts locally.

## Phase 1 — Core Backend & Admin Shell (≈ 10 days)

| ID | Task | Deps | Output |
|----|------|------|--------|
| P1-01 | Migrations: users, permission tables, activity_logs, settings, media (+mediables), categories, tags, profile tables | P0 | Schema per migration order |
| P1-02 | Roles/permissions seeder, policies base, 2FA, login throttling, session config | P1-01 | RBAC matrix tests |
| P1-03 | User & Role resources (modules 26, 27) | P1-02 | Admin user mgmt |
| P1-04 | Settings service + Global Settings page (module 25), cache | P1-01 | Typed settings API |
| P1-05 | Media pipeline (upload validation, variants job, blur) + Media Library page + picker (module 18) | P1-01 | Upload→variants works; tests |
| P1-06 | Category/Tag resources (16, 17) | P1-01 | CRUD + scope rules |
| P1-07 | Profile, Biography (basic textarea until editor), Education, Experience, Social links (2–5) | P1-05 | Profile editable |
| P1-08 | Activity logging wiring (basic), Telegram-agnostic notification stubs | P1-02 | Logs recorded |
| P1-09 | API foundation: versioning, envelope, error renderer, rate limiters, CORS, ETag middleware | P0 | `/site`, `/profile` endpoints |
**Gate:** AC-AUTH-*, AC-MEDIA-01..05, AC-PROFILE-01; policy matrix tests green.

## Phase 2 — Editorial Core + Public Shell (≈ 16 days)

| ID | Task | Deps | Output |
|----|------|------|--------|
| P2-01 | Tiptap schema v1 + JSON Schema + PHP validator/renderer/text extractor | P1 | Fixtures + tests |
| P2-02 | Editor JS package: core extensions, toolbar, bubble/slash menus, shortcuts | P2-01 | Standalone dev harness |
| P2-03 | Custom nodes: figureImage (media picker integration), youtubeEmbed, videoEmbed, linkEmbed, tables, code blocks, colours/highlight | P2-02, P1-05 | Full preset |
| P2-04 | Find/replace, word count, reading time, fullscreen, preview, a11y checks | P2-02 | Feature-complete UI |
| P2-05 | Filament `TiptapEditor` field + autosave/revisions/recovery | P2-03 | Used in forms |
| P2-06 | Posts: migrations, model, Actions (publish/schedule/unpublish/duplicate), PostResource, SEO fields, revisions UI (module 7) | P2-05 | Admin article lifecycle |
| P2-07 | Scheduler: `content:publish-due`, search indexer (MySQL FULLTEXT), revalidation job + webhook | P2-06 | Scheduling E2E |
| P2-08 | Pages, Homepage sections, Navigation, Redirects, SEO settings (14, 15, 19, 24) | P2-05 | CMS site structure |
| P2-09 | API: posts, categories, tags, pages, home, menus, site, sitemap, feed, redirects, preview | P2-06/08 | Contract tests |
| P2-10 | Frontend: layout, header/footer, home sections, About, Blog list/detail/category/tag, static pages, RichTextRenderer, ResponsiveImage, share, related | P2-09, P0-05 | Public pages |
| P2-11 | Frontend SEO: metadata, JSON-LD (Person, Article, Breadcrumb), sitemap, robots, RSS, redirects middleware, draft mode, revalidate route | P2-10 | SEO outputs validated |
| P2-12 | Renderer parity tests (PHP vs React fixtures) | P2-10 | Green parity suite |
**Gate:** E1–E7, E14, E18 pass; Lighthouse ≥ 90 on Home/Article (preliminary); axe clean.

## Phase 3 — Content Modules (≈ 14 days)

| ID | Task | Deps | Output |
|----|------|------|--------|
| P3-01 | Talk shows (module 9): both modes, YouTube parsing, API, pages, facade | P2 | E8, E9 |
| P3-02 | Publications + Media Organizations (module 10): API, list page, link checker | P2 | E10 |
| P3-03 | Research (module 11): files, DOI, citation/BibTeX, download counter, API, pages | P2 | AC-RES-* |
| P3-04 | Photography (module 12): albums, photos, bulk upload, EXIF, gallery, lightbox, detail pages | P1-05 | E16 |
| P3-05 | Achievements (module 13) + timeline integration on About | P2 | AC-ACH-* |
| P3-06 | Homepage section types wired for all modules | P3-01..05 | Full home |
| P3-07 | Search index coverage for all searchable types; sitemap/JSON-LD per type | P3-01..05 | Search/SEO complete |
**Gate:** Every FR in sections 5–9 of [FUNCTIONAL_REQUIREMENTS.md](FUNCTIONAL_REQUIREMENTS.md) met; E8–E10, E16.

## Phase 4 — Engagement & Intelligence (≈ 14 days)

| ID | Task | Deps | Output |
|----|------|------|--------|
| P4-01 | Contact: API, form, Turnstile, spam controls, ContactResource (20) | P1-09 | E11 |
| P4-02 | Newsletter (optional flag): double opt-in, SubscriberResource (21) | P4-01 | E20 |
| P4-03 | Global search API + page + highlighting + query log | P3-07 | E15 |
| P4-04 | Telegram: client, formatter, throttler, preferences, logs, settings page (23), all events wired | P1-08 | E12 |
| P4-05 | Analytics ingestion: tracker, collect endpoint, hasher, geo, UA, bots, Redis buffer, workers | P2-10 | Ingest tests |
| P4-06 | Rollups, retention, salts, admin analytics API | P4-05 | Aggregates correct |
| P4-07 | Analytics dashboard (Recharts island) (22) incl. realtime | P4-06 | E17 |
| P4-08 | Daily/weekly Telegram reports | P4-04, P4-06 | Reports sent |
| P4-09 | Privacy policy page content + consent (cookie mode) UI | P4-05 | Policy live |
**Gate:** E11, E12, E15, E17, E20; privacy scan test (no IPs) green.

## Phase 5 — Operations & Hardening (≈ 10 days)

| ID | Task | Deps | Output |
|----|------|------|--------|
| P5-01 | Dashboard widgets (module 1) | P4 | Dashboard |
| P5-02 | Activity log UI, System Health page, Backup management (28–30), Spatie backup/health | P1-08 | Ops modules |
| P5-03 | Security pass: CSP report-only→enforce, headers, upload hostile tests, dependency audit | P3 | Checklist ≥ 90 % |
| P5-04 | Performance pass: budgets, caching, image tuning, Nginx caching, k6 | P3 | NFR-PERF met |
| P5-05 | Accessibility pass: axe, keyboard, screen reader audit, fixes | P3 | NFR-A11Y met |
| P5-06 | SEO audit & structured-data validation | P3 | SEO checklist |
| P5-07 | Full E2E suite (E1–E20), visual regression, nightly jobs | P4 | CI complete |
| P5-08 | Infra: provisioning scripts, Nginx/systemd templates, deploy pipeline, staging | P0 | Reproducible deploy |
**Gate:** [ACCEPTANCE_CRITERIA.md](ACCEPTANCE_CRITERIA.md) release gate §10.

## Phase 6 — Launch & Stabilisation (≈ 5 days + 2 weeks monitoring)

| ID | Task | Deps | Output |
|----|------|------|--------|
| P6-01 | Content migration/entry by owner; seed real profile, taxonomy | P5 | Real content |
| P6-02 | Staging UAT with owner; fix list | P6-01 | Sign-off |
| P6-03 | DNS, TLS, Cloudflare, production deploy, smoke tests | P5-08 | Live |
| P6-04 | Search Console/Bing, sitemap submission, social previews | P6-03 | Indexing started |
| P6-05 | Backup restore drill, monitoring/alerts verification | P6-03 | Drill recorded |
| P6-06 | Hypercare (2 weeks): CWV, errors, analytics sanity | P6-03 | Stabilised |

## Cross-Phase Dependency Notes

- Editor (P2-01..05) is on the critical path; start immediately after P1-05 (media picker dependency) — schema/validator (P2-01) may begin in P1.
- Frontend work can proceed against mocked API once [API_SPECIFICATION.md](API_SPECIFICATION.md) is frozen (contract-first with MSW fixtures).
- Analytics tracker (P4-05) requires finished public layout.
- Telegram preference model (P1-08 stubs) is needed by P2-07 (publish notifications).
- Total ≈ 68 ideal days (~14 calendar weeks solo; ~8–9 with two developers).

## Parallelisation Suggestions

| Stream A (backend/admin) | Stream B (frontend/design) |
|--------------------------|----------------------------|
| P1, P2-01..09 | P0-05, P2-10..12 after contract freeze |
| P3 admin + API | P3 public pages |
| P4-01..08 | P4-03/09 frontend parts |
| P5-02/03/08 | P5-04/05/06 |
