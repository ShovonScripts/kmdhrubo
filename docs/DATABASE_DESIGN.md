# Database Design (MySQL 8)

**Purpose:** Authoritative schema: tables, columns, types, indexes, constraints, migration order, soft-delete and JSON policies, seeding.
**Related:** [DATABASE_ER_DIAGRAM.md](DATABASE_ER_DIAGRAM.md), [CONTENT_MODEL.md](CONTENT_MODEL.md), [ANALYTICS_SYSTEM.md](ANALYTICS_SYSTEM.md)

## 1. Conventions

| Topic | Rule |
|-------|------|
| Engine / charset | InnoDB, `utf8mb4`, collation `utf8mb4_0900_ai_ci` |
| PK | `id BIGINT UNSIGNED AUTO_INCREMENT` |
| Public IDs | `slug` for content; `ulid CHAR(26) UNIQUE` for media, contacts, subscribers |
| Timestamps | `created_at`, `updated_at` (`TIMESTAMP NULL`), stored **UTC**; display timezone from settings (default `Asia/Dhaka`, ASM) |
| Publishing | `status VARCHAR(12)` (`draft|scheduled|published|archived`, enforced by CHECK + Enum) + `published_at DATETIME NULL` |
| Booleans | `TINYINT(1) NOT NULL DEFAULT 0` |
| FKs | Explicit with `ON DELETE` rules noted per table; `RESTRICT` default, `SET NULL` for optional media/category refs, `CASCADE` for owned children |
| Slugs | `VARCHAR(191)`; uniqueness via `UNIQUE`; on soft delete the slug is rewritten to `{slug}--deleted-{id}` (frees the slug; restoring re-validates) |
| Rich text | triplet: `*_json JSON`, `*_html MEDIUMTEXT` (derived, sanitised), `*_text MEDIUMTEXT` (derived plain text) |
| IPs | Never stored raw. Where abuse control needs it: `ip_hash CHAR(64)` = HMAC-SHA256(app key, ip) |

## 2. Table Catalogue

### 2.1 Identity & Access

```sql
users(
  id, name VARCHAR(120), email VARCHAR(191) UNIQUE, email_verified_at, password VARCHAR(255),
  is_active TINYINT(1) DEFAULT 1, timezone VARCHAR(60) DEFAULT 'Asia/Dhaka', avatar_media_id NULL FK media SET NULL,
  two_factor_secret TEXT NULL (encrypted), two_factor_recovery_codes TEXT NULL (encrypted), two_factor_confirmed_at NULL,
  last_login_at NULL, last_login_ip_hash CHAR(64) NULL, remember_token, created_at, updated_at, deleted_at
)
-- Spatie: roles, permissions, model_has_roles, model_has_permissions, role_has_permissions (standard schema)
personal_access_tokens (Sanctum standard) ; sessions ; password_reset_tokens
```

### 2.2 Profile

```sql
profiles(
  id, user_id BIGINT UNSIGNED UNIQUE FK users RESTRICT,
  display_name VARCHAR(120), headline VARCHAR(255), designations JSON,           -- ["Journalist","Researcher",...]
  short_bio VARCHAR(600), bio_json JSON, bio_html MEDIUMTEXT, bio_text MEDIUMTEXT,
  portrait_media_id NULL FK media SET NULL, cv_media_id NULL FK media SET NULL,
  location VARCHAR(160) NULL, public_email VARCHAR(191) NULL,
  research_interests JSON, expertise JSON, created_at, updated_at
)
social_links(id, profile_id FK CASCADE, platform VARCHAR(30), label VARCHAR(80), url VARCHAR(2048),
  is_academic TINYINT(1), is_visible TINYINT(1) DEFAULT 1, sort_order SMALLINT UNSIGNED, timestamps)
  INDEX(profile_id, sort_order)
educations(id, profile_id FK CASCADE, institution VARCHAR(190), degree VARCHAR(160), field_of_study VARCHAR(160) NULL,
  location VARCHAR(160) NULL, start_date DATE NULL, end_date DATE NULL, is_current TINYINT(1), description TEXT NULL,
  logo_media_id NULL FK SET NULL, is_visible TINYINT(1), sort_order, timestamps, deleted_at)
experiences(id, profile_id FK CASCADE, organization VARCHAR(190), role_title VARCHAR(160),
  type VARCHAR(20) /* journalism|academic|research|media|other */, location VARCHAR(160) NULL,
  start_date DATE, end_date DATE NULL, is_current TINYINT(1), description TEXT NULL, logo_media_id NULL FK SET NULL,
  show_on_timeline TINYINT(1) DEFAULT 1, is_visible TINYINT(1), sort_order, timestamps, deleted_at)
```

