# REST API Specification (v1)

**Purpose:** Contract between the Laravel API and the Next.js frontend (and future clients).
**Base URL:** `https://api.kmdhrubo.com/api/v1`
**Related:** [API_ERROR_HANDLING.md](API_ERROR_HANDLING.md), [DATABASE_DESIGN.md](DATABASE_DESIGN.md), [CONTENT_MODEL.md](CONTENT_MODEL.md)

## 1. Conventions

| Topic | Rule |
|-------|------|
| Format | JSON, UTF-8, `snake_case` keys, ISO-8601 UTC timestamps (`2026-03-14T09:30:00Z`), dates `YYYY-MM-DD` |
| Versioning | URI major version `/api/v1`. Additive changes only within v1; breaking changes → `/v2` with 6-month overlap. Deprecations flagged by `Deprecation` and `Sunset` headers |
| Visibility | Public endpoints return only `status=published AND published_at <= now AND deleted_at IS NULL` |
| IDs | Content by `slug`; media/contacts/subscribers by `ulid` |
| Success envelope | `{ "data": …, "meta": {…}?, "links": {…}? }` |
| Pagination | `page` (default 1), `per_page` (default 12, max 50). `meta`: `current_page, per_page, total, last_page, from, to`. `links`: `first, last, prev, next` |
| Filtering | `filter[field]=value` (whitelisted per endpoint). Multiple values comma-separated = OR |
| Sorting | `sort=-published_at` (prefix `-` desc). Whitelisted per endpoint |
| Sparse fields | Not supported in v1 (lists return a `*Summary` shape; details return full shape) |
| Caching | `ETag` + `Cache-Control: public, max-age=0, s-maxage=60, stale-while-revalidate=300` on GET content; `no-store` on mutations/search |
| Compression | gzip/br at Nginx |
| CORS | Allowed origin `https://kmdhrubo.com` (+ `http://localhost:3000` in local); methods GET, POST, OPTIONS; headers `Content-Type, Idempotency-Key`; no credentials |
| Rate limits | See §17 |
| Auth | Public endpoints none; privileged `Authorization: Bearer <sanctum token>` |

## 2. Shared Shapes

### Media
```json
{
  "id": "01JABC...ULID",
  "url": "https://media.kmdhrubo.com/2026/03/cover.jpg",
  "alt": "Reporters gather outside a courthouse",
  "caption": "Dhaka, March 2026",
  "credit": "KM Dhrubo",
  "width": 1920, "height": 1280,
  "blur_data_url": "data:image/jpeg;base64,/9j/4AAQ...",
  "variants": [
    { "format": "avif", "width": 640, "url": "https://media.kmdhrubo.com/…/cover-640.avif" },
    { "format": "webp", "width": 640, "url": "https://media.kmdhrubo.com/…/cover-640.webp" }
  ]
}
```
### SEO
```json
{ "title": "…", "description": "…", "canonical_url": "https://kmdhrubo.com/blog/slug",
  "robots": { "index": true, "follow": true },
  "open_graph": { "title": "…", "description": "…", "image": { "url": "…", "width": 1200, "height": 630 }, "type": "article" },
  "twitter": { "card": "summary_large_image" } }
```
`seo` is always resolved (item overrides → module defaults → global defaults).
### Taxonomy refs
`{"id":12,"name":"Politics","slug":"politics"}` for categories, `{"name":"Media","slug":"media"}` for tags.
### Rich text
```json
{ "type":"doc","content":[ { "type":"paragraph","content":[{"type":"text","text":"Hello"}] },
  { "type":"image","attrs":{"mediaId":"01J…","alt":"…","caption":"…","align":"center","widthPct":100} } ] }
```
Detail responses include `content_media: { "<ulid>": Media }` for every `mediaId` referenced.

## 3. Endpoint Index

