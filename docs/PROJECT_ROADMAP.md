# Project Roadmap

**Purpose:** Milestones, timeline, risk register and post-launch roadmap.
**Related:** [DEVELOPMENT_PHASES.md](DEVELOPMENT_PHASES.md), [PROJECT_SCOPE.md](PROJECT_SCOPE.md), [ASSUMPTIONS_AND_DECISIONS.md](ASSUMPTIONS_AND_DECISIONS.md)

## 1. Milestones

| Milestone | Phase | Exit criteria | Target (week from start, solo) |
|-----------|-------|---------------|-------------------------------|
| M0 Documentation baseline | — | This package approved | Week 0 |
| M1 Foundations | P0 | CI + theme + hosts working | W1 |
| M2 Admin core | P1 | Users, RBAC, settings, media, taxonomy, profile | W3 |
| M3 Editorial MVP | P2 | Publish article from custom editor to public site, SEO outputs | W6 |
| M4 Full content | P3 | All content modules live (admin + public) | W9 |
| M5 Engagement & insight | P4 | Contact, search, Telegram, analytics dashboard | W12 |
| M6 Release candidate | P5 | Security/perf/a11y/SEO gates met; E2E green | W14 |
| M7 Launch | P6 | Production live, indexed | W15 |
| M8 Hypercare complete | P6 | 2 weeks stable | W17 |

```mermaid
gantt
  dateFormat  YYYY-MM-DD
  title Indicative timeline (solo, weeks)
  section Build
  P0 Foundation           :p0, 2026-01-05, 5d
  P1 Core & Admin shell   :p1, after p0, 10d
  P2 Editorial & Public   :p2, after p1, 16d
  P3 Content modules      :p3, after p2, 14d
  P4 Engagement & Insight :p4, after p3, 14d
  P5 Ops & Hardening      :p5, after p4, 10d
  section Release
  P6 Launch               :p6, after p5, 5d
  Hypercare               :h, after p6, 14d
```
(Dates illustrative; set real start date when work begins.)

## 2. MVP Cut Lines (if time-constrained)

| Priority | Keep | Defer first |
|----------|------|-------------|
| Must | Editor, posts, pages, home, about, blog, SEO, talk shows, publications, contact, theme, security basics, backups | — |
| Should | Research, photography, achievements, search, Telegram, analytics | Realtime panel polish, world map, BibTeX UI |
| Could | Newsletter, link checker, TOC, find/replace advanced, revision diff polish | All of these first |

## 3. Risk Register

| ID | Risk | Likelihood | Impact | Mitigation | Owner |
|----|------|:--:|:--:|------------|-------|
| R1 | Filament 4 + custom Tiptap field integration complexity (Livewire sync, large JSON) | M | H | Spike early (P2-02/05); debounce sync; keep editor module framework-agnostic; fallback to Filament Rich Editor-compatible wrapper | Backend lead |
| R2 | Renderer drift between PHP and React | M | H | Shared JSON Schema + fixture parity tests in CI | Both |
| R3 | Package version incompatibilities (Laravel 12/Filament/Next/Tailwind 4/React) | M | M | ADR-014 verification step; pin; renovate | Lead |
| R4 | Recharts inside Filament admin (React island) adds build complexity | M | M | Isolated Vite entry; fallback Chart.js native widgets for MVP charts | Frontend |
| R5 | Privacy/legal interpretation of analytics (ASM-09) | M | M | Cookieless default, legal review, kill-switch setting | Owner |
| R6 | MySQL FULLTEXT relevance weaker than dedicated search | M | L | Title boosting, synonyms table later, Meilisearch upgrade path | Backend |
| R7 | Single VPS failure/downtime | L | H | Backups + documented DR (RTO 4 h), CDN stale serving, monitoring | Ops |
| R8 | Media storage growth (photography originals) | M | M | S3/R2 offload plan, quotas, variant limits | Ops |
| R9 | Scope creep from "everything in one platform" | H | M | MVP cut lines; phase gates; ADR process | PM |
| R10 | Copyright issues with publications/talk show thumbnails | M | M | Link-out only, description ≤ 300 chars, owner-provided thumbnails/credits | Owner |
| R11 | Spam/abuse on contact/newsletter | M | L | Turnstile, honeypot, rate limits, spam score | Backend |
| R12 | SEO regression from ISR/revalidation bugs | M | M | Revalidation tests, monitoring of stale content, tag taxonomy doc | Frontend |
| R13 | Telegram API outage or token leak | L | M | Async fail-safe, redaction, revoke runbook | Backend |
| R14 | Cross-subdomain cookie/CORS misconfiguration | M | H | Host-only cookies, stateless public API, tests, ADR-002 | Backend |
| R15 | Accessibility regressions in custom editor/lightbox | M | M | axe in CI, manual SR pass | Frontend |

## 4. Dependencies (external)

Domain & DNS, VPS, Cloudflare account (Turnstile, CDN), MaxMind account (GeoLite2), Telegram account (BotFather), mail provider (SMTP + DNS records), offsite storage for backups, Google Search Console/Bing accounts, owner-provided content (bio, images, publication list, research PDFs).

## 5. Post-Launch Roadmap (Future Enhancements)

| Horizon | Item |
|---------|------|
| +1–2 months (V1.1) | Review-request workflow for authors; JSON Feed; inline link suggestions; world map choropleth; research "Cite this" polish; publication link health dashboard; Search Console API widget |
| +3–6 months | Newsletter sending (provider integration), Meilisearch, comments with moderation (ADR-015 revisit), footnotes/gallery nodes, podcast/audio module |
| +6–12 months | Multi-author support, collaborative editing, webhooks/public API tokens, ClickHouse analytics, A/B tests |
| Out of scope | Bengali localization (explicitly excluded), e-commerce, member accounts |

## 6. Success Metrics (first 90 days)

Lighthouse/CWV targets held; ≥ 95 % of pages indexed; zero security incidents; publishing time per article ≤ 10 min; contact response pipeline working (100 % messages notified); analytics uptime ≥ 99 %; owner satisfaction (UAT sign-off, no P1 defects open).
