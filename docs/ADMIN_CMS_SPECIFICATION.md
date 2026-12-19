# Admin CMS Specification (Laravel + Filament)

**Purpose:** Specify the 30 admin modules as Filament Resources, Pages, Widgets, Actions and custom components.
**Related:** [BACKEND_ARCHITECTURE.md](BACKEND_ARCHITECTURE.md), [USER_ROLES_AND_PERMISSIONS.md](USER_ROLES_AND_PERMISSIONS.md), [RICH_TEXT_EDITOR_SPECIFICATION.md](RICH_TEXT_EDITOR_SPECIFICATION.md)

## 1. Panel Configuration

| Item | Value |
|------|-------|
| Panel ID | `admin`, path `/`, domain `admin.kmdhrubo.com` |
| Auth | Session guard `web`, login page customised, TOTP 2FA, rate-limited login |
| Theme | Custom Filament theme CSS (monochrome tokens, Newsreader headings / Inter UI); dark mode enabled with system default |
| Navigation groups | **Content**, **Media**, **Profile**, **Site**, **Engagement**, **Insights**, **System** |
| Global search | Enabled for Posts, Talk shows, Publications, Research, Pages, Contacts |
| Notifications | Filament database notifications bell (queue failures, new contacts) |
| Custom form components | `TiptapEditor`, `MediaPicker`, `SeoFields`, `YoutubeUrlInput`, `SlugInput` |

## 2. Module Map

| # | Module | Filament artefact | Nav group | Key features |
|---|--------|-------------------|-----------|--------------|
| 1 | Dashboard | `Dashboard` page + widgets | — | Stats overview (posts, drafts, scheduled, unread contacts, subscribers), "Today" analytics sparkline, recent activity, scheduled queue, system health summary, quick-create actions |
| 2 | Profile Management | `ProfileResource` (singleton page) | Profile | Name, headline, designations repeater, short bio, portrait, location, public email, interests/expertise tag inputs, CV upload, social links relation manager |
| 3 | Biography Management | Tab in Profile page using `TiptapEditor` | Profile | Long bio rich text with revisions |
| 4 | Education Management | `EducationResource` | Profile | Reorderable table, date range, logo, description |
| 5 | Experience Management | `ExperienceResource` | Profile | Type (journalism/academic/other), current toggle, reorder |
| 6 | Blog Management | `PostResource` filtered by type (Blog = Posts list) + `CategoryResource` scope=post | Content | Blog settings (posts per page, default author) live in Global Settings |
| 7 | Article Management | `PostResource` | Content | See §3 |
| 8 | Rich Text Editor | `TiptapEditor` custom field + `EditorSettings` page | Content | Toolbar presets, embed allowlist, autosave interval |
| 9 | Talk Show Management | `TalkShowResource` | Content | Mode switch (embed/external) with conditional fields, YouTube preview, guest/host repeaters |
| 10 | Publications Management | `PublicationResource` + `MediaOrganizationResource` | Content | Outlet logo, URL validation, link-check badge |
| 11 | Research Management | `ResearchProjectResource` + `ResearchFilesRelationManager` | Content | Type, DOI, citation, BibTeX, PDFs, keywords |
| 12 | Photography Management | `AlbumResource`, `PhotoResource` | Content | Bulk upload, drag-sort, EXIF extraction preview, location fields |
| 13 | Achievement Management | `AchievementResource` | Content | Type, issuer, date, attachments, timeline toggle |
| 14 | Pages Management | `PageResource` | Site | Static pages, Tiptap content, template select, reserved-slug guard |
| 15 | Homepage Section Management | `HomepageSectionResource` (reorderable) | Site | Type-driven form schema, manual item pickers, preview link |
| 16 | Category Management | `CategoryResource` | Content | Scope filter, parent (1 level), slug, description, color-free icon key |
| 17 | Tag Management | `TagResource` | Content | Merge action, usage counts |
| 18 | Media Library | `MediaLibraryPage` + `MediaResource` | Media | Grid/list, folders, upload, metadata, usage tracking, bulk delete, replace file |
| 19 | Navigation Management | `MenuResource` + `MenuItemsRelationManager` (nested reorder) | Site | Internal link picker, external, open-in-new-tab |
| 20 | Contact Messages | `ContactResource` | Engagement | Status workflow, notes, reply-by-mailto action, spam mark, CSV export |
| 21 | Newsletter Subscribers | `SubscriberResource` | Engagement | Status (pending/confirmed/unsubscribed), export, remove |
| 22 | Analytics Dashboard | `AnalyticsDashboardPage` (React/Recharts island) | Insights | See [ANALYTICS_SYSTEM.md](ANALYTICS_SYSTEM.md) |
| 23 | Telegram Notifications | `TelegramSettingsPage` + `NotificationLogResource` | System | Token status (masked), chat IDs, event toggles, quiet hours, test message, history, retry |
| 24 | SEO Management | `SeoSettingsPage`, `RedirectResource`, SEO fields on every resource | Site | Defaults, title templates, robots rules preview, sitemap preview, redirect CRUD, missing-meta audit widget |
| 25 | Global Settings | `GlobalSettingsPage` (tabs) | Site | General, Contact, Social, Features, Analytics, Privacy, Mail, Integrations |
| 26 | User Management | `UserResource` | System | Create/invite, activate/deactivate, force logout, 2FA reset (Super Admin) |
| 27 | Role & Permission Management | `RoleResource` | System | Permission matrix editor (Super Admin only) |
| 28 | Activity Logs | `ActivityLogResource` (read-only) | System | Filter by user/event/subject, diff viewer, export |
| 29 | System Health | `SystemHealthPage` | System | Spatie Health checks: DB, Redis, queue heartbeat, scheduler heartbeat, disk, cache, last backup age, failed jobs, SSL expiry, PHP/Node versions |
| 30 | Backup Management | `BackupPage` | System | List backups, run now (queued), download via signed URL (Super Admin), restore instructions |