| Module | Method & Path | Purpose |
|--------|---------------|---------|
| Site | `GET /site` | Public settings, nav menus, social links, feature flags |
| Site | `GET /menus/{key}` | Single menu tree |
| Site | `GET /home` | Ordered homepage sections with resolved items |
| Profile | `GET /profile` | Profile + education + experience + timeline + links |
| Posts | `GET /posts` | List |
| Posts | `GET /posts/{slug}` | Detail (+related, prev/next) |
| Posts | `GET /posts/archive` | Year/month counts |
| Taxonomy | `GET /categories?scope=post` / `GET /categories/{scope}/{slug}` | Categories |
| Taxonomy | `GET /tags` / `GET /tags/{slug}` | Tags with counts |
| Talk shows | `GET /talk-shows`, `GET /talk-shows/{slug}` | Embed-mode detail only (external → 404) |
| Publications | `GET /publications`, `GET /publications/outlets` | List + outlet facets |
| Research | `GET /research`, `GET /research/{slug}`, `GET /research/{slug}/files/{ulid}/download` | Download counter + 302 |
| Photography | `GET /photography/albums`, `/albums/{slug}`, `/photos`, `/photos/{slug}` | Gallery |
| Achievements | `GET /achievements` | Grouped list |
| Pages | `GET /pages/{slug}` | Static page |
| Search | `GET /search` | Global search |
| Contact | `GET /contact/options`, `POST /contact` | Categories + submit |
| Newsletter | `POST /newsletter/subscribe`, `POST /newsletter/confirm`, `POST /newsletter/unsubscribe` | Double opt-in |
| SEO | `GET /sitemap`, `GET /feed`, `GET /redirects` | Frontend consumption |
| Analytics | `POST /collect` | Tracker beacon |
| Preview | `GET /preview/{type}/{id}` | Draft content (token + signed) |

## 4. Site & Menus

`GET /site`
```json
{ "data": {
  "name": "KM Dhrubo", "tagline": "Journalist · Researcher · Author",
  "description": "…", "url": "https://kmdhrubo.com", "timezone": "Asia/Dhaka",
  "logo": null,
  "features": { "newsletter": true, "comments": false, "search": true },
  "social_links": [ { "platform": "x", "label": "X", "url": "https://x.com/…", "is_academic": false } ],
  "menus": { "header": [ { "label": "Blog", "url": "/blog", "external": false, "new_tab": false, "children": [] } ], "footer": [], "footer_legal": [] },
  "defaults": { "seo": { "title_template": "%s — KM Dhrubo", "og_image": { "url": "…" } } },
  "contact": { "email_public": "hello@kmdhrubo.com" },
  "turnstile_site_key": "0x4AAAA…"
} }
```

## 5. Home

`GET /home` →
```json
{ "data": { "sections": [
  { "id": 1, "type": "hero", "title": null, "config": { "headline": "KM Dhrubo", "intro": "…", "designations": ["Journalist","Researcher"], "cta_primary": {"label":"Read the work","url":"/blog"}, "cta_secondary": {"label":"Get in touch","url":"/contact"} }, "portrait": { "…Media" } },
  { "id": 2, "type": "featured_posts", "title": "Featured articles", "items": [ { "…PostSummary" } ] },
  { "id": 3, "type": "latest_publications", "title": "In the press", "items": [ { "…PublicationItem" } ] }
] } }
```
Disabled sections omitted. Items resolved server-side according to `mode`/`limit`.

## 6. Profile

`GET /profile` → `data`: `display_name, headline, designations[], short_bio, bio{content, content_media}, portrait, location, public_email, research_interests[], expertise[], cv{url, size_bytes}|null, social_links[], education[], experience[], timeline[] ({date, end_date, kind, title, subtitle, description})`.

## 7. Posts

### `GET /posts`
Query: `page, per_page, filter[category]=slug, filter[tag]=slug, filter[year]=2026, filter[featured]=1, filter[q]` (title/excerpt LIKE, small), `sort` ∈ `-published_at` (default), `published_at`, `title`.