### 2.3 Taxonomy

```sql
categories(id, scope VARCHAR(20) /* post|talk_show|publication|research|photo|achievement */, parent_id NULL FK categories SET NULL,
  name VARCHAR(120), slug VARCHAR(191), description VARCHAR(500) NULL, icon_key VARCHAR(40) NULL, sort_order,
  timestamps, deleted_at,  UNIQUE(scope, slug), INDEX(scope, sort_order))
tags(id, name VARCHAR(80), slug VARCHAR(100) UNIQUE, timestamps)
post_categories(post_id FK CASCADE, category_id FK RESTRICT, is_primary TINYINT(1) DEFAULT 0, PRIMARY KEY(post_id, category_id), INDEX(category_id))
post_tag(post_id FK CASCADE, tag_id FK CASCADE, PRIMARY KEY(post_id, tag_id), INDEX(tag_id))
taggables(tag_id FK CASCADE, taggable_type VARCHAR(40), taggable_id BIGINT UNSIGNED, PRIMARY KEY(tag_id, taggable_type, taggable_id), INDEX(taggable_type, taggable_id))
```
Rule: exactly one `is_primary=1` per post (enforced in Action + test). Category `scope` must match the owner type.

### 2.4 Editorial Content

```sql
posts(
  id, author_id FK users RESTRICT,
  title VARCHAR(180), subtitle VARCHAR(255) NULL, slug VARCHAR(191) UNIQUE, excerpt VARCHAR(500) NULL,
  featured_media_id NULL FK media SET NULL, featured_image_alt VARCHAR(255) NULL, featured_image_caption VARCHAR(300) NULL, featured_image_credit VARCHAR(160) NULL,
  content_json JSON, content_html MEDIUMTEXT, content_text MEDIUMTEXT, word_count INT UNSIGNED DEFAULT 0,
  reading_time_minutes SMALLINT UNSIGNED DEFAULT 1, reading_time_is_manual TINYINT(1) DEFAULT 0,
  status VARCHAR(12) DEFAULT 'draft', published_at DATETIME NULL, is_featured TINYINT(1) DEFAULT 0, show_toc TINYINT(1) DEFAULT 0,
  allow_comments TINYINT(1) DEFAULT 0 /* reserved, ADR-015 */, related_override JSON NULL /* manual related post ids */,
  timestamps, deleted_at,
  INDEX idx_posts_status_pub (status, published_at), INDEX idx_posts_featured (is_featured, status, published_at), INDEX(author_id),
  CHECK (status IN ('draft','scheduled','published','archived'))
)

talk_shows(
  id, headline VARCHAR(200), subheadline VARCHAR(255) NULL, slug VARCHAR(191) UNIQUE,
  description_json JSON NULL, description_html MEDIUMTEXT NULL, description_text MEDIUMTEXT NULL,
  thumbnail_media_id NULL FK SET NULL, mode VARCHAR(10) /* embed|external */,
  youtube_url VARCHAR(500) NULL, youtube_id VARCHAR(20) NULL, external_url VARCHAR(2048) NULL, external_source_name VARCHAR(160) NULL,
  program_name VARCHAR(160) NULL, guests JSON NULL, hosts JSON NULL, show_date DATE,
  category_id NULL FK categories SET NULL, status, published_at, is_featured, sort_order, timestamps, deleted_at,
  INDEX(status, show_date), INDEX(is_featured, status), INDEX(category_id),
  CHECK ((mode='embed' AND youtube_id IS NOT NULL) OR (mode='external' AND external_url IS NOT NULL))
)

media_organizations(id, name VARCHAR(160), slug VARCHAR(191) UNIQUE, logo_media_id NULL FK SET NULL, website_url VARCHAR(2048) NULL, timestamps)

publications(
  id, headline VARCHAR(250), slug VARCHAR(191) UNIQUE, media_organization_id FK RESTRICT,
  thumbnail_media_id NULL FK SET NULL, published_on DATE, description VARCHAR(300) NULL,
  original_url VARCHAR(2048), original_url_hash CHAR(64) UNIQUE, category_id NULL FK SET NULL,
  link_status VARCHAR(10) DEFAULT 'unknown' /* unknown|ok|broken */, link_checked_at NULL,
  status, published_at, is_featured, timestamps, deleted_at,
  INDEX(status, published_on), INDEX(media_organization_id, published_on), INDEX(is_featured, status)
)

research_projects(
  id, title VARCHAR(250), slug VARCHAR(191) UNIQUE, type VARCHAR(24) /* project|paper|working_paper|published_research|conference|academic_project|document */,
  research_status VARCHAR(16) /* ongoing|completed|under_review|published */,
  abstract_json JSON NULL, abstract_html MEDIUMTEXT NULL, abstract_text MEDIUMTEXT NULL,
  authors JSON, venue VARCHAR(255) NULL, publication_date DATE NULL, doi VARCHAR(255) NULL,
  citation_text TEXT NULL, citation_bibtex TEXT NULL, external_url VARCHAR(2048) NULL, keywords JSON NULL,
  category_id NULL FK SET NULL, thumbnail_media_id NULL FK SET NULL,
  status, published_at, is_featured, sort_order, timestamps, deleted_at,
  INDEX(status, publication_date), INDEX(type, status), INDEX(is_featured, status)
)
research_files(id, research_project_id FK CASCADE, media_id FK RESTRICT, label VARCHAR(160),
  file_kind VARCHAR(12) /* pdf|dataset|slides|other */, is_public TINYINT(1) DEFAULT 1, download_count INT UNSIGNED DEFAULT 0, sort_order, timestamps,
  INDEX(research_project_id, sort_order))

albums(id, title, slug UNIQUE, description TEXT NULL, cover_media_id NULL FK SET NULL, category_id NULL FK SET NULL,
  event_date DATE NULL, location_name VARCHAR(160) NULL, status, published_at, is_featured, sort_order, timestamps, deleted_at, INDEX(status, event_date))
photos(id, album_id NULL FK albums SET NULL, media_id FK RESTRICT, title VARCHAR(200), slug UNIQUE, caption VARCHAR(500) NULL,
  description TEXT NULL, alt_text VARCHAR(255), location_name VARCHAR(160) NULL, latitude DECIMAL(9,6) NULL, longitude DECIMAL(9,6) NULL,
  show_exact_location TINYINT(1) DEFAULT 0, taken_at DATETIME NULL, exif JSON NULL /* camera, lens, iso, aperture, shutter, focal_length */,
  credit VARCHAR(160) NULL, category_id NULL FK SET NULL, status, published_at, is_featured, sort_order, timestamps, deleted_at,
  INDEX(album_id, sort_order), INDEX(status, taken_at), INDEX(is_featured, status))

achievements(id, title VARCHAR(220), slug UNIQUE, type VARCHAR(16) /* award|certification|scholarship|academic|recognition|milestone */,
  issuer VARCHAR(190) NULL, achieved_on DATE, description TEXT NULL, url VARCHAR(2048) NULL,
  category_id NULL FK SET NULL, status, published_at, is_featured, show_on_timeline TINYINT(1) DEFAULT 0, sort_order, timestamps, deleted_at,
  INDEX(status, achieved_on), INDEX(type, status))

pages(id, title VARCHAR(180), slug UNIQUE, template VARCHAR(30) DEFAULT 'default', content_json JSON NULL, content_html MEDIUMTEXT NULL, content_text MEDIUMTEXT NULL,
  status, published_at, is_system TINYINT(1) DEFAULT 0 /* home, cannot delete/slug-change */, show_in_search TINYINT(1) DEFAULT 1, timestamps, deleted_at)
page_sections(id, page_id FK pages CASCADE, type VARCHAR(30), title VARCHAR(160) NULL, eyebrow VARCHAR(80) NULL, description VARCHAR(500) NULL,
  config JSON /* mode, limit, manual_ids, ctas, richtext json */, is_enabled TINYINT(1) DEFAULT 1, sort_order SMALLINT UNSIGNED, timestamps,
  INDEX(page_id, is_enabled, sort_order))
```

