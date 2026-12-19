# KM Dhrubo Digital Platform — Documentation Index

**Purpose:** Entry point to the implementation-ready documentation package for the KM Dhrubo personal-branding, journalism, research and publishing platform.

**Status:** Documentation phase. No application code exists yet. Project directory was inspected and found empty (greenfield).

**Document version:** 1.0.0 (see [CHANGELOG.md](CHANGELOG.md))

---

## 1. System in One Paragraph

A Laravel 12 headless CMS (REST API at `api.kmdhrubo.com`, Filament admin at `admin.kmdhrubo.com`) feeds a Next.js App Router public site at `kmdhrubo.com`. Content is authored in a Tiptap editor that stores **ProseMirror JSON as the source of truth**. A first-party, privacy-minimising analytics system and a Telegram notification service run on the same Laravel backend. The visual identity is strictly monochrome (black/white/gray) with Light and Dark modes. The public site is English-only.

```mermaid
flowchart LR
  V[Visitor browser] -->|HTTPS| N[kmdhrubo.com<br/>Next.js]
  N -->|REST /api/v1| L[api.kmdhrubo.com<br/>Laravel API]
  V -->|beacon /collect| L
  A[Admin KM Dhrubo] -->|HTTPS| F[admin.kmdhrubo.com<br/>Filament]
  F --> L
  L --> M[(MySQL 8)]
  L --> R[(Redis)]
  L --> S[(S3 / local disk)]
  L -->|queue| T[Telegram Bot API]
  L -->|revalidate webhook| N
```

## 2. Recommended Reading Order

| # | Document | Why read it |
|---|----------|-------------|
| 1 | [PROJECT_OVERVIEW.md](PROJECT_OVERVIEW.md) | Vision, audience, success criteria |
| 2 | [PROJECT_SCOPE.md](PROJECT_SCOPE.md) | What is in / out / future |
| 3 | [ASSUMPTIONS_AND_DECISIONS.md](ASSUMPTIONS_AND_DECISIONS.md) | **Binding decisions (ADRs) and assumptions** |
| 4 | [FUNCTIONAL_REQUIREMENTS.md](FUNCTIONAL_REQUIREMENTS.md) | Numbered requirements (FR-xxx) |
| 5 | [NON_FUNCTIONAL_REQUIREMENTS.md](NON_FUNCTIONAL_REQUIREMENTS.md) | Quality attributes (NFR-xxx) |
| 6 | [USER_ROLES_AND_PERMISSIONS.md](USER_ROLES_AND_PERMISSIONS.md) | RBAC matrix |
| 7 | [CONTENT_MODEL.md](CONTENT_MODEL.md) | Content types and relations |
| 8 | [CONTENT_WORKFLOW.md](CONTENT_WORKFLOW.md) | Draft → scheduled → published lifecycle |
| 9 | [PUBLIC_WEBSITE_SPECIFICATION.md](PUBLIC_WEBSITE_SPECIFICATION.md) | Pages and modules |
| 10 | [ADMIN_CMS_SPECIFICATION.md](ADMIN_CMS_SPECIFICATION.md) | 30 admin modules |
| 11 | [UI_UX_DESIGN_SYSTEM.md](UI_UX_DESIGN_SYSTEM.md) | Typography, tokens, components |
| 12 | [THEME_SYSTEM.md](THEME_SYSTEM.md) | Light/Dark implementation |
| 13 | [BACKEND_ARCHITECTURE.md](BACKEND_ARCHITECTURE.md) | Laravel structure |
| 14 | [DATABASE_DESIGN.md](DATABASE_DESIGN.md) / [DATABASE_ER_DIAGRAM.md](DATABASE_ER_DIAGRAM.md) | Schema |
| 15 | [API_SPECIFICATION.md](API_SPECIFICATION.md) / [API_ERROR_HANDLING.md](API_ERROR_HANDLING.md) | REST contract |
| 16 | [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md) | Next.js structure |
| 17 | [RICH_TEXT_EDITOR_SPECIFICATION.md](RICH_TEXT_EDITOR_SPECIFICATION.md) | Tiptap architecture |
| 18 | [MEDIA_LIBRARY_SPECIFICATION.md](MEDIA_LIBRARY_SPECIFICATION.md) | Media handling |
| 19 | [ANALYTICS_SYSTEM.md](ANALYTICS_SYSTEM.md) | First-party analytics |
| 20 | [TELEGRAM_NOTIFICATION_SYSTEM.md](TELEGRAM_NOTIFICATION_SYSTEM.md) | Notifications |
| 21 | [SEO_STRATEGY.md](SEO_STRATEGY.md) | SEO |
| 22 | [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md) | Security + checklist |
| 23 | [PERFORMANCE_REQUIREMENTS.md](PERFORMANCE_REQUIREMENTS.md) | Budgets and caching |
| 24 | [TESTING_STRATEGY.md](TESTING_STRATEGY.md) | Tests |
| 25 | [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md), [ENVIRONMENT_CONFIGURATION.md](ENVIRONMENT_CONFIGURATION.md), [BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md) | Operations |
| 26 | [DEVELOPMENT_GUIDELINES.md](DEVELOPMENT_GUIDELINES.md), [CODING_STANDARDS.md](CODING_STANDARDS.md) | Working rules |
| 27 | [PROJECT_ROADMAP.md](PROJECT_ROADMAP.md), [DEVELOPMENT_PHASES.md](DEVELOPMENT_PHASES.md), [ACCEPTANCE_CRITERIA.md](ACCEPTANCE_CRITERIA.md) | Plan |

## 3. Documentation Conventions

- **Requirement IDs:** `FR-` functional, `NFR-` non-functional, `SEC-` security, `AC-` acceptance, `ADR-` decision.
- **Priority tags:** **[MVP]** required for first launch, **[V1.1]** soon after, **[FUTURE]** optional enhancement.
- **Assumptions** are labelled `ASM-nn` and listed in [ASSUMPTIONS_AND_DECISIONS.md](ASSUMPTIONS_AND_DECISIONS.md). If a file conflicts with that document, that document wins.
- **Naming canon:** domains `kmdhrubo.com`, `api.kmdhrubo.com`, `admin.kmdhrubo.com`; API base `https://api.kmdhrubo.com/api/v1`; content status enum `draft | scheduled | published | archived`; IDs are `BIGINT UNSIGNED` internally and exposed publicly by **slug** (content) or **ULID** (non-slug resources).

## 4. Guidance for AI Coding Agents

1. Read ASSUMPTIONS_AND_DECISIONS first; never silently override an ADR.
2. Implement in the order given in [DEVELOPMENT_PHASES.md](DEVELOPMENT_PHASES.md).
3. Package versions in these docs are **baselines**; confirm against official docs at install time (see ADR-014) and record the final versions in CHANGELOG.
4. Do not store rendered HTML as the source of truth for rich text (ADR-005).
5. Never collect raw IPs in analytics storage (ADR-008).