```json
{
  "data": [
    {
      "id": 41, "slug": "why-local-newsrooms-matter", "title": "Why Local Newsrooms Matter",
      "subtitle": "A decade of watching coverage shrink", "excerpt": "…",
      "featured_image": { "…Media" }, "published_at": "2026-02-01T06:00:00Z", "updated_at": "2026-02-02T10:12:00Z",
      "reading_time_minutes": 7, "is_featured": true,
      "primary_category": { "id": 3, "name": "Journalism", "slug": "journalism" },
      "categories": [ { "id": 3, "name": "Journalism", "slug": "journalism" } ],
      "tags": [ { "name": "Media", "slug": "media" } ],
      "author": { "name": "KM Dhrubo", "slug": null }
    }
  ],
  "meta": { "current_page": 1, "per_page": 12, "total": 38, "last_page": 4, "from": 1, "to": 12 },
  "links": { "first": "…?page=1", "last": "…?page=4", "prev": null, "next": "…?page=2" }
}
```

### `GET /posts/{slug}`
```json
{ "data": {
  "id": 41, "slug": "why-local-newsrooms-matter", "title": "…", "subtitle": "…", "excerpt": "…",
  "featured_image": { "…Media" }, "content": { "type": "doc", "content": [ ] }, "content_media": { "01J…": { "…Media" } },
  "toc": [ { "id": "the-problem", "text": "The problem", "level": 2 } ],
  "published_at": "…", "updated_at": "…", "reading_time_minutes": 7, "word_count": 1530,
  "categories": [ ], "primary_category": { }, "tags": [ ],
  "author": { "name": "KM Dhrubo", "bio": "…", "portrait": { } },
  "related": [ { "…PostSummary" } ], "prev": { "slug": "…", "title": "…" }, "next": null,
  "share": { "url": "https://kmdhrubo.com/blog/why-local-newsrooms-matter" },
  "seo": { }, "structured_data_hint": { "type": "Article" }
} }
```
404 `not_found` for missing/unpublished. A previous slug yields `301`-style info via `/redirects`, not via this endpoint.

`GET /posts/archive` → `{"data":[{"year":2026,"months":[{"month":2,"count":3}],"count":9}]}`.

## 8. Categories & Tags

`GET /categories?scope=post` → `[ { id, name, slug, description, scope, parent_id, count } ]` (count of published items).
`GET /categories/{scope}/{slug}` → category + `seo`. Lists of its items use the module endpoint with `filter[category]`.
`GET /tags?scope=post&limit=50` → `[ { name, slug, count } ]`. `GET /tags/{slug}`.

## 9. Talk Shows

`GET /talk-shows` — filters: `filter[category]`, `filter[year]`, `filter[featured]`, `filter[mode]`; sort `-show_date` default.
```json
{ "data": [ {
  "id": 7, "slug": "media-freedom-in-south-asia", "headline": "Media Freedom in South Asia", "subheadline": "A conversation on press safety",
  "thumbnail": { "…Media" }, "mode": "embed", "show_date": "2026-01-18", "program_name": "Late Night Dialogue",
  "youtube_id": "dQw4w9WgXcQ", "internal_url": "/talk-shows/media-freedom-in-south-asia",
  "external_url": null, "external_source_name": null,
  "category": { }, "tags": [ ], "is_featured": true
}, {
  "id": 8, "slug": "radio-interview-on-research", "headline": "…", "mode": "external",
  "internal_url": null, "external_url": "https://example-outlet.com/watch/123", "external_source_name": "Example TV", "show_date": "2025-11-02"
} ], "meta": { }, "links": { } }
```
`GET /talk-shows/{slug}` (embed only) adds `description` (rich text + `content_media`), `youtube_url`, `embed_url` (`https://www.youtube-nocookie.com/embed/{id}`), `guests[]`, `hosts[]`, `related[]`, `seo`.

## 10. Publications

