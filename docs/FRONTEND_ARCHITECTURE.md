# Frontend Architecture (Next.js App Router)

**Purpose:** Specify the structure, rendering strategy, data layer, caching, SEO integration and component architecture of `kmdhrubo.com`.
**Related:** [API_SPECIFICATION.md](API_SPECIFICATION.md), [THEME_SYSTEM.md](THEME_SYSTEM.md), [SEO_STRATEGY.md](SEO_STRATEGY.md), [PERFORMANCE_REQUIREMENTS.md](PERFORMANCE_REQUIREMENTS.md)

## 1. Stack

Next.js (App Router, latest stable; verify per ADR-014) · React · TypeScript (`strict`) · Tailwind CSS 4 · `next-themes` · `zod` (API response validation) · `lucide-react` · `yet-another-react-lightbox` or custom lightbox (decision at build; must meet a11y spec) · Vitest + React Testing Library · Playwright.

## 2. Rendering Strategy

| Route | Strategy | Revalidation |
|-------|----------|--------------|
| `/` | ISR | tag `home`, 1 h fallback |
| `/about` | ISR | tag `profile`, 1 d |
| `/blog` (+ category/tag) | ISR, `searchParams` for page → dynamic segments cached per page via fetch tags | tags `posts`, `post-list` |
| `/blog/[slug]` | SSG for latest N (`generateStaticParams`) + ISR on demand | tag `post:{slug}` |
| `/talk-shows`, `/publications`, `/research`, `/photography`, `/achievements` | ISR | tags per type |
| `/research/[slug]`, `/talk-shows/[slug]`, album/photo pages | ISR on demand | tag `{type}:{slug}` |
| `/search` | Dynamic (no-store) | — |
| `/contact` | Static shell + Client form + Server Action | — |
| `/[slug]` static pages | ISR | tag `page:{slug}` |
| `/sitemap.xml`, `/rss.xml`, `/robots.txt` | Route handlers / metadata files, ISR 1 h | tag `sitemap` |
| Draft preview | Draft Mode (dynamic, `no-store`) | — |

**Server Components by default.** Client Components only for: theme toggle, mobile menu, filters (URL-state), lightbox, share/copy buttons, contact & newsletter forms, search box, video facade, reading-progress bar, analytics tracker, table of contents active-state.

## 3. Folder Structure

```
frontend/
├─ app/
│  ├─ layout.tsx                  # root: fonts, ThemeProvider, Header/Footer, Tracker
│  ├─ globals.css                 # tokens, prose-editorial
│  ├─ page.tsx                    # Home
│  ├─ not-found.tsx  error.tsx  global-error.tsx  loading.tsx
│  ├─ about/page.tsx
│  ├─ blog/
│  │  ├─ page.tsx
│  │  ├─ [slug]/page.tsx  opengraph-image.tsx (optional)
│  │  ├─ category/[slug]/page.tsx
│  │  └─ tag/[slug]/page.tsx
│  ├─ talk-shows/{page.tsx,[slug]/page.tsx}
│  ├─ publications/page.tsx
│  ├─ research/{page.tsx,[slug]/page.tsx}
│  ├─ photography/
│  │  ├─ page.tsx
│  │  ├─ albums/[slug]/page.tsx
│  │  └─ photos/[slug]/page.tsx
│  ├─ achievements/page.tsx
│  ├─ contact/{page.tsx,actions.ts}
│  ├─ search/page.tsx
│  ├─ [slug]/page.tsx             # static CMS pages (reserved-slug guard)
│  ├─ rss.xml/route.ts
│  ├─ sitemap.ts   robots.ts   manifest.ts
│  └─ api/
│     ├─ revalidate/route.ts      # HMAC-verified webhook
│     ├─ draft/route.ts  draft/disable/route.ts
│     └─ health/route.ts
├─ components/
│  ├─ layout/ (Header, MobileMenu, Footer, Breadcrumbs, SkipLink)
│  ├─ ui/ (Button, Chip, Pagination, Card*, Skeleton, EmptyState, Toast)
│  ├─ content/ (PostCard, PublicationRow, TalkShowCard, ResearchItem, AchievementItem, PhotoGrid)
│  ├─ article/ (ArticleHeader, ShareBar, TableOfContents, AuthorCard, RelatedPosts)
│  ├─ renderer/ (RichTextRenderer, nodes/*, marks/*)
│  ├─ media/ (ResponsiveImage, VideoFacade, YoutubeEmbed, Lightbox)
│  ├─ forms/ (ContactForm, NewsletterForm, TurnstileWidget)
│  ├─ home/ (sections registry + one component per section type)
│  ├─ seo/ (JsonLd, buildMetadata)
│  └─ analytics/ (Tracker.tsx)
├─ lib/
│  ├─ api/ (client.ts, endpoints/*.ts, schemas/*.ts (zod), types.ts)
│  ├─ seo/ (metadata.ts, jsonld.ts)
│  ├─ richtext/ (schema-types.ts, toc.ts, readingTime.ts)
│  ├─ image/ (loader.ts)
│  ├─ format/ (date.ts, url.ts)
│  └─ env.ts                      # validated env (zod)
├─ styles/ (prose-editorial.css)
├─ tests/ (unit, e2e, fixtures)
├─ public/ (favicons, static assets)
├─ next.config.ts   tailwind/postcss config   tsconfig.json   .env.example
```

