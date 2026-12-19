# Project Scope

**Purpose:** Establish the boundary of the delivery: what is in, what is deferred, what is excluded.
**Related:** [FUNCTIONAL_REQUIREMENTS.md](FUNCTIONAL_REQUIREMENTS.md), [PROJECT_ROADMAP.md](PROJECT_ROADMAP.md)

## 1. In Scope — MVP

| Area | Included |
|------|----------|
| Public site | Home, About, Blog (list/detail/category/tag), Talk shows, Publications, Research, Photography, Achievements, Contact, Search, Static pages, 404, RSS, sitemap, robots |
| Editor | Tiptap custom editor with the full feature list in [RICH_TEXT_EDITOR_SPECIFICATION.md](RICH_TEXT_EDITOR_SPECIFICATION.md) |
| CMS | All 30 modules in [ADMIN_CMS_SPECIFICATION.md](ADMIN_CMS_SPECIFICATION.md) (some at minimal depth, see phase map) |
| Analytics | First-party cookieless analytics + admin dashboard |
| Notifications | Telegram bot with admin-configurable events |
| Theme | Light/Dark/System with persistence |
| Security | RBAC, rate limits, upload validation, activity logs |
| Ops | VPS deploy, backups, monitoring basics |

## 2. In Scope — Optional Within Project (flagged)

| Feature | Status |
|---------|--------|
| Newsletter subscription | **[MVP-optional]** toggle in Global Settings; double opt-in; collection only (no bulk sender) |
| Social sharing buttons | [MVP] link-based (no third-party scripts) |
| Related articles | [MVP] tag/category similarity |

## 3. Deferred — Future Enhancements

| Feature | Notes |
|---------|-------|
| Comments | Disabled in v1 (ASM-04). Schema hook reserved; Telegram event exists but inactive |
| Newsletter sending / campaigns | Integrate Resend/Postmark/Mailcoach later |
| Meilisearch/Typesense search | Upgrade path from MySQL FULLTEXT |
| Multilingual (Bengali) | Explicitly **out of scope**; no i18n scaffolding beyond UTF-8 correctness |
| Member accounts / paywall | Out |
| Podcast/audio module | Future |
| Public API tokens for third parties | Future |
| Real-time collaborative editing | Future |
| A/B testing | Future |

## 4. Out of Scope

- Native mobile apps
- E-commerce
- Multi-tenant hosting
- Colorful theme variants
- Copying full external articles into the platform without permission

## 5. Deliverable Boundary for This Phase

This documentation phase delivers **Markdown only**. No migrations, controllers, components or dummy files are produced until implementation starts per [DEVELOPMENT_PHASES.md](DEVELOPMENT_PHASES.md).
