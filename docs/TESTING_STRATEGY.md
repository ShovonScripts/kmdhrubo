# Testing Strategy

**Purpose:** Define test layers, tools, scope per module, E2E scenarios and acceptance gates.
**Related:** [ACCEPTANCE_CRITERIA.md](ACCEPTANCE_CRITERIA.md), [DEVELOPMENT_GUIDELINES.md](DEVELOPMENT_GUIDELINES.md), [CODING_STANDARDS.md](CODING_STANDARDS.md)

## 1. Pyramid & Tooling

```mermaid
flowchart TB
  E2E[E2E - Playwright - ~25 critical flows]
  INT[Integration/API/Feature - Pest + Vitest/RTL - hundreds]
  UNIT[Unit - Pest + Vitest - thousands]
  STATIC[Static analysis & lint - PHPStan/Larastan, Pint, ESLint, tsc, Prettier]
  UNIT --> INT --> E2E
  STATIC -.-> UNIT
```

| Layer | Backend | Frontend |
|-------|---------|----------|
| Static | Laravel Pint, Larastan level 6+ | ESLint (next/core-web-vitals, jsx-a11y), `tsc --noEmit`, Prettier |
| Unit | Pest | Vitest |
| Component | Livewire/Filament testing helpers | React Testing Library + `@testing-library/user-event` |
| Integration/API | Pest feature tests with `RefreshDatabase` (MySQL service in CI, not SQLite, to catch FULLTEXT/JSON behaviour) | MSW (mock API) for page rendering tests |
| E2E | Playwright against docker-compose stack (Laravel + MySQL + Redis + Next) with seeded data | same |
| Accessibility | — | `@axe-core/playwright`, `jest-axe`, manual screen-reader checklist |
| Visual | — | Playwright screenshots per theme/viewport (baseline in repo, 0.2 % threshold) |
| Performance | k6, Laravel query-count assertions | Lighthouse CI |
| Security | `composer audit`, Larastan, custom hostile-payload suites | `npm audit`, ESLint security rules, CSP report review |

## 2. Backend Tests

### Unit
Slug generation & collisions; reading time; `TiptapDocumentValidator` (valid/invalid/hostile fixtures); `HtmlRenderer` output; `MediaReferenceExtractor`; YouTube URL parser; reserved slugs; analytics `VisitorHasher` (same day stable, next day different), `BotDetector`, `ReferrerClassifier`, `UtmParser`; Telegram `MessageFormatter` (escaping, truncation), `Throttler`; redirect chain collapse; DOI validator; status transition guard.

### Feature / API
For **each** endpoint in [API_SPECIFICATION.md](API_SPECIFICATION.md): 200 shape (JSON structure assertion against schema), 404 for draft/scheduled/archived/trashed, filters, sorting, pagination meta, caching headers, validation errors (422 envelope), rate limits (429 + `Retry-After`), CORS headers, no unpublished leakage in related/prev/next/search/sitemap/feed.
Contact: valid submit persists, queues notifications, honeypot/time-trap/Turnstile failures, rate limit. Newsletter: double opt-in, enumeration safety, expiry.
Collect: always 202; bot dropped; DB has no IP-like strings (regex scan of inserted rows); session continuation within 30 min; UTM parse.

### Authentication & Authorization
Login throttle/lockout, 2FA enforcement, session invalidation, password reset; **policy matrix test** generated from [USER_ROLES_AND_PERMISSIONS.md](USER_ROLES_AND_PERMISSIONS.md) (role × resource × action expectations); Author cannot publish/edit others; Analyst limited to analytics; Sanctum ability checks for preview; `/admin-api` forbidden without permission.

### Database
Migrations run fresh and rollback; constraint tests (unique slug, CHECK enum, FK behaviour: media deletion blocked while used, SET NULL on category delete); soft-delete scopes; seeders idempotent; query-count budgets on list endpoints (`assertQueryCount`).

### Notifications
`Http::fake` for Telegram (see [TELEGRAM_NOTIFICATION_SYSTEM.md](TELEGRAM_NOTIFICATION_SYSTEM.md) §9); preferences, quiet hours, throttle; failure doesn't break contact submit; history rows.

### Analytics
Rollup correctness vs fixtures (idempotent re-run), retention purge boundaries, dashboard API authorisation & shape, realtime window, comparison periods.

### Jobs/Scheduler
`content:publish-due` publishes exactly the due items once (concurrency lock), unpublish removal from search, revalidation job signs requests correctly (HMAC test vector), media variant generation (Imagick/GD matrix in CI).

## 3. Frontend Tests