### 2.5 Cross-cutting Content Infrastructure

```sql
media(id, ulid CHAR(26) UNIQUE, uploaded_by NULL FK users SET NULL, disk VARCHAR(20), path VARCHAR(500), filename VARCHAR(255), original_name VARCHAR(255),
  mime_type VARCHAR(100), extension VARCHAR(10), size_bytes BIGINT UNSIGNED, kind VARCHAR(10) /* image|video|document|audio|other */,
  width INT UNSIGNED NULL, height INT UNSIGNED NULL, checksum_sha256 CHAR(64), alt_text VARCHAR(255) NULL, title VARCHAR(200) NULL,
  caption VARCHAR(300) NULL, credit VARCHAR(160) NULL, folder VARCHAR(120) DEFAULT '/', blur_data_url TEXT NULL,
  variants JSON NULL /* {"avif":{"320":"p","640":"p"},"webp":{...},"jpg":{...}} */, exif JSON NULL,
  is_monochrome_mark TINYINT(1) DEFAULT 0, processing_status VARCHAR(10) DEFAULT 'pending' /* pending|ready|failed */,
  timestamps, deleted_at, INDEX(kind, created_at), INDEX(folder), INDEX(checksum_sha256))
mediables(media_id FK CASCADE, mediable_type VARCHAR(40), mediable_id BIGINT UNSIGNED, collection VARCHAR(30) DEFAULT 'default', sort_order SMALLINT UNSIGNED DEFAULT 0,
  PRIMARY KEY(media_id, mediable_type, mediable_id, collection), INDEX(mediable_type, mediable_id))   -- usage tracking + attachments (achievements, posts inline images)
seo_meta(id, seoable_type VARCHAR(40), seoable_id BIGINT UNSIGNED, meta_title VARCHAR(70) NULL, meta_description VARCHAR(170) NULL,
  canonical_url VARCHAR(2048) NULL, og_title VARCHAR(100) NULL, og_description VARCHAR(200) NULL, og_media_id NULL FK media SET NULL,
  twitter_card VARCHAR(24) DEFAULT 'summary_large_image', robots_index TINYINT(1) DEFAULT 1, robots_follow TINYINT(1) DEFAULT 1, structured_data_override JSON NULL,
  timestamps, UNIQUE(seoable_type, seoable_id))
content_revisions(id, revisionable_type VARCHAR(40), revisionable_id BIGINT UNSIGNED, user_id NULL FK users SET NULL,
  kind VARCHAR(10) /* autosave|manual|publish */, snapshot JSON, created_at, INDEX(revisionable_type, revisionable_id, created_at))
search_index(id, searchable_type VARCHAR(40), searchable_id BIGINT UNSIGNED, content_type VARCHAR(20) /* post|talk_show|publication|research|page */,
  title VARCHAR(255), body MEDIUMTEXT, url_path VARCHAR(512) NULL /* null for external */, external_url VARCHAR(2048) NULL, published_at DATETIME,
  UNIQUE(searchable_type, searchable_id), INDEX(content_type, published_at), FULLTEXT ft_title (title), FULLTEXT ft_all (title, body))
redirects(id, from_path VARCHAR(512), from_path_hash CHAR(64) UNIQUE, to_url VARCHAR(2048), status_code SMALLINT DEFAULT 301 /* 301|302|307|308|410 */,
  is_auto TINYINT(1) DEFAULT 0, is_active TINYINT(1) DEFAULT 1, hits INT UNSIGNED DEFAULT 0, last_hit_at NULL, note VARCHAR(255) NULL, timestamps)
menus(id, key VARCHAR(30) UNIQUE /* header|footer|footer_legal */, name VARCHAR(80), timestamps)
menu_items(id, menu_id FK CASCADE, parent_id NULL FK menu_items CASCADE, label VARCHAR(80), type VARCHAR(10) /* internal|external|page */,
  url VARCHAR(2048) NULL, page_id NULL FK pages SET NULL, opens_in_new_tab TINYINT(1), is_visible TINYINT(1) DEFAULT 1, sort_order, timestamps, INDEX(menu_id, parent_id, sort_order))
settings(id, `group` VARCHAR(40), `key` VARCHAR(80), value JSON NULL, is_encrypted TINYINT(1) DEFAULT 0, timestamps, UNIQUE(`group`,`key`))
```