## 3. Article (Post) Resource Detail

### Form layout (tabs)
1. **Content:** title, subtitle, slug (`SlugInput`, locks after first publish with explicit "change slug" confirm + auto-redirect), excerpt (textarea 300), `TiptapEditor` (full preset), featured image (`MediaPicker` + alt/caption/credit).
2. **Taxonomy:** categories (multi-select, primary radio), tags (create-on-the-fly).
3. **Publishing (sidebar):** status select (policy-gated), `published_at` datetime (timezone shown, default Asia/Dhaka — ASM per settings), featured toggle, author, reading time (auto/override), show ToC toggle, allow comments (disabled; shows "Comments disabled").
4. **SEO:** `SeoFields` — meta title (60), description (160), canonical override, OG title/desc/image, Twitter card type, robots (index/noindex), live SERP + social preview, character counters, checks (missing alt text, missing excerpt).
5. **Revisions:** table of autosaved/saved revisions with diff and restore.

### Table
Columns: thumbnail, title (+subtitle muted), status badge (monochrome: filled/outlined/striped styles, not colours), categories, author, published_at, views (30 d from analytics), updated_at. Filters: status, category, tag, author, featured, trashed, date range. Search: title/excerpt. Bulk actions: publish*, unpublish, feature, archive, delete, restore. Row actions: Preview (opens frontend Draft Mode), View live, Duplicate, Copy link.
(*bulk publish requires `post.publish`.)

### Actions
`PublishNowAction`, `ScheduleAction` (modal with datetime), `UnpublishAction`, `DuplicateAction`, `PreviewAction`, `RestoreRevisionAction`.

### Validation
Title required ≤ 180; slug unique among non-deleted `posts` and not in reserved list; content JSON validated by `TiptapDocumentValidator`; scheduled datetime must be future; publish requires title, slug, featured image alt (if image set), ≥1 category, non-empty content.

## 4. Homepage Section Management

`HomepageSectionResource` is a reorderable table (`->reorderable('sort_order')`). Form schema is selected by `type`:

| Type | Fields |
|------|--------|
| hero | headline, designations (from profile toggle), intro (short), CTA1/CTA2 label+link, portrait override |
| featured_posts | title, mode, limit, manual posts picker |
| latest_publications | title, limit |
| featured_talk_shows | title, mode, limit, manual picker |
| research_highlights | title, mode, limit |
| photo_highlights | title, source (featured/album), album picker, limit |
| achievements | title, limit, only featured toggle |
| selected_works | manual repeater: label, description, link, image (posts/publications/research/external) |
| contact_cta | heading, text, button label, link |
| newsletter | heading, text (hidden when feature off) |
| custom_richtext | Tiptap content |

Saving a section dispatches `RevalidateFrontend(tag: home)`.

## 5. Custom Components

| Component | Description |
|-----------|-------------|
| `TiptapEditor` | Filament `Field` backed by Alpine + `@tiptap/core`; binds JSON to Livewire state; see editor spec |
| `MediaPicker` | Modal wrapping Media Library; single/multi; returns media IDs; enforces mime/size limits per field |
| `SeoFields` | Reusable schema writing to `seo_meta` through a relationship |
| `YoutubeUrlInput` | Parses URL → video ID, shows thumbnail + oEmbed title check, rejects non-YouTube |
| `SlugInput` | Slugify, uniqueness check, lock-after-publish |
| `AnalyticsIsland` | Vite entry `resources/js/analytics-dashboard.tsx` mounted in a Blade view |
| `StatusBadge` | Monochrome status chips |

## 6. Dashboard Widgets

| Widget | Source |
|--------|--------|
| `ContentStatsOverview` | Aggregate counts by type/status |
| `TodayTrafficWidget` | Realtime + today's pageviews |
| `ScheduledContentWidget` | Next 10 scheduled items |
| `RecentContactsWidget` | Unread contacts |
| `TopContent30dWidget` | From `analytics_content_daily` |
| `SeoAuditWidget` | Items missing meta/alt text |
| `SystemHealthMiniWidget` | Health check summary |
| `RecentActivityWidget` | Latest activity log entries |

## 7. Monochrome Admin Styling Rules

- Filament primary colour is overridden with a neutral gray scale. **No hue is introduced in the admin.**
- Status and severity are conveyed by **icon + text label + weight/pattern** (e.g. published = solid black badge; draft = outlined; scheduled = dashed outline with clock icon; archived = muted gray; error = bold with warning icon and "Error" label), never by colour alone.
- Charts use grayscale ramps plus distinct dash patterns/markers so series remain distinguishable.

## 8. Phase Mapping

| Phase | Modules |
|-------|---------|
| 1 | 26, 27, 25, 18, 16, 17, 2–5 |
| 2 | 7, 8, 14, 15, 19, 24 |
| 3 | 9, 10, 11, 12, 13 |
| 4 | 20, 21, 22, 23 |
| 5 | 1, 28, 29, 30 (dashboard widgets finalised) |

Details in [DEVELOPMENT_PHASES.md](DEVELOPMENT_PHASES.md).
