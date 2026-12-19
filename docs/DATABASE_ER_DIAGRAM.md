# Database ER Diagrams

**Purpose:** Visual entity-relationship diagrams (Mermaid), split by domain for readability. Column-level definitions live in [DATABASE_DESIGN.md](DATABASE_DESIGN.md).

## 1. Identity & Profile

```mermaid
erDiagram
  users ||--o| profiles : "owns"
  users ||--o{ posts : "authors"
  users }o--o{ roles : "model_has_roles"
  roles }o--o{ permissions : "role_has_permissions"
  profiles ||--o{ social_links : has
  profiles ||--o{ educations : has
  profiles ||--o{ experiences : has
  profiles }o--o| media : "portrait / cv"
  users ||--o{ activity_logs : "causer"
  users ||--o{ personal_access_tokens : has
  users {
    bigint id PK
    string email UK
    bool is_active
    text two_factor_secret
  }
  profiles {
    bigint id PK
    bigint user_id FK
    json designations
    json bio_json
  }
```

## 2. Editorial Content

```mermaid
erDiagram
  posts ||--o{ post_categories : ""
  categories ||--o{ post_categories : ""
  posts ||--o{ post_tag : ""
  tags ||--o{ post_tag : ""
  tags ||--o{ taggables : ""
  categories ||--o{ talk_shows : "category_id"
  categories ||--o{ publications : "category_id"
  categories ||--o{ research_projects : "category_id"
  categories ||--o{ albums : "category_id"
  categories ||--o{ photos : "category_id"
  categories ||--o{ achievements : "category_id"
  categories ||--o{ categories : "parent_id"
  media_organizations ||--o{ publications : publishes
  research_projects ||--o{ research_files : has
  albums ||--o{ photos : contains
  pages ||--o{ page_sections : composes
  posts {
    bigint id PK
    bigint author_id FK
    string slug UK
    json content_json
    string status
    datetime published_at
  }
  talk_shows {
    bigint id PK
    string slug UK
    string mode
    string youtube_id
    string external_url
  }
  publications {
    bigint id PK
    bigint media_organization_id FK
    string original_url_hash UK
  }
  research_projects {
    bigint id PK
    string type
    string doi
  }
  photos {
    bigint id PK
    bigint album_id FK
    bigint media_id FK
  }
  categories {
    bigint id PK
    string scope
    string slug
  }
```

## 3. Media, SEO, Revisions, Search

```mermaid
erDiagram
  media ||--o{ mediables : "used by"
  media ||--o{ posts : "featured_media_id"
  media ||--o{ talk_shows : "thumbnail_media_id"
  media ||--o{ publications : "thumbnail_media_id"
  media ||--o{ photos : "media_id"
  media ||--o{ research_files : "media_id"
  media ||--o{ seo_meta : "og_media_id"
  seo_meta }o--|| posts : "seoable (polymorphic)"
  content_revisions }o--|| posts : "revisionable (polymorphic)"
  search_index }o--|| posts : "searchable (polymorphic)"
  taggables }o--|| talk_shows : "taggable (polymorphic)"
  mediables }o--|| achievements : "mediable (polymorphic)"
  media {
    bigint id PK
    char ulid UK
    string disk
    string path
    json variants
  }
  seo_meta {
    bigint id PK
    string seoable_type
    bigint seoable_id
    bool robots_index
  }
```

Polymorphic `*_type` values use a **morph map** (`post`, `talk_show`, `publication`, `research`, `album`, `photo`, `achievement`, `page`) — never FQCNs.

## 4. Site Structure & Engagement

```mermaid
erDiagram
  menus ||--o{ menu_items : has
  menu_items ||--o{ menu_items : "parent_id"
  pages ||--o{ menu_items : "page_id"
  settings {
    string setting_group
    string setting_key
    json value
  }
  redirects {
    string from_path_hash UK
    int status_code
  }
  contacts {
    char ulid UK
    string status
  }
  subscribers {
    char ulid UK
    string email UK
    string status
  }
  notification_preferences ||--o{ notification_logs : "event"
```

## 5. Analytics

```mermaid
erDiagram
  analytics_sessions ||--o{ analytics_events : "has"
  analytics_sessions {
    bigint id PK
    char session_key UK
    char visitor_hash
    string country_code
    string device_type
    datetime started_at
  }
  analytics_events {
    bigint id PK
    bigint session_id FK
    string type
    string path
    string content_type
    bigint content_id
  }
  analytics_daily_summaries {
    date date PK
    int visitors
    int sessions
    int pageviews
  }
  analytics_dimension_daily {
    date date
    string dimension
    string value
  }
  analytics_content_daily {
    date date
    string content_type
    bigint content_id
  }
  analytics_salts {
    date date PK
    varbinary salt
  }
```

Aggregation tables are **derived** from `analytics_sessions/events` by the rollup commands and carry no FK (so raw data can be purged under retention without breaking history).

## 6. Relationship Explanations

- **Posts ↔ categories is N:M** (an essay can be both "Politics" and "Research Notes") with exactly one primary category used for breadcrumbs, canonical URL context and related-post logic. Other modules use a single category to keep admin forms simple.
- **Tags are shared** across modules; posts use an explicit `post_tag` pivot (brief requirement and fastest path), others use the polymorphic `taggables`.
- **Media is referenced two ways:** direct FK for single well-known slots (featured/thumbnail) and `mediables` for collections and **usage tracking** (inline images found by `MediaReferenceExtractor` when saving rich text). Media deletion is blocked while usages exist.
- **SEO** is isolated in `seo_meta` so every public entity gains SEO controls uniformly.
- **Search index** denormalises searchable text so FULLTEXT stays isolated from editorial tables.
- **Analytics aggregates** are independent of raw events by design (retention).