### 2.6 Engagement

```sql
contacts(id, ulid CHAR(26) UNIQUE, name VARCHAR(120), email VARCHAR(191), category VARCHAR(60), subject VARCHAR(200), message TEXT,
  status VARCHAR(10) DEFAULT 'new' /* new|read|replied|spam|archived */, admin_notes TEXT NULL, source_path VARCHAR(255) NULL,
  ip_hash CHAR(64) NULL, spam_score TINYINT UNSIGNED DEFAULT 0, consented_at TIMESTAMP NULL, replied_at TIMESTAMP NULL, timestamps, deleted_at,
  INDEX(status, created_at), INDEX(email))
subscribers(id, ulid CHAR(26) UNIQUE, email VARCHAR(191) UNIQUE /* lower-cased */, status VARCHAR(14) DEFAULT 'pending' /* pending|confirmed|unsubscribed */,
  confirm_token_hash CHAR(64) NULL, unsubscribe_token_hash CHAR(64) NOT NULL, confirmed_at NULL, unsubscribed_at NULL, source VARCHAR(40) NULL,
  ip_hash CHAR(64) NULL, timestamps, INDEX(status, created_at))
```

### 2.7 Analytics (see [ANALYTICS_SYSTEM.md](ANALYTICS_SYSTEM.md))

