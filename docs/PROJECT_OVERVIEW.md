# Project Overview

**Purpose:** Define the vision, audience, identity model and success measures of the KM Dhrubo platform.
**Related:** [PROJECT_SCOPE.md](PROJECT_SCOPE.md), [CONTENT_MODEL.md](CONTENT_MODEL.md)

## 1. Vision

A single, authoritative digital home for **KM Dhrubo** — journalist, researcher, author, international student, academic contributor, writer, talk-show host and photographer — that unifies original writing, external publications, media appearances, research outputs, photography and achievements under one credible, searchable, editorial-grade identity.

It is a **publishing platform**, not a brochure site: the owner must be able to publish, schedule, curate and measure everything without code changes.

## 2. Professional Identities (Facets)

| Facet | Primary content types | Public section |
|-------|----------------------|----------------|
| Journalist | Publications (external), Posts | `/publications`, `/blog` |
| Writer / Author | Posts, Selected works | `/blog`, home "Selected works" |
| Researcher / Academic | Research projects, files, DOI links | `/research` |
| Talk show host | Talk shows & appearances | `/talk-shows` |
| Photographer | Albums, Photos | `/photography` |
| International student | Education, scholarships | `/about`, `/achievements` |

Facets are modelled as **profile designations** (ordered list on the profile) and as **categories/sections**, so homepage emphasis can change without schema changes.

## 3. Audience

1. **Editors, producers and event organisers** evaluating credibility (want publications, appearances, contact).
2. **Academics and admissions/scholarship committees** (want CV, research, education).
3. **Readers** of articles (want clean reading experience, RSS, sharing).
4. **Search engines and social crawlers** (want structured data and metadata).
5. **The owner** (single primary administrator; needs fast, low-friction authoring and insight).

## 4. Brand & Experience Principles

- Monochrome editorial identity (see [UI_UX_DESIGN_SYSTEM.md](UI_UX_DESIGN_SYSTEM.md)).
- Typography-led, whitespace-rich, no decoration for its own sake.
- English only on the public site.
- Fast, accessible, mobile-first.
- Privacy-respecting analytics; no invasive tracking.

## 5. High-Level Architecture

```mermaid
flowchart TB
  subgraph Public
    NX[Next.js App Router<br/>SSR/ISR]
  end
  subgraph Backend
    API[Laravel 12 REST API]
    ADM[Filament Admin]
    Q[Queue workers]
    SCH[Scheduler]
  end
  DB[(MySQL)]
  RD[(Redis)]
  ST[(Object storage)]
  TG[Telegram]
  NX --> API
  ADM --> DB
  API --> DB
  API --> RD
  API --> ST
  Q --> TG
  Q --> RD
  SCH --> Q
```

## 6. Success Criteria

| Area | Measure |
|------|---------|
| Authoring | Owner publishes an article with images and a YouTube embed in under 10 minutes without developer help |
| Performance | Lighthouse mobile ≥ 90 Performance, ≥ 95 SEO/Accessibility/Best Practices on key pages |
| SEO | Person + Article structured data validates; all content pages in sitemap; no duplicate canonicals |
| Reliability | Scheduled posts publish within 60 s of their time |
| Privacy | No raw IPs persisted in analytics; configurable retention enforced |
| Maintainability | Every content type documented in [CONTENT_MODEL.md](CONTENT_MODEL.md); CI green on tests |

## 7. Constraints

- Stack fixed by brief (Laravel 12, Filament, Next.js App Router, Tiptap, MySQL, Redis).
- Single VPS deployment.
- Single primary editor; architecture still supports multiple roles.
- No Bengali localization (public site is English only).

## 8. Glossary

| Term | Meaning |
|------|---------|
| Post | Original article authored on the platform |
| Publication | Catalogue entry pointing to an article on an external outlet |
| Talk show | Media appearance entry (embedded or external) |
| Section | Reorderable homepage block managed in CMS |
| Document JSON | Tiptap/ProseMirror JSON document |
