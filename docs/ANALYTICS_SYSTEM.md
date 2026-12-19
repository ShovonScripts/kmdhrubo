# First-Party Analytics System

**Purpose:** Privacy-minimising analytics: tracking script, collection, identification, sessions, aggregation, retention, API and dashboard.
**Related:** [DATABASE_DESIGN.md](DATABASE_DESIGN.md) §2.7, [API_SPECIFICATION.md](API_SPECIFICATION.md) §15, [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md), [ADMIN_CMS_SPECIFICATION.md](ADMIN_CMS_SPECIFICATION.md)

## 1. Requirements

| ID | Requirement | P |
|----|-------------|---|
| ANA-01 | Collect pageviews, engagement time, scroll depth (25/50/75/100), outbound clicks, downloads (CV, research files), searches | M |
| ANA-02 | Cookieless by default; optional consent-gated first-party cookie for returning-visitor accuracy | M |
| ANA-03 | No raw IP, no user names/emails, no fingerprinting beyond the daily-salted hash | M |
| ANA-04 | Geo: country (always), region (default on), city (**off by default**, setting) | M |
| ANA-05 | Bot filtering (UA list, headless signals, datacenter ASNs optional, rate/behaviour heuristics) | M |
| ANA-06 | Sessions: 30-min inactivity window | M |
| ANA-07 | UTM + referrer classification | M |
| ANA-08 | Daily aggregation; configurable retention | M |
| ANA-09 | Realtime view (last 5 min) | M |
| ANA-10 | Dashboard with Recharts, date range & comparison | M |
| ANA-11 | Exclude admin's own visits (logged-in admin cookie flag set on admin host + `?no_track` toggle) and Draft Mode | M |
| ANA-12 | Respect Do-Not-Track / Global Privacy Control (setting default **on**) | M |

## 2. Privacy Model

```mermaid
flowchart LR
  B[Browser beacon] --> N[Nginx/Laravel]
  N -->|ip, UA in memory only| H[Hasher + Geo + UA parser]
  H -->|discard ip| R[(Redis buffer)]
  H --> G[country/region/city]
  R --> W[Worker → MySQL]
```

| Data point | Stored? | How |
|------------|---------|-----|
| IP address | **No** | Read from `X-Forwarded-For` (trusted proxy), used for geo + hash, then dropped. Never logged by the analytics route (Nginx `access_log off;` for `/api/v1/collect`; app logger excludes it) |
| Visitor ID | Yes (hash) | `visitor_hash = first 16 bytes hex of HMAC-SHA256(daily_salt, ip ‖ user_agent ‖ site_id)`. Salt rotates **daily at 00:00 UTC**; salts older than 48 h are **deleted** → hashes cannot be re-derived or linked across days |
| Session ID | Yes | `session_key = HMAC(daily_salt, visitor_hash ‖ session_window_start)`; new session after 30 min idle |
| User agent | Parsed fields only | browser, major version, OS, device type; raw UA discarded |
| Geo | Country (ISO-2), region name, city (opt-in) | MaxMind GeoLite2 local DB lookup; coarse only |
| Referrer | Host + classified type; path stripped for external hosts | Full referrer URL not stored |
| Page path | Yes | Query string stripped except whitelisted UTM keys; hash fragments dropped; emails/tokens in paths rejected by pattern |
| Cross-site | No | No third-party scripts, no ad IDs |

**Consequence (documented trade-off):** in default mode a person visiting on two different days counts as two visitors; "returning visitors" within the **same day** (multiple sessions) are measured; multi-day returning is available only in **cookie mode**. The dashboard labels the metric accordingly.

### Cookie mode (optional, `analytics.cookie_mode=true`)
Sets first-party cookie `kmd_vid` (random 128-bit, `SameSite=Lax; Secure; Max-Age=13 months`) **only after consent** via a minimal consent banner (Accept/Decline equally prominent, monochrome). `sid` sent in beacon; `is_returning` derived. Declining or DNT → cookieless path. Consent choice stored in `localStorage` (`kmd_consent`) and cookie-free.

### Legal posture
Defaults designed to avoid personal-data processing beyond anonymised aggregates; **not legal advice** (ASM-09, OQ-05). Provide: Privacy Policy page template (see §11), documented retention, data-subject contact route, and a setting to disable analytics entirely.

## 3. Event Model

