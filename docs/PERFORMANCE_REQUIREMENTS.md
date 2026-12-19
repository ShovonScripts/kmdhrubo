# Performance Requirements

**Purpose:** Budgets, strategies and verification for fast mobile and desktop experiences.
**Related:** [NON_FUNCTIONAL_REQUIREMENTS.md](NON_FUNCTIONAL_REQUIREMENTS.md), [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md), [BACKEND_ARCHITECTURE.md](BACKEND_ARCHITECTURE.md)

## 1. Targets

| Metric | Target (p75 field / lab mobile) |
|--------|---------------------------------|
| LCP | ≤ 2.5 s (lab ≤ 2.0 s on Moto G Power / Slow 4G profile) |
| INP | ≤ 200 ms |
| CLS | ≤ 0.1 (lab ≤ 0.02) |
| TTFB (cached HTML via CDN) | ≤ 200 ms; origin ≤ 600 ms |
| Lighthouse (mobile) | Performance ≥ 90, Accessibility ≥ 95, Best Practices ≥ 95, SEO ≥ 95 |
| Initial JS (home, gz) | ≤ 90 KB; article page ≤ 110 KB; lightbox/admin libs lazy |
| CSS (gz) | ≤ 25 KB |
| Fonts | ≤ 3 files above the fold, ≤ 90 KB total (WOFF2 variable, Latin subset) |
| Page weight (article, excl. video) | ≤ 800 KB on first load |
| API p95 | cached ≤ 150 ms; uncached list ≤ 500 ms; search ≤ 400 ms |
| Collect endpoint | ≤ 50 ms |

## 2. Frontend Strategy

- **Rendering:** SSR/ISR with `s-maxage` from CDN; HTML streamed; Server Components minimise client JS.
- **Images:** backend AVIF/WebP/JPEG variants; custom loader; explicit `width/height`; `sizes` accurate; LCP image `priority` + `fetchpriority="high"`; others `loading="lazy"`, `decoding="async"`; blur placeholders (≤ 1 KB).
- **Fonts:** `next/font` self-hosted, `display: swap`, `adjustFontFallback` to cut CLS, subset Latin, only used weights (Newsreader 400/500/italic 400; Inter 400/500/600).
- **JS:** dynamic imports for lightbox, ToC observer, share dialog; no heavy libs (no moment/lodash full); `next/script` none other than Turnstile (loaded on contact route only).
- **Third parties:** YouTube via facade (no iframe until click); Turnstile only on `/contact` & newsletter focus.
- **CSS:** Tailwind purge; no CSS-in-JS runtime.
- **Navigation:** `<Link prefetch>` for primary nav; no prefetch for long lists; View Transitions not used.
- **Layout stability:** reserved aspect ratios for media, embeds, ads (none); skeletons match final sizes.
- **Caching:** immutable hashed assets; pages cached by CDN with SWR.
- **Reduce main-thread work:** no large client state; filters are server-driven.

## 3. Backend & API Strategy

| Area | Approach |
|------|----------|
| Query optimisation | Eager loading (`with`), `select` needed columns, `withCount`, no N+1 (`Model::preventLazyLoading()` in non-prod, test fails on lazy loads), composite indexes per [DATABASE_DESIGN.md](DATABASE_DESIGN.md) §4, `EXPLAIN` review |
| Pagination | Offset pagination with max 50; cursor pagination for photo infinite-scroll lists (> 1,000) [V1.1] |
| Redis caching | Tagged response caches, settings, menus; cache stampede protection via `Cache::flexible()` / locks |
| HTTP caching | ETag/304, `Cache-Control` with `stale-while-revalidate`; Nginx `fastcgi_cache` for API GETs (key includes full URI; bypass for preview/authorization) — optional |
| PHP | OPcache enabled (`validate_timestamps=0` in prod, reset on deploy), JIT off/optional, PHP-FPM pool tuned (`pm=dynamic`, `max_children` per RAM), `composer install --optimize-autoloader --classmap-authoritative`, `config:cache`, `route:cache`, `event:cache`, `view:cache` |
| Serialisation | API Resources with preloaded relations; pre-rendered `toc`, `reading_time` stored |
| Queues | Heavy work (variants, indexing, notifications, rollups) always async |
| DB | `innodb_buffer_pool_size` ≈ 50–60 % of DB RAM share (e.g. 2 GB on 8 GB VPS), slow query log (`long_query_time=0.5`), nightly `ANALYZE` on analytics tables |
| Compression | Brotli at Nginx/CDN for HTML/JSON/CSS/JS/SVG |

## 4. Static vs Dynamic Matrix

See [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md) §2. Principle: everything public is **cacheable HTML**; only search and preview are dynamic.

## 5. CDN Strategy

Cloudflare (free) in front of `kmdhrubo.com` (cache HTML for anonymous with respect to origin `Cache-Control`; "Cache Everything" page rule only with care), `media.kmdhrubo.com` (long TTL, Polish/Mirage **off** — variants already optimised), `api.kmdhrubo.com` (respect `s-maxage` for GET; bypass for `/collect`, `/contact`, `/newsletter`, `/preview`). Purge by tag/URL after revalidation is **not required** due to short `s-maxage` + SWR; optional purge hook on publish. Origin shield: Nginx rate limits remain. Admin host: bypass cache, optional Cloudflare Access.

## 6. Admin Performance

Filament tables use indexed filters, `deferLoading`, pagination 25, avoid heavy relationship counts (cached counters or `withCount` only where visible). Dashboard widgets cached 60 s. Analytics dashboard reads aggregates. Media library paginated (60/page) with thumbnail variants.

## 7. Verification

| Tool | When |
|------|------|
| Lighthouse CI (3 runs median) on Home, Article, Blog list, Photography, Contact | Every PR to main (budgets assert) |
| WebPageTest (Slow 4G Moto G) | Pre-launch & monthly |
| CrUX / Search Console CWV | Post-launch weekly |
| `k6` load test | Pre-launch: 50 VUs on cached pages, 10 VUs on search/collect; target 0 errors, p95 within budget |
| Laravel Debugbar/Telescope (non-prod) + `preventLazyLoading` | Development |
| `bundle-analyzer` | Per release; budget check script fails CI > +10 % |

## 8. Performance Budget Enforcement

`lighthouserc.json` assertions for the metrics in §1; `size-limit` for JS bundles; PR template item "no new blocking resources". Regressions block release.