```sql
analytics_sessions(id BIGINT UNSIGNED PK, session_key CHAR(32) UNIQUE, visitor_hash CHAR(32), is_returning TINYINT(1) DEFAULT 0 /* cookie mode only */,
  started_at DATETIME, last_seen_at DATETIME, duration_seconds INT UNSIGNED DEFAULT 0, pageviews SMALLINT UNSIGNED DEFAULT 1, engaged TINYINT(1) DEFAULT 0,
  landing_path VARCHAR(512), exit_path VARCHAR(512), referrer_host VARCHAR(190) NULL, referrer_type VARCHAR(10) /* direct|search|social|referral|campaign|internal */,
  utm_source VARCHAR(100) NULL, utm_medium VARCHAR(100) NULL, utm_campaign VARCHAR(150) NULL, utm_term VARCHAR(150) NULL, utm_content VARCHAR(150) NULL,
  country_code CHAR(2) NULL, region VARCHAR(100) NULL, city VARCHAR(120) NULL /* only if setting analytics.store_city */,
  device_type VARCHAR(8) /* desktop|mobile|tablet */, browser VARCHAR(40) NULL, browser_major SMALLINT NULL, os VARCHAR(40) NULL, os_major VARCHAR(10) NULL,
  INDEX(started_at), INDEX(last_seen_at), INDEX(visitor_hash, started_at), INDEX(country_code, started_at))
analytics_events(id BIGINT UNSIGNED PK, session_id BIGINT UNSIGNED FK CASCADE, occurred_at DATETIME,
  type VARCHAR(20) /* pageview|engagement|outbound_click|file_download|cv_download|search|custom */, path VARCHAR(512),
  content_type VARCHAR(20) NULL, content_id BIGINT UNSIGNED NULL, title VARCHAR(200) NULL, scroll_depth TINYINT UNSIGNED NULL,
  active_seconds SMALLINT UNSIGNED NULL, props JSON NULL,
  INDEX(occurred_at), INDEX(type, occurred_at), INDEX(content_type, content_id, occurred_at), INDEX(session_id, occurred_at))
analytics_daily_summaries(date DATE PK, visitors INT UNSIGNED, sessions INT UNSIGNED, pageviews INT UNSIGNED, new_visitors INT UNSIGNED, returning_visitors INT UNSIGNED,
  engaged_sessions INT UNSIGNED, total_duration_seconds BIGINT UNSIGNED, bounce_sessions INT UNSIGNED, updated_at)
analytics_dimension_daily(date DATE, dimension VARCHAR(20) /* country|region|city|device|browser|os|referrer_type|referrer_host|utm_campaign|landing|exit */,
  value VARCHAR(190), visitors INT UNSIGNED, sessions INT UNSIGNED, pageviews INT UNSIGNED, PRIMARY KEY(date, dimension, value), INDEX(dimension, date))
analytics_content_daily(date DATE, content_type VARCHAR(20), content_id BIGINT UNSIGNED, path VARCHAR(512), views INT UNSIGNED, unique_visitors INT UNSIGNED,
  engaged_views INT UNSIGNED, total_active_seconds BIGINT UNSIGNED, PRIMARY KEY(date, content_type, content_id), INDEX(content_type, date))
analytics_salts(date DATE PK, salt VARBINARY(64) /* encrypted at rest */, created_at)
search_queries(id, normalized_query VARCHAR(120), results_count SMALLINT UNSIGNED, created_at, INDEX(created_at), INDEX(normalized_query))
```

