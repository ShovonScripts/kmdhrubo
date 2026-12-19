# Public Website Specification

**Purpose:** Page-by-page specification of the public Next.js site.
**Related:** [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md), [API_SPECIFICATION.md](API_SPECIFICATION.md), [UI_UX_DESIGN_SYSTEM.md](UI_UX_DESIGN_SYSTEM.md)

## 1. Sitemap

```mermaid
flowchart TD
  H[/ Home/] --> A[/about/]
  H --> B[/blog/]
  B --> BP[/blog/slug/]
  B --> BC[/blog/category/slug/]
  B --> BT[/blog/tag/slug/]
  H --> T[/talk-shows/]
  T --> TD[/talk-shows/slug/]
  H --> P[/publications/]
  H --> R[/research/]
  R --> RD[/research/slug/]
  H --> PH[/photography/]
  PH --> AL[/photography/albums/slug/]
  PH --> PD[/photography/photos/slug/]
  H --> AC[/achievements/]
  H --> C[/contact/]
  H --> S[/search/]
  H --> PG[/slug static pages/]
```

## 2. Global Layout

- **Header:** wordmark left, primary nav (from `menus.header`), search icon, theme toggle. Sticky, hairline bottom border, hides on scroll-down/shows on scroll-up (reduced-motion: static).
- **Mobile:** full-screen menu sheet, focus-trapped, 44 px tap targets.
- **Footer:** short bio line, footer menu, social icons (monochrome), newsletter (if enabled), legal menu, copyright, RSS link.
- **Skip link** "Skip to content" first focusable element.
- **Breadcrumbs** on detail pages.

## 3. Pages

### 3.1 Home `/`
Sections rendered from CMS in order (see FR-HOME). Default order: Hero → Featured Articles (3 + 1 lead) → Latest Publications (6) → Featured Talk Shows (3) → Research Highlights (3) → Photography Highlights (6-image strip) → Achievements (4) → Selected Works (manual list) → Contact CTA → Newsletter.
Rendering: ISR (`revalidate = 3600`) + tag `home`.

### 3.2 About `/about`
Portrait + headline; biography (rich text); professional profile; education timeline; experience timeline; journalism career; research interests; areas of expertise (tag list); combined career timeline; CV download button (event `cv_download`); social/academic profile links. Person JSON-LD.

### 3.3 Blog `/blog`
Lead featured post, filter bar (category chips, tag dropdown, year), 12-per-page grid/list, pagination via `?page=`. Category/tag routes are indexable; filter-combination query URLs are `noindex,follow` with canonical to base.

### 3.4 Article `/blog/[slug]`
Order: breadcrumb → category eyebrow → title → subtitle → byline/date/reading time → featured image with caption/credit → optional ToC → body (custom renderer) → tags → share bar → author card → related posts (3) → prev/next.
Reading column 680 px max (`ch`-based), wide figures may extend to 960 px. Progress bar (thin 2 px, monochrome) optional on desktop.
Events: `article_read` at 75 % scroll + dwell threshold.

### 3.5 Talk Shows `/talk-shows`, `/talk-shows/[slug]`
Grid cards with thumbnail, headline, date, program/outlet. Card behavior by mode:
- **embed:** link to internal detail page (video player, description, guests, host, related).
- **external:** whole card links to `external_url` in a new tab with a "↗" indicator and `rel="noopener noreferrer"`. External-mode items have **no internal URL**: the detail route returns 404 for them and the sitemap excludes them.

### 3.6 Publications `/publications`
Table-like editorial list: outlet logo/name, headline, date, short description, "Read at {Outlet} ↗". Filters: outlet, category, year. Click-through event `outbound_click` recorded via beacon (no redirect hop).

### 3.7 Research `/research`, `/research/[slug]`
List grouped by type/year with filters; detail shows abstract, authors, venue, DOI link, citation block (copy), files (download), external link, keywords, related. Interests and academic profile links shown on list header.

### 3.8 Photography `/photography`
Tabs: Featured · Albums · All photos. Masonry grid with `next/image` (blur placeholders), lightbox viewer. Album page with description and photos. Photo detail page: large image, caption, location, date, EXIF subset, credit, prev/next in album, ImageObject JSON-LD.

### 3.9 Achievements `/achievements`
Year-grouped list with type filter, issuer, optional media thumbnails; detail via modal/anchor (no separate URL in MVP).

### 3.10 Contact `/contact`
Form per FR-CONTACT; side column with email (obfuscated render), social links, response-time note. Success state replaces form with confirmation. Server Action posts to API (see [API_SPECIFICATION.md](API_SPECIFICATION.md)).

### 3.11 Search `/search?q=&type=&page=`
Search input autofocus, type tabs (All, Articles, Talk shows, Publications, Research, Pages), results with type label, snippet, date. `noindex`.

### 3.12 Static Pages `/[slug]`
Privacy Policy, Terms, Colophon, custom. Reserved slug list prevents collisions with app routes.

### 3.13 System Pages
404 (editorial copy + search box + latest posts), 500, offline-friendly error, `/rss.xml`, `/sitemap.xml`, `/robots.txt`.

## 4. Shared Components

Card variants (lead, standard, compact, media, publication row), pagination, filter chips, empty states, skeleton loaders, share bar, breadcrumb, author card, newsletter form, theme toggle, lightbox, video facade, copy-to-clipboard button. See [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md) §5.

## 5. Content States

Empty lists show a concise editorial empty state (never lorem). Missing optional fields collapse their containers (no empty gaps).
