# SEO Strategy

**Purpose:** Specify metadata, structured data, sitemaps, feeds, redirects, canonicalisation and indexing policy.
**Related:** [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md) §7, [API_SPECIFICATION.md](API_SPECIFICATION.md) §14

## 1. Goals

1. Rank for the owner's name + professional facets ("KM Dhrubo journalist", "…researcher").
2. Rich results for articles and person knowledge panel signals.
3. Clean, stable URLs; no duplicate content.
4. Truthful structured data only.

## 2. Metadata Resolution Order

`item seo_meta` → `module default (settings seo.defaults.{module})` → `global default`. Title template `%s — KM Dhrubo` (home: `KM Dhrubo — Journalist, Researcher, Author`). Description fallback: excerpt → first 155 chars of `content_text`. OG image fallback: featured image → module default → site default (1200×630 generated variant). Admin shows live SERP/OG preview and flags: title > 60, description > 160, missing image alt, missing OG image.

Per-page output: `<title>`, meta description, canonical (absolute, https, no trailing slash, no tracking params), `robots`, Open Graph (`og:type` article/website/profile, `og:title`, `og:description`, `og:url`, `og:image` + width/height/alt, `og:site_name`, `og:locale=en_US`, article published/modified/author/section/tag), Twitter (`summary_large_image`, `twitter:site` if configured), `alternate` RSS link, `theme-color`.

## 3. Structured Data (JSON-LD)

| Page | Schema | Notes |
|------|--------|-------|
| Site-wide (home) | `WebSite` with `SearchAction` (`/search?q={search_term_string}`), `Person` (the owner) | `sameAs` = social + academic profile URLs actually configured; `jobTitle` from designations; `image` portrait; **no fabricated awards/affiliations** |
| About | `ProfilePage` + `Person` (`alumniOf` from education, `worksFor` only if current employer set, `knowsAbout` from expertise) | Only fields present in CMS |
| Article | `Article` (or `NewsArticle` if post flagged "news" [FUTURE]) | `headline` (≤110), `description`, `image[]`, `datePublished`, `dateModified`, `author` (Person ref), `publisher` (Person or `Organization` only if an organisation is configured), `mainEntityOfPage`, `articleSection`, `keywords`, `wordCount`, `timeRequired` |
| Blog/category lists | `CollectionPage` + `BreadcrumbList` | |
| Talk show (embed) | `VideoObject` (name, description, thumbnailUrl, uploadDate = show_date, `embedUrl`) | Only embed mode; no `contentUrl` (not owned) |
| Research | `ScholarlyArticle` for paper/published types **with** real DOI/venue; otherwise `CreativeWork` | `identifier` DOI as PropertyValue |
| Photo | `ImageObject` (contentUrl, caption, creator, `contentLocation` only if public) ; Album → `ImageGallery` | |
| Publications list | `ItemList` of `ListItem` url=original (optional) | no per-item `Article` markup claiming the owner's site as publisher |
| Detail pages | `BreadcrumbList` | matches visible breadcrumbs |
| Contact | `ContactPage` | |
Rules: JSON-LD must reflect visible content; validated in CI with schema.org validator fixtures (structural checks) and manually with Google's Rich Results Test before launch; `jsonLd` builder lives in `lib/seo/jsonld.ts` with unit tests.

## 4. URL & Slug Policy

| Content | URL |
|---------|-----|
| Post | `/blog/{slug}` |
| Category / Tag | `/blog/category/{slug}`, `/blog/tag/{slug}` |
| Talk show (embed) | `/talk-shows/{slug}` |
| Research | `/research/{slug}` |
| Album / Photo | `/photography/albums/{slug}`, `/photography/photos/{slug}` |
| Static page | `/{slug}` |
Slugs: lowercase ASCII, hyphen-separated, ≤ 80 chars, stop-words kept, transliteration of non-Latin characters via `Str::slug`. Slug change → automatic 301 (`redirects.is_auto=1`); chain collapsing (A→B→C becomes A→C); deleted content → 410 if `redirects` entry set, else 404.
Trailing slash: **none** (Next `trailingSlash:false`); uppercase → 308 to lowercase; `http→https`, `www→apex` at Nginx.