## 4. Data Layer

```ts
// lib/api/client.ts (concept)
export async function apiGet<T>(path: string, opts: { schema: ZodType<T>, tags: string[], revalidate?: number, params?: Record<string,string|number|undefined> }): Promise<T>
```
- Server-only (`import 'server-only'`) base URL `API_BASE_URL` (internal URL when possible, e.g. `http://127.0.0.1:8000` via Nginx upstream or public HTTPS).
- Uses `fetch` with `next: { tags, revalidate }`; sets `Accept: application/json`, `User-Agent: kmdhrubo-web`.
- Responses validated with zod; on validation failure log + throw to `error.tsx`.
- 404 from API → `notFound()`.
- Timeouts 5 s (AbortController); retries: 1 on network error (idempotent GET).
- Mutations (contact, newsletter) via **Server Actions** calling the API server-side (Turnstile token verified by API); client never needs the API origin except for analytics beacon.
- Analytics beacon hits `https://api.kmdhrubo.com/api/v1/collect` directly (CORS allowlist for `https://kmdhrubo.com`).

## 5. Rich Text Rendering

`RichTextRenderer` (Server Component) maps ProseMirror JSON → React.
- Node map: `paragraph, heading(1-6), bulletList, orderedList, listItem, blockquote, codeBlock, horizontalRule, hardBreak, image (figure), youtube, video, embed(link card), table(+row/header/cell)`.
- Mark map: `bold, italic, underline, strike, code, link, textStyle(color token), highlight(token)`; links external → `rel="noopener noreferrer nofollow?"` (nofollow configurable; default `noopener noreferrer`, `target=_blank` for external).
- Images use `ResponsiveImage` with `media` variants embedded in node attrs (id, alt, caption, align, width) and resolved from API-provided `media` map to avoid extra requests.
- Unknown node → logged + skipped (never raw HTML).
- Heading ids generated via slugger for ToC; ToC computed server-side from JSON.
- Parity guarantee: shared fixtures in `/docs`-referenced JSON test files rendered by both PHP renderer (backend) and React renderer; snapshot structural equivalence (see [TESTING_STRATEGY.md](TESTING_STRATEGY.md)).

## 6. Images

Backend generates responsive variants (AVIF/WebP/JPEG at 320/640/960/1280/1920 w). `ResponsiveImage` uses `next/image` with a **custom loader** (`lib/image/loader.ts`) that maps requested width → nearest variant URL, so Next's server-side optimizer is bypassed (`images.loader='custom'`) to spare VPS CPU. Props: `width/height` from API (prevents CLS), `sizes`, `priority` for LCP image, `placeholder="blur"` using API-supplied tiny `blurDataURL` (≤ 1 KB base64).

## 7. Metadata & SEO Integration