`GET /publications` — filters `filter[outlet]=slug`, `filter[category]`, `filter[year]`, `filter[featured]`; sort `-published_on`.
```json
{ "data": [ { "id": 15, "headline": "How Rivers Shape Migration", "outlet": { "name": "The Daily Example", "slug": "the-daily-example", "logo": { }, "website_url": "https://…" },
  "thumbnail": { }, "published_on": "2025-12-10", "description": "…", "original_url": "https://dailyexample.com/…", "category": { }, "is_featured": false } ] }
```
No detail endpoint in v1 (link-out only). `GET /publications/outlets` → `[ {name, slug, logo, count} ]`.

## 11. Research

`GET /research` — filters `filter[type]`, `filter[research_status]`, `filter[year]`, `filter[category]`, `filter[featured]`; sort `-publication_date`.
`GET /research/{slug}`:
```json
{ "data": { "id": 4, "slug": "climate-migration-bangladesh", "title": "…", "type": "paper", "research_status": "published",
  "abstract": { "type": "doc", "content": [] }, "content_media": {},
  "authors": [ { "name": "KM Dhrubo", "affiliation": "…", "orcid": null, "is_self": true } ],
  "venue": "Journal of …", "publication_date": "2025-06-30",
  "doi": "10.1234/abcd.2025.01", "doi_url": "https://doi.org/10.1234/abcd.2025.01",
  "citation": { "text": "Dhrubo, K. M. (2025). …", "bibtex": "@article{…}" },
  "external_url": null, "keywords": ["migration","climate"],
  "files": [ { "id": "01J…", "label": "Full paper (PDF)", "kind": "pdf", "size_bytes": 842311, "download_url": "https://api.kmdhrubo.com/api/v1/research/climate-migration-bangladesh/files/01J…/download" } ],
  "category": { }, "tags": [ ], "related": [ ], "seo": { } } }
```

## 12. Photography

- `GET /photography/albums` (filters category/year/featured) → album summaries with `cover`, `photo_count`.
- `GET /photography/albums/{slug}` → album + `photos[]` (paginated via `?page`, default 40).
- `GET /photography/photos` (filters album, category, featured; sort `-taken_at`) → grid items: `slug, title, caption, image(Media), width, height, album{slug,title}, is_featured`.
- `GET /photography/photos/{slug}` → full: `description, alt, location{name, lat?, lng?}` (coords only if `show_exact_location`), `taken_at`, `exif{camera,lens,iso,aperture,shutter_speed,focal_length}`, `credit`, `prev`, `next`, `seo`.

## 13. Achievements, Pages, Search, Contact, Newsletter

### `GET /achievements`
Filters `filter[type]`, `filter[year]`, `filter[featured]`. Response `data`: items `{id, slug, title, type, issuer, achieved_on, description, url, attachments:[{kind:image|document, media|url, label}] , is_featured}`; `meta.groups` = years present.

### `GET /pages/{slug}` → `{title, slug, template, content, content_media, updated_at, seo}`.

### `GET /search`
Query: `q` (2–100 chars, required), `type` ∈ `all|post|talk_show|publication|research|page` (default all), `sort` ∈ `relevance|-published_at`, `page`, `per_page` (default 10, max 25).
```json
{ "data": [ { "type": "post", "title": "Why Local Newsrooms Matter", "snippet": "…decade of <mark>newsrooms</mark> closing…", "url": "/blog/why-local-newsrooms-matter", "external": false, "published_at": "2026-02-01T06:00:00Z" },
            { "type": "publication", "title": "…", "snippet": "…", "url": "https://dailyexample.com/…", "external": true, "published_at": "…" } ],
  "meta": { "query": "newsrooms", "total": 14, "current_page": 1, "per_page": 10, "last_page": 2, "facets": { "post": 8, "talk_show": 2, "publication": 3, "research": 1, "page": 0 } } }
```
`snippet` contains only `<mark>` tags; everything else is escaped. Rate limited; `Cache-Control: no-store`.

### `GET /contact/options` → `{categories:[{value,label}], max_message_length:5000, turnstile_required:true}`