| `t` (type) | Trigger | Fields |
|------------|---------|--------|
| `pageview` | Initial load + each SPA route change | path, referrer (first only), UTM (first only), title, content_type/id, screen width class |
| `engagement` | `visibilitychange→hidden`, `pagehide`, route change | active_seconds (visible & interacted time, capped 1800), max scroll depth |
| `outbound_click` | Click on external `<a>` | `props.host`, `props.kind` (publication/talk_show/social/other), path |
| `file_download` | Click on research/CV link | `props.file`, kind |
| `cv_download` | CV button | — |
| `search` | Search results shown | `props.q_len`, `props.results` (query text **not** stored here; aggregated separately in `search_queries` with normalisation, no session link) |
| `custom` | Future | name + ≤ 5 props |

`content_type/id` are provided by the frontend from the already-loaded entity (`post|talk_show|research|album|photo|page|publication`), allowing per-content stats.

Engagement metric (replaces bounce): a session is **engaged** if ≥ 10 s active time **or** ≥ 2 pageviews **or** a conversion-type event (cv_download, outbound_click, contact view→submit). `bounce_rate = 1 − engaged_sessions / sessions` (shown with the definition tooltip).

## 4. Tracking Script (`/t.js`, < 2 KB gz)

Served from `kmdhrubo.com` (Next.js `Tracker` component, bundled — not an external script) to avoid ad-blocker lists keyed on third-party domains and to keep CSP simple. Behaviour:

```
init: if (DNT/GPC && respect) || draftMode || adminFlag → return
send(pageview) via navigator.sendBeacon(API/collect, JSON blob) fallback fetch keepalive
track: IntersectionObserver sentinels for scroll depth; visibility + pointer/keyboard activity timer for active seconds
SPA: on pathname change → send engagement for previous + pageview for new
outbound/download: delegated click listener
payload ≤ 1 KB; no cookies (default); no localStorage in default mode
```
CORS: `Access-Control-Allow-Origin: https://kmdhrubo.com`. Endpoint accepts `text/plain` (simple request, no preflight).

## 5. Ingestion Pipeline

```mermaid
sequenceDiagram
  participant B as Browser
  participant C as CollectController
  participant R as Redis
  participant W as Worker (analytics queue)
  participant DB as MySQL
  B->>C: POST /api/v1/collect (202 immediately)
  C->>C: validate schema, size, origin, bot checks
  C->>C: resolve ip→geo, UA→device, compute visitor_hash/session_key
  C->>R: RPUSH analytics:buffer (event JSON, no IP)
  C->>R: SETEX analytics:rt:{session_key} 300 (realtime)
  W->>R: every minute LPOP batch (≤ 1000)
  W->>DB: upsert session, bulk insert events (idempotent by event_uid)
```
- Bot filtering: `jaybizzle/crawler-detect` + custom rules (empty/short UA, `HeadlessChrome`, no `Accept-Language`, known monitoring agents), optional ASN datacenter list, impossible payloads (no sendBeacon timing), rate > 60 events/min/hash. Dropped silently (`202`).
- Internal traffic: `Referer`/origin must match allowed host; admin flag cookie `kmd_no_track=1` (set from admin) respected client-side.
- Idempotency: client-generated `eid` (8 random bytes) + `session_key` dedup in Redis `SETNX 10 min`.
- Failure: if Redis down, route returns 202 and drops (analytics must never impact UX).
- Clock: server time authoritative (`occurred_at = now()` UTC).

## 6. Sessions

- `session_key` computed server-side; first event creates `analytics_sessions` row with landing path, referrer/UTM, geo, device.
- Subsequent events within 30 min update `last_seen_at`, `pageviews`, `exit_path`, `duration_seconds` (sum of active seconds + inter-page timing capped), `engaged`.
- Midnight UTC crossing: new salt ⇒ new visitor/session (documented edge: sessions spanning midnight split).

## 7. Aggregation

| Job | Output |
|-----|--------|
| Hourly `analytics:rollup --hour` | Recompute today into `analytics_daily_summaries`, `analytics_dimension_daily`, `analytics_content_daily` (idempotent `INSERT … ON DUPLICATE KEY UPDATE`) |
| Daily `--day` | Finalise yesterday; mark immutable |
| Queries | Dashboard reads aggregates for ranges ≥ 2 days; raw tables only for **realtime** and "today" |
Metrics: visitors = `COUNT(DISTINCT visitor_hash)` per day (summed over days for range → labelled "Visitors (daily unique, summed)"; true multi-day unique is **not** available in cookieless mode; cookie-mode adds `unique_cookie_visitors`). Sessions, pageviews, avg session duration = total_duration / sessions, engaged rate, new vs returning (cookie mode) or "same-day returning" (cookieless).

## 8. Retention & Housekeeping

| Data | Default | Setting |
|------|---------|---------|
| `analytics_events` | 90 days | `analytics.retention.events_days` (min 7) |
| `analytics_sessions` | 90 days | `analytics.retention.sessions_days` |
| Daily aggregates | 25 months | `analytics.retention.aggregates_months` |
| Salts | 48 h | fixed |
| `search_queries` | 180 days | setting |
`analytics:purge` deletes in chunks of 5,000 with sleep to avoid lock contention. "Delete all analytics" admin action (Super Admin) with confirmation + activity log.