- Every `page.tsx` exports `generateMetadata` using `buildMetadata(entity.seo, defaults)`; fields: title template `%s — KM Dhrubo`, description, canonical (absolute), robots, OG (type `article`/`website`, image 1200×630), Twitter `summary_large_image`.
- JSON-LD rendered via `<JsonLd data={…}/>` (`<script type="application/ld+json">`, content serialized with `<` escaped).
- `app/sitemap.ts` fetches `/api/v1/sitemap` (paged) → entries with `lastModified`; excludes noindex and external-mode talk shows.
- `app/robots.ts` returns rules + sitemap URL; disallows `/search`, `/api/`, preview.
- RSS route handler proxies `/api/v1/feed` or builds from posts list; `Content-Type: application/rss+xml`.
- Redirects: Next `middleware.ts` consults a cached redirects map (`/api/v1/redirects`, refreshed every 5 min via tag `redirects`) — edge-safe lookup, 301/302/410.

## 8. Error, Loading, Empty States

- `error.tsx` per segment (friendly, retry button, no stack traces); `global-error.tsx` fallback.
- `loading.tsx` with skeletons for list routes (Suspense streaming for below-the-fold sections like related posts).
- `not-found.tsx` with search and latest posts.
- API outage → serve stale cache; if none, branded 503 view.

## 9. Environment Variables (frontend)

| Name | Scope | Purpose |
|------|-------|---------|
| `NEXT_PUBLIC_SITE_URL` | public | Canonical base URL |
| `NEXT_PUBLIC_API_URL` | public | Used only by tracker beacon |
| `NEXT_PUBLIC_TURNSTILE_SITE_KEY` | public | Contact widget |
| `API_BASE_URL` | server | Server fetch base |
| `PREVIEW_API_TOKEN` | server | Sanctum token (`preview:read`) |
| `REVALIDATE_SECRET` | server | HMAC for revalidate webhook |
| `DRAFT_SECRET` | server | Draft mode entry |

Full list: [ENVIRONMENT_CONFIGURATION.md](ENVIRONMENT_CONFIGURATION.md).

## 10. Revalidation Flow

```mermaid
sequenceDiagram
  participant Admin
  participant Laravel
  participant Queue
  participant Next
  Admin->>Laravel: Publish post
  Laravel->>Queue: RevalidateFrontend(tags)
  Queue->>Next: POST /api/revalidate (HMAC, tags[])
  Next->>Next: verify signature, revalidateTag(...)
  Next-->>Queue: 200
```

Tag taxonomy: `home`, `profile`, `posts`, `post-list`, `post:{slug}`, `talk-shows`, `talk-show:{slug}`, `publications`, `research`, `research:{slug}`, `photography`, `album:{slug}`, `photo:{slug}`, `achievements`, `page:{slug}`, `menus`, `settings`, `redirects`, `sitemap`.

## 11. Client Behaviour Details

- **Filters:** URL search-param driven (`useSearchParams` + `router.replace`), server re-render; no client data fetching.
- **Lightbox:** dynamic import on first interaction.
- **Video facade:** thumbnail + play button; on click swaps in `youtube-nocookie.com` iframe (`allow` minimal, `referrerpolicy="strict-origin-when-cross-origin"`, `loading="lazy"`).
- **Tracker:** see [ANALYTICS_SYSTEM.md](ANALYTICS_SYSTEM.md) §4; mounted as Client Component using `usePathname` for SPA navigations; no-ops on `navigator.doNotTrack === '1'` if setting enabled, in Draft Mode, and on admin-flagged sessions.
- **Security headers:** set in `next.config.ts` `headers()` (CSP with nonce for inline JSON-LD/theme script, `frame-src youtube-nocookie.com challenges.cloudflare.com`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`). See [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md).

## 12. Responsive Behaviour

Mobile-first Tailwind utilities; container queries for cards; images use `sizes` aligned with grid; header/menus per [UI_UX_DESIGN_SYSTEM.md](UI_UX_DESIGN_SYSTEM.md) §10; no horizontal scroll at 320 px (tables get scroll wrappers).
