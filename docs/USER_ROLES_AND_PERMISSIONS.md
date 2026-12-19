# User Roles and Permissions

**Purpose:** Define actors, roles, permission naming and the RBAC matrix.
**Related:** [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md), [ADMIN_CMS_SPECIFICATION.md](ADMIN_CMS_SPECIFICATION.md)

## 1. Actors

| Actor | Authenticated | Description |
|-------|---------------|-------------|
| Visitor | No | Reads the public site, submits contact/newsletter |
| Super Admin | Yes (2FA) | Owner. Full access including system, backups, roles |
| Admin | Yes (2FA) | Full content + settings, no system/backup/role management |
| Editor | Yes | Create/edit/publish all editorial content, manage media, moderate contacts |
| Author | Yes | Create/edit **own** drafts and submit; cannot publish |
| Analyst | Yes | Read-only access to analytics and content lists |
| Service client | Token | Next.js server (preview/revalidate); abilities-limited Sanctum token |

## 2. Permission Naming

`{resource}.{action}` with actions: `view_any`, `view`, `create`, `update`, `delete`, `restore`, `force_delete`, `publish`, `export`.
Special: `analytics.view`, `analytics.export`, `system.health`, `backup.manage`, `settings.manage`, `roles.manage`, `users.manage`, `telegram.manage`, `activity_log.view`, `media.manage`.

Resources: `post`, `page`, `category`, `tag`, `talk_show`, `publication`, `research`, `album`, `photo`, `achievement`, `profile`, `education`, `experience`, `homepage_section`, `menu`, `redirect`, `contact`, `subscriber`, `media`.

## 3. Matrix (✔ full, ◐ limited, — none)

| Capability | Super Admin | Admin | Editor | Author | Analyst |
|-----------|:--:|:--:|:--:|:--:|:--:|
| Dashboard | ✔ | ✔ | ✔ | ◐ (own stats) | ✔ |
| Profile/Bio/Education/Experience | ✔ | ✔ | ◐ (edit) | — | — |
| Posts: create | ✔ | ✔ | ✔ | ✔ | — |
| Posts: edit others' | ✔ | ✔ | ✔ | — | — |
| Posts: publish/schedule | ✔ | ✔ | ✔ | — (submit for review → `draft` with flag) | — |
| Posts: delete/restore | ✔ | ✔ | ◐ (soft delete) | — | — |
| Talk shows / Publications / Research / Photography / Achievements | ✔ | ✔ | ✔ | ◐ (create draft) | — |
| Pages, Homepage sections, Navigation | ✔ | ✔ | ◐ (pages only) | — | — |
| Categories / Tags | ✔ | ✔ | ✔ | ◐ (create tags) | — |
| Media library | ✔ | ✔ | ✔ | ◐ (upload, own delete) | — |
| Contact messages | ✔ | ✔ | ✔ | — | — |
| Newsletter subscribers (export) | ✔ | ✔ | — | — | — |
| Analytics dashboard | ✔ | ✔ | ◐ (content stats) | — | ✔ |
| Telegram settings & history | ✔ | ✔ (preferences) | — | — | — |
| SEO management / Redirects | ✔ | ✔ | ◐ (per-item SEO) | — | — |
| Global settings | ✔ | ✔ | — | — | — |
| Users | ✔ | ◐ (non-super) | — | — | — |
| Roles & permissions | ✔ | — | — | — | — |
| Activity logs | ✔ | ✔ (view) | — | — | — |
| System health | ✔ | ✔ (view) | — | — | — |
| Backups | ✔ | — | — | — | — |
| Horizon / Telescope (dev only) | ✔ | — | — | — | — |

## 4. Rules

1. Every Filament Resource has a Laravel **Policy**; policies check Spatie permissions, never role names directly.
2. Author ownership: policy `update` allows when `post.author_id === user.id` and status is `draft`.
3. `publish` permission gates status transitions to `scheduled`/`published` (enforced in a domain action, not only in UI).
4. At least one active Super Admin must always exist (guard in `UserPolicy@delete` and role changes).
5. 2FA mandatory for Super Admin/Admin; enforced via middleware that redirects to setup.
6. Sessions: 120 min idle timeout, "log out other devices" action, new-device login triggers Telegram alert (see [TELEGRAM_NOTIFICATION_SYSTEM.md](TELEGRAM_NOTIFICATION_SYSTEM.md)).
7. Role changes and permission changes are written to `activity_logs`.

## 5. Public API Authorization

| Endpoint class | Auth |
|----------------|------|
| `GET /api/v1/*` content | None (only `published` content returned) |
| `POST /api/v1/contact`, `/newsletter/*`, `/collect` | None + rate limit + spam control |
| `GET /api/v1/preview/*` | Sanctum token ability `preview:read` + signed URL |
| `POST` internal revalidation (Laravel → Next) | HMAC secret, not Sanctum |
| `/admin-api/*` (analytics JSON for Filament page) | Session auth + `analytics.view` |