### `POST /contact`
```json
// request
{ "name": "Jane Roe", "email": "jane@example.org", "category": "media_inquiry", "subject": "Interview request", "message": "…", "consent": true,
  "turnstile_token": "0.abc…", "website": "" , "form_started_at": 1767000000 }
// 201
{ "data": { "id": "01J…", "status": "received", "message": "Thank you. Your message has been sent." } }
// 422
{ "error": { "code": "validation_failed", "message": "The given data was invalid.", "status": 422, "details": { "email": ["…"] }, "request_id": "…" } }
```
Validation: name 2–120; email RFC + DNS-optional; subject 3–200; message 10–5000; category in configured list; `consent` accepted; `website` (honeypot) must be empty; `form_started_at` at least 3 s before submit.

### Newsletter (when feature enabled; else 404)
- `POST /newsletter/subscribe` `{ "email": "…", "turnstile_token": "…" }` → `202 { "data": { "status": "pending", "message": "Check your inbox to confirm." } }` (always 202 to avoid email enumeration).
- `POST /newsletter/confirm` `{ "token": "…" }` → `200 { "data": { "status": "confirmed" } }` / `410 gone` if expired.
- `POST /newsletter/unsubscribe` `{ "token": "…" }` → `200`.

## 14. SEO Support Endpoints

- `GET /sitemap?page=1` → `{ "data": [ { "loc": "/blog/slug", "lastmod": "2026-02-02", "changefreq": "weekly", "priority": 0.7, "images": [ "https://…" ] } ], "meta": { "last_page": 1 } }` (≤ 5000 per page; excludes noindex, external-mode, unpublished).
- `GET /feed?limit=30` → posts with `content_html` (sanitised) for RSS/Atom generation.
- `GET /redirects` → `{ "data": [ { "from": "/old", "to": "/new", "status": 301 } ] }` (cached 5 min).

## 15. Analytics Collect

`POST /collect` (`Content-Type: text/plain` or JSON via `navigator.sendBeacon`)
```json
{ "t": "pageview", "p": "/blog/why-local-newsrooms-matter", "r": "https://www.google.com/", "q": "utm_source=newsletter&utm_medium=email", "ct": "post", "ci": 41, "ti": "Why Local Newsrooms Matter", "sw": 1440, "sid": "…optional cookie-mode id" }
```
Response `202 {}`. Always accepted; invalid/bot payloads silently dropped. Details: [ANALYTICS_SYSTEM.md](ANALYTICS_SYSTEM.md).

## 16. Preview

`GET /preview/{type}/{id}?expires=…&signature=…` with `Authorization: Bearer <preview token>` → same shape as the public detail endpoint regardless of status, `Cache-Control: no-store`, adds `"preview": true`.

## 17. Rate Limits

| Limiter | Limit | Key |
|---------|-------|-----|
| `api-read` | 120/min | ip |
| `search` | 30/min | ip |
| `contact` | 5/hour, 20/day | ip hash |
| `newsletter` | 5/hour | ip hash + email hash |
| `collect` | 120/min | ip hash |
| `preview` | 60/min | token |
Responses include `X-RateLimit-Limit/Remaining`, and `Retry-After` on 429. The Next.js server calls the API with a trusted `X-Forwarded-For` of the end user (Server Actions pass it explicitly) so limits apply per visitor, not per frontend server (allowlist trusted proxy).

## 18. Security Notes

Mass assignment guarded via `$fillable`; all inputs validated by Form Requests; outputs through API Resources (no raw model serialisation); no PII in public responses; contact/subscriber data never exposed; `public_email` only when configured. See [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md).

## 19. Internal (non-public) Endpoints

| Endpoint | Auth | Use |
|----------|------|-----|
| `POST https://kmdhrubo.com/api/revalidate` (Next) | HMAC header `X-Signature: sha256=…` over body + timestamp (5 min window) | Laravel → Next tag revalidation, body `{ "tags": ["post:slug","post-list"] }` |
| `GET /admin-api/analytics/{overview,realtime,timeseries,breakdown,content}` (admin host) | Session + `analytics.view` | Recharts island data |
| `POST /admin-api/media/upload` (admin host) | Session + `media.manage` | Chunked uploads from editor/media library |