| Area | Tests |
|------|-------|
| Components | Cards, pagination, filters (URL sync), share bar (copy), video facade (no iframe before click, nocookie domain after), contact form (validation, error focus, success), theme toggle (cycle, aria), lightbox (focus trap, keys), TOC |
| RichTextRenderer | Fixture docs → DOM snapshot: every node/mark; unknown node skipped; links `rel`; images use correct variants; **parity** with PHP renderer via shared fixtures in `tests/fixtures/richtext/*.json` with expected normalised HTML structure |
| Page rendering | Each route with MSW data: metadata (title, canonical, OG, JSON-LD parsed & validated), 404 handling, empty states, external-mode talk shows excluded/linked correctly |
| Theme | next-themes persistence, `system` emulation, no-flash assertion, contrast tests of tokens (script computes WCAG ratios from CSS variables and fails < thresholds) |
| Responsive | Playwright viewports 320, 375, 768, 1024, 1440: no horizontal overflow, nav behaviour, image sizes |
| Accessibility | axe on all page types in both themes; keyboard-only flows (menu, lightbox, forms); reduced motion |
| SEO | Snapshot of `sitemap.xml`, `robots.txt`, RSS validity (XML parse + schema), structured data type checks |

## 4. End-to-End Scenarios (Playwright)

| # | Scenario | Key assertions |
|---|----------|----------------|
| E1 | Admin login (+2FA with test TOTP) | Redirect to dashboard; wrong password throttled |
| E2 | Create article (title, body, categories, tags, featured image) | Saved as draft; not visible publicly |
| E3 | Edit article (rich formatting, table, link) | Revision created; JSON valid |
| E4 | Publish article | Public page 200 within 10 s (revalidation), in sitemap/search/RSS, Telegram log `article_published` |
| E5 | Schedule article (+2 min) | Not public before; public after scheduler tick (time travel / run command) |
| E6 | Upload image via editor | Variants generated, alt required prompt, image renders with `srcset` |
| E7 | Embed YouTube video in article | Facade renders; click loads nocookie iframe; JSON node valid |
| E8 | Create talk show — embed mode | Detail page shows player; sitemap includes |
| E9 | Create talk show — external mode | Card links to external URL (`target=_blank rel`), no internal page (404), excluded from sitemap |
| E10 | Add external publication | Row links to original URL; click recorded as outbound event |
| E11 | Submit contact form | Success state; DB row; admin email + Telegram log (faked) |
| E12 | Receive Telegram notification | `notification_logs` status `sent`, payload sanitised, failure scenario retries |
| E13 | Autosave & recovery | Type, kill tab, reopen → recovery prompt restores |
| E14 | Theme toggle persistence | Dark chosen → reload keeps dark; no flash |
| E15 | Global search | Finds new post; unpublished not found; type filter works |
| E16 | Gallery lightbox | Keyboard nav, ESC, focus return |
| E17 | Analytics collection | Visit page → pageview in realtime endpoint → dashboard shows after rollup |
| E18 | Redirect on slug change | Old URL 301 → new |
| E19 | RBAC | Author cannot publish; Analyst cannot edit content |
| E20 | Newsletter double opt-in (if enabled) | Pending → confirm → confirmed; unsubscribe |

## 5. CI Pipeline

```mermaid
flowchart LR
  PR[Pull request] --> L[Lint & static]
  L --> U[Unit tests]
  U --> F[Feature/API tests - MySQL+Redis services]
  F --> B[Build Next.js]
  B --> C[Component/page tests]
  C --> E[E2E smoke subset]
  E --> LH[Lighthouse CI + bundle budgets]
  LH --> M[Merge]
  M --> N[Nightly: full E2E, visual, k6 smoke, dependency audit]
```
GitHub Actions (or equivalent): matrix PHP 8.3 (+8.4 allow-failure), Node LTS; caching Composer/npm; artifacts: Playwright traces, coverage.

## 6. Test Data & Environments

Factories for every model with states (`published`, `scheduled`, `external`, `withImages`); fixture images tiny and licensed CC0; deterministic time with `Carbon::setTestNow`; seeded demo dataset for E2E (`E2eSeeder`); fake storage disk; Telegram/Turnstile/GeoIP faked (Turnstile test keys in E2E).

## 7. Coverage & Quality Gates

Backend ≥ 80 % lines on `app/Actions`, `app/Services`, `app/Policies`; frontend ≥ 70 % on `components/`, `lib/`; **no merge** with failing E2E smoke, axe critical/serious violations, Larastan errors, high-severity audit findings, or Lighthouse budget failures.

## 8. Acceptance Criteria Linkage

Each AC-xxx in [ACCEPTANCE_CRITERIA.md](ACCEPTANCE_CRITERIA.md) lists the test IDs (Pest test name / Playwright scenario E#) that verify it.

## 9. Manual QA Checklist (pre-launch)

Cross-browser (Safari iOS, Chrome Android, Firefox, Edge); screen reader pass (VoiceOver + NVDA) on article, gallery, contact; print stylesheet for article; RSS in a reader; social share previews; slow-network/offline behaviour; email deliverability (SPF/DKIM/DMARC) for contact & newsletter; restore-from-backup drill.