## 9. Analytics API (admin, session-authenticated)

Base `https://admin.kmdhrubo.com/admin-api/analytics`. All accept `from`, `to` (dates in site timezone), `compare=previous|year`, `tz`.

| Endpoint | Returns |
|----------|---------|
| `GET /overview` | totals + deltas: visitors, sessions, pageviews, avg duration, engaged rate/bounce, new vs returning |
| `GET /timeseries?metric=pageviews&interval=day|hour` | `[ {t, value, compare_value?} ]` |
| `GET /breakdown?dimension=country|region|city|device|browser|os|referrer_type|referrer_host|utm_campaign|landing|exit&limit=` | `[ {value, visitors, sessions, pageviews, share} ]` |
| `GET /content?type=post|talk_show|publication|research|page|all&sort=views` | top content with views, unique, avg read time, engaged % |
| `GET /realtime` | `{ active_sessions, last_30min_series, recent_pageviews:[{path,title,country,device,ago_seconds}], top_pages_now }` (cache 5 s; polled every 10 s) |
| `GET /outbound` | top outbound hosts/publications clicked |
| `GET /search-terms` | top searches, zero-result searches |
Example:
```json
GET /overview?from=2026-03-01&to=2026-03-31&compare=previous
{ "data": { "visitors": { "value": 8421, "previous": 7010, "delta_pct": 20.1 },
  "sessions": { "value": 9930, "previous": 8102, "delta_pct": 22.6 },
  "pageviews": { "value": 19844, "previous": 16670, "delta_pct": 19.0 },
  "avg_session_seconds": { "value": 142, "previous": 131 },
  "engaged_rate": { "value": 0.58, "previous": 0.55 }, "bounce_rate": { "value": 0.42, "previous": 0.45 },
  "returning": { "mode": "same_day", "value": 0.07 } } }
```

## 10. Dashboard (Recharts island)

| Section | Visualisation (grayscale ramps, dash patterns, labelled) |
|---------|---------------|
| KPI row | Stat cards with sparkline + delta (▲/▼ text with sign) |
| Traffic over time | Area/line chart, day/hour toggle, compare overlay (dashed) |
| Realtime | Active sessions counter, 30-min bar chart, live list of recent pageviews |
| Geography | Ranked bar list by country (flag emoji avoided; ISO code + name), region/city tables. World map **optional** [V1.1] using simple SVG choropleth in grayscale |
| Sources | Horizontal bars by referrer type; top referrers; campaign table (UTM) |
| Devices | Donut (patterned) or bars: device type, browser, OS |
| Content | Tables: top pages, posts, talk shows, publications (outbound clicks), research (downloads); landing & exit pages; avg read time; engagement % |
| Filters | Date presets (Today, 7d, 30d, 90d, Custom), compare toggle, content-type filter |
| Export | CSV of current table (`analytics.export`) |
Accessibility: charts have text summaries + data table toggle. Theme-aware via CSS variables.

Implementation: `resources/js/analytics-dashboard/` (React + Recharts + TanStack Query), built with Vite as a separate entry, mounted by `AnalyticsDashboardPage` Blade view; reads JSON from the API above (CSRF-protected same-origin session).

## 11. Privacy Policy Specification (page content outline)

Must state: what is measured and why; no cookies by default; IP handled transiently and not stored; daily-rotating hashes; geographic granularity; retention periods; third parties (none for analytics; Turnstile on contact form; YouTube embeds load only after play via nocookie domain; Telegram used for owner notifications of contact messages — message data transferred to Telegram); contact form data usage and retention (default 24 months); newsletter data; user rights and contact method; how to opt out (DNT/GPC, setting, cookie-mode decline); last updated date. Stored as system page `privacy` editable in CMS.

## 12. Performance & Scale

Ingest ≤ 50 ms (buffered). 5M events/month ≈ 2 inserts/sec avg; batching handles bursts. Rollups use set-based SQL. Dashboard queries ≤ 2 s via aggregates + Redis cache (60 s). Upgrade path: ClickHouse/Plausible-style columnar store behind the same API.

## 13. Testing

Unit: hasher determinism within a day and divergence across days; bot filter table-driven; referrer classifier; UTM parser; geo fallback; session window logic. Feature: collect endpoint (202 for all inputs, no IP persisted — assertion scans DB rows), rollup correctness against fixtures, retention purge, admin API authorisation. See [TESTING_STRATEGY.md](TESTING_STRATEGY.md).