### 2.8 Notifications, Logs, Framework

```sql
notification_preferences(id, event VARCHAR(40), channel VARCHAR(10) DEFAULT 'telegram', is_enabled TINYINT(1), config JSON NULL /* thresholds, schedule, throttle */, timestamps, UNIQUE(event, channel))
notification_logs(id, event VARCHAR(40), channel VARCHAR(10), recipient_ref VARCHAR(40) /* masked chat id */, payload JSON /* sanitised */,
  status VARCHAR(10) /* queued|sent|failed|throttled|skipped */, attempts TINYINT UNSIGNED DEFAULT 0, error_message VARCHAR(500) NULL,
  external_message_id VARCHAR(40) NULL, subject_type VARCHAR(40) NULL, subject_id BIGINT UNSIGNED NULL, sent_at NULL, timestamps, INDEX(event, created_at), INDEX(status, created_at))
notifications            -- Laravel standard table (database channel) used by Filament bell
activity_logs(id, log_name VARCHAR(40), description VARCHAR(255), subject_type NULL, subject_id NULL, event VARCHAR(40) NULL, causer_type NULL, causer_id NULL,
  properties JSON NULL, batch_uuid CHAR(36) NULL, created_at, updated_at, INDEX(subject_type, subject_id), INDEX(causer_type, causer_id), INDEX(log_name, created_at))
jobs, job_batches, failed_jobs, cache, cache_locks, sessions   -- Laravel standard (cache/session/queue on Redis in prod; tables kept for fallback)
```

## 3. Relationship Summary

| Relationship | Type | On delete |
|--------------|------|-----------|
| user → posts (author) | 1:N | RESTRICT |
| posts ↔ categories | N:M (`post_categories`, one primary) | cascade pivot |
| posts ↔ tags | N:M (`post_tag`) | cascade pivot |
| talk_shows/publications/research/photos ↔ tags | N:M polymorphic (`taggables`) | cascade |
| talk_shows/publications/research/albums/photos/achievements → category | N:1 | SET NULL |
| publications → media_organizations | N:1 | RESTRICT |
| research_projects → research_files → media | 1:N | cascade/restrict |
| albums → photos | 1:N | photos.album_id SET NULL |
| any content → media | N:1 (thumbnail/featured) / N:M via `mediables` | SET NULL / cascade |
| any content → seo_meta | 1:1 polymorphic | deleted with parent (observer) |
| pages → page_sections | 1:N | cascade |
| menus → menu_items (tree) | 1:N | cascade |
| analytics_sessions → analytics_events | 1:N | cascade |

## 4. Indexing Strategy

1. Listing queries filter on `(status, published_at|date)` → composite indexes above.
2. Featured strips use `(is_featured, status, …)`.
3. Foreign keys always indexed (InnoDB auto-index on FK).
4. FULLTEXT only on `search_index` (not on content tables) to keep write cost isolated.
5. URL/hash uniqueness via fixed-width hash columns (`from_path_hash`, `original_url_hash`) because long VARCHAR indexes exceed limits.
6. Analytics events: indexes limited to query patterns; partition `analytics_events` by month (`PARTITION BY RANGE COLUMNS(occurred_at)`) once > ~10M rows (optional; Eloquent unaffected). Primary key must include partition column if partitioned — decision deferred; default is **unpartitioned with retention purge in chunks**.
7. Review slow-query log monthly; use `EXPLAIN` on every new list endpoint.