## 5. Canonicals & Indexing Rules

| Case | Rule |
|------|------|
| Paginated lists (`?page=2`) | Self-canonical, `index,follow`; `rel=prev/next` not used |
| Filter query combos (`?year=…&tag=…`) | `noindex,follow`, canonical to base list |
| `/search` | `noindex,follow` |
| Preview/draft | `noindex,nofollow`, `X-Robots-Tag` |
| External-mode talk shows / publications | No internal pages; excluded from sitemap |
| Items with `robots_index=false` | `noindex` + excluded from sitemap & search index |
| Admin & API hosts | `X-Robots-Tag: noindex, nofollow` on all responses; `robots.txt` disallow all |
| 404 pages | Real 404 status |

## 6. Sitemap

`/sitemap.xml` (Next `sitemap.ts`, sitemap index when > 5,000 URLs via `generateSitemaps`) built from `GET /api/v1/sitemap`. Includes static routes, posts, categories/tags with ≥ 1 item, talk shows (embed), research, albums, photos, pages. `lastmod` = `updated_at` of the content (not build time). Image entries for posts/photos (`image:image`). `priority/changefreq` omitted unless useful (Google ignores) — included as hints only on home/blog. Regenerated through ISR tag `sitemap`; `ping` not needed (use Search Console submission).

## 7. robots.txt

```
User-agent: *
Allow: /
Disallow: /search
Disallow: /api/
Sitemap: https://kmdhrubo.com/sitemap.xml
```
AI-crawler policy is a **configurable setting** (`seo.robots_ai_policy`: allow / disallow GPTBot, CCBot, etc.), default allow-search-only decision left to the owner (OQ).

## 8. Feeds

`/rss.xml` RSS 2.0 with `content:encoded` (sanitised derived HTML), `atom:link rel=self`, enclosure for featured image, 30 latest posts, `lastBuildDate`. Optional `/feed.json` (JSON Feed 1.1) [V1.1]. `<link rel="alternate" type="application/rss+xml">` in head.

## 9. Internal Linking & Content Hygiene

Related posts, category/tag hubs, breadcrumbs, "Latest" modules on home/footer, inline link suggestions in the editor (search own content — [V1.1]), author card linking to About. Images: alt text enforced at publish; filenames from slugs; `width/height` set; lazy-loading below the fold; LCP image `priority`. Headings follow single-H1 rule. `hreflang` not used (English only).

## 10. Redirect Management

Admin CRUD + CSV import/export; match on exact path (query ignored unless configured), case-insensitive; types 301/302/307/308/410; loop detection on save; hit counter; applied in Next middleware (cached list) and Laravel (for `api`/`admin` hosts not needed). Redirect from legacy domain/paths documented at launch.

## 11. Technical SEO Checklist (pre-launch)

- [ ] Valid title/description on all templates; unique per page
- [ ] Canonicals correct; no soft-404s
- [ ] Sitemap submitted to Google Search Console & Bing Webmaster Tools; domain property verified (DNS)
- [ ] Rich Results Test passes for Article, Person, VideoObject, Breadcrumb
- [ ] Lighthouse SEO ≥ 95; mobile-friendly; CWV green
- [ ] Social share debugger checks (Facebook, LinkedIn, X) OK
- [ ] HTTPS everywhere, HSTS; single canonical host
- [ ] `robots.txt` live; staging is `noindex` + basic-auth

## 12. Monitoring

Search Console (coverage, CWV), site-level 404/redirect-hit reports in admin (top 404 paths aggregated from analytics `pageview` events with `status=404` custom prop), quarterly content audit widget (missing meta/alt).
