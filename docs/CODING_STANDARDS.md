# Coding Standards

**Purpose:** Concrete conventions for PHP/Laravel, TypeScript/React, SQL, API and tests.
**Related:** [DEVELOPMENT_GUIDELINES.md](DEVELOPMENT_GUIDELINES.md), [BACKEND_ARCHITECTURE.md](BACKEND_ARCHITECTURE.md), [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md)

## 1. PHP / Laravel

| Topic | Standard |
|-------|----------|
| Style | PSR-12 via **Laravel Pint** (preset `laravel`), enforced in CI |
| Types | `declare(strict_types=1);` in all new files; typed properties, params, returns; no `mixed` unless justified |
| Static analysis | Larastan level 6 (target 8 for `Actions`, `Services`) |
| Naming | Classes `StudlyCase`; methods `camelCase`; DB columns/tables `snake_case`, plural tables; pivots alphabetical singular (`post_tag`) except specified names; enums `StudlyCase` with `PascalCase`/`snake` backed values (`ContentStatus::Published = 'published'`) |
| Controllers | Thin, single responsibility, invokable or resourceful; no business logic; return API Resources |
| Actions | One public `handle()`/`__invoke()`; constructor-injected deps; transactional (`DB::transaction`) where multi-write; return DTO/model; throw domain exceptions |
| Validation | Form Request classes only; rules arrays with `Rule::enum`, `Rule::exists` scoped; custom rules in `app/Rules` |
| Models | `$fillable` explicit (never `$guarded=[]`); casts; scopes (`published()`, `featured()`); relations typed; `Model::shouldBeStrict()` in non-prod; morph map registered |
| Queries | Eager load; no queries in loops; no raw SQL without bindings; use `chunkById` for batches |
| Time | `now()`/Carbon, UTC storage; never `date()`; tests use `Carbon::setTestNow` |
| Config | Access via `config()`, never `env()` outside config files |
| Errors | Domain exceptions extend `DomainException`; never swallow exceptions silently; log with context |
| Jobs | Idempotent, `$tries`, `$backoff`, `$timeout`, `failed()`; serialise IDs not models where large |
| Events | Past-tense names (`ContentPublished`); listeners queued when slow |
| Filament | Resource classes organised by schema/table/pages in separate classes (Filament 4 structure); no business logic in resources — call Actions; translations not required (English) but use `->label()` explicit; policies enforced |
| Comments/Docblocks | Explain *why*; PHPDoc only for generics/array shapes |
| Security | No `DB::raw` with user input; `e()`/Blade escaping; `Str::of` sanitisation via Purifier for rich HTML |

## 2. TypeScript / React / Next.js

| Topic | Standard |
|-------|----------|
| TS config | `strict: true`, `noUncheckedIndexedAccess`, `exactOptionalPropertyTypes` (if practical), path alias `@/` |
| Lint/format | ESLint (`next/core-web-vitals`, `jsx-a11y`, `@typescript-eslint/recommended-type-checked`), Prettier (single quotes, semi, 100 cols) |
| Components | Function components; one component per file; `PascalCase.tsx`; props typed via `type Props`; default to **Server Components**; add `'use client'` only when needed and keep client islands small |
| Hooks | `useX` naming; no data fetching in `useEffect` for page data |
| State | URL state for filters; local state for UI; no global store |
| Data | Via `lib/api` with zod schemas; no `any`; API types inferred from zod |
| Styling | Tailwind utilities with token-based classes (`bg-bg`, `text-fg-muted`); **no hard-coded hex or Tailwind palette colours** (`gray-500`) — lint rule `no-restricted-syntax` / Tailwind plugin config forbids; no inline styles except dynamic aspect ratios |
| Accessibility | Semantic elements first; ARIA only to fill gaps; interactive elements are `<button>`/`<a>`; label every control |
| Images | Always `ResponsiveImage`; never raw `<img>` for content except in renderer through that component |
| Links | Internal via `next/link`; external `rel="noopener noreferrer"` helper `ExternalLink` |
| Env | Access only through `lib/env.ts` |
| Files | `kebab-case` for non-component files; tests colocated `*.test.tsx` or `tests/` |
| Imports | Absolute alias; no circular deps (eslint-plugin-import) |
| Performance | Avoid large client deps; use dynamic import; memoise only when profiled |
| Dangerous APIs | `dangerouslySetInnerHTML` banned except `JsonLd` component (lint exception, tested) |

## 3. JavaScript for Admin Editor & Dashboard (Vite)

TypeScript preferred; ES modules; bundle entries: `editor.ts`, `analytics-dashboard.tsx`; no jQuery; follow same ESLint config; Alpine components thin, logic in TS modules.

## 4. SQL / Migrations

- One migration per concern; descriptive names (`create_posts_table`, `add_review_flag_to_posts_table`).
- Foreign keys via `foreignId()->constrained()->restrictOnDelete()` explicitly choosing on-delete behaviour.
- Add indexes in same migration as columns; check index length (`utf8mb4` 191 for indexed varchar).
- Backward-compatible changes only (expand/contract); destructive changes need a documented two-step plan.
- `down()` implemented where feasible.

## 5. API Conventions

`kebab-case` URLs, plural nouns, `snake_case` JSON, ISO dates, envelope per [API_SPECIFICATION.md](API_SPECIFICATION.md), never leak internals (`deleted_at`, `*_html` raw unless specified), consistent pagination, error codes per [API_ERROR_HANDLING.md](API_ERROR_HANDLING.md). Changing a public field = update spec + tests.

## 6. Testing Conventions

- Pest: `it('publishes a scheduled post when due')`; arrange/act/assert; factories over manual inserts; one behaviour per test; datasets for tables.
- Vitest/RTL: query by role/label; avoid implementation details; no snapshot of whole pages (snapshot narrow structures only).
- Playwright: use test ids sparingly (`data-testid`) after role locators; each scenario independent with seeded data; traces on failure.
- Test names reference IDs where relevant: `AC-POST-03`.

## 7. Git & Docs Style

Conventional commits; PR title = squash commit; Markdown docs: ATX headings, tables for specs, Mermaid for diagrams, wrapped at natural boundaries, relative links.

## 8. Naming Dictionary (canonical terms)

| Term | Use | Avoid |
|------|-----|-------|
| Post | Original article entity (admin label "Articles") | blog_post, article (in code) |
| Publication | External catalogue entry | press, clipping |
| Talk show | Appearance entity (`talk_show`) | interview (as type), media_appearance |
| Research item | `research_projects` rows of any type | paper (as table) |
| Section | Homepage block | widget (reserved for admin dashboard) |
| Media | Uploaded asset | file, attachment (except `research_files`) |
| Status | content lifecycle enum | state |

## 9. Quality Gates (automated)

Pint, Larastan, ESLint, `tsc`, Prettier check, unit/feature tests, markdown link check, secret scan (gitleaks), dependency audit — all in CI per [TESTING_STRATEGY.md](TESTING_STRATEGY.md) §5.