## 5. Constraints & Integrity

- CHECK constraints for enums (MySQL 8.0.16+ enforced).
- Application-level invariants (tested): one primary category per post; one profile row; `status=published` requires `published_at <= now`, `scheduled` requires `published_at > now`; category scope matches owner; `mode` conditional fields; at least one Super Admin.
- Unique `slug` on every public content table; reserved slug list validated for `pages.slug`.

## 6. Soft Deletion Policy

| Soft-deleted (`deleted_at`) | Hard-deleted / pruned |
|-----------------------------|-----------------------|
| users, categories, posts, talk_shows, publications, research_projects, albums, photos, achievements, pages, media, contacts, educations, experiences | tags (when unused), analytics_*, search_index, content_revisions (keep last 20), notification_logs (180 d), activity_logs (365 d), subscribers on request (GDPR erasure), failed_jobs |

Soft-deleted content is removed from `search_index`, sitemap, API; admin "Trashed" filter allows restore; `model:prune` force-deletes items trashed > 90 days (Super Admin configurable), then deletes orphan media files after checking `mediables`/FKs.

## 7. JSON Column Usage

| Column | Shape | Reason |
|--------|-------|--------|
| `*_json` rich text | ProseMirror doc | Source of truth |
| `profiles.designations`, `research_interests`, `expertise` | `string[]` | Ordered short lists |
| `talk_shows.guests/hosts` | `[{name,title,organization,url}]` | Variable small lists |
| `research_projects.authors` | `[{name,affiliation,orcid,is_self}]` | — |
| `research_projects.keywords` | `string[]` | — |
| `photos.exif` | subset keys only | Display metadata |
| `media.variants` | map of format→width→path | Responsive images |
| `page_sections.config` | per-type schema validated by `SectionConfigValidator` | Flexible CMS blocks |
| `settings.value` | scalar/array | Typed settings |
| `analytics_events.props` | ≤ 5 keys, ≤ 200 chars each | Custom event data |

Never filter/sort on JSON paths in hot queries; promote to columns if needed (generated columns if required).

## 8. Migration Order

1. Framework: users, password_reset_tokens, sessions, cache, jobs, failed_jobs, notifications, personal_access_tokens
2. Spatie permission tables; activity_logs
3. `media` (users FK added after), then `users.avatar_media_id` FK (deferred migration)
4. `categories`, `tags`
5. `profiles`, `social_links`, `educations`, `experiences`
6. `media_organizations`
7. `posts`, `post_categories`, `post_tag`
8. `talk_shows`, `publications`, `research_projects`, `research_files`, `albums`, `photos`, `achievements`
9. `taggables`, `mediables`, `seo_meta`, `content_revisions`
10. `pages`, `page_sections`, `menus`, `menu_items`
11. `search_index`, `redirects`, `settings`, `search_queries`
12. `contacts`, `subscribers`
13. `notification_preferences`, `notification_logs`
14. `analytics_sessions`, `analytics_events`, `analytics_daily_summaries`, `analytics_dimension_daily`, `analytics_content_daily`, `analytics_salts`

## 9. Seeding Strategy

| Seeder | Env | Contents |
|--------|-----|----------|
| `RolesAndPermissionsSeeder` | all | Roles + permissions from [USER_ROLES_AND_PERMISSIONS.md](USER_ROLES_AND_PERMISSIONS.md) |
| `SuperAdminSeeder` | all | Creates owner from env (`ADMIN_EMAIL`, one-time password printed/forced reset) |
| `SettingsSeeder` | all | Default settings & feature flags |
| `NotificationPreferencesSeeder` | all | All events with defaults |
| `MenuSeeder`, `PageSeeder` | all | Header/footer menus; system pages `home`, `privacy`, `terms` (placeholder text) |
| `CategorySeeder` | all | Starter categories per scope |
| `DemoContentSeeder` | local/staging **only** | Factories: posts (mixed formats), talk shows (both modes), publications, research, albums, achievements; images from `database/seeders/assets` (CC0) |

Production never runs `DemoContentSeeder` (guarded by `app()->isProduction()`).
