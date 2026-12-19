# Backend Architecture (Laravel 12)

**Purpose:** Define the Laravel application structure, layering, jobs, events, caching, scheduler and integrations.
**Related:** [DATABASE_DESIGN.md](DATABASE_DESIGN.md), [API_SPECIFICATION.md](API_SPECIFICATION.md), [ADMIN_CMS_SPECIFICATION.md](ADMIN_CMS_SPECIFICATION.md)

## 1. Layering

```mermaid
flowchart TB
  subgraph Entry
    HC[HTTP Controllers / API Resources]
    FP[Filament Resources & Pages]
    CMD[Console Commands / Scheduler]
  end
  subgraph Application
    ACT[Actions - single-purpose use cases]
    SVC[Services - integrations & domain logic]
    POL[Policies]
    REQ[Form Requests - validation]
  end
  subgraph Domain
    MOD[Eloquent Models + Enums + Scopes]
    EVT[Events & Listeners]
  end
  subgraph Infra
    JOB[Queued Jobs]
    CACHE[Redis cache]
    FS[Filesystem disks]
    EXT[Telegram / Turnstile / GeoIP / Next revalidate]
  end
  HC --> REQ --> ACT --> MOD
  FP --> ACT
  CMD --> ACT
  ACT --> SVC --> EXT
  ACT --> EVT --> JOB
  MOD --> CACHE
  SVC --> FS
```

Rules: controllers thin; Filament resources call **Actions** for state transitions (publish, schedule) so API/admin share logic; no business logic in Blade/Livewire components; Eloquent models contain relations, scopes, casts only.

## 2. Folder Structure

```
backend/
├─ app/
│  ├─ Actions/
│  │  ├─ Content/ (PublishContent, ScheduleContent, UnpublishContent, DuplicatePost, ChangeSlug)
│  │  ├─ Contact/ (StoreContactMessage)
│  │  ├─ Newsletter/ (SubscribeEmail, ConfirmSubscription, Unsubscribe)
│  │  ├─ Media/ (StoreMedia, GenerateVariants, ReplaceMediaFile)
│  │  └─ Analytics/ (IngestEvent, RollupDaily, PurgeExpired)
│  ├─ Console/Commands/ (PublishDueContent, RollupAnalytics, PurgeAnalytics, CheckPublicationLinks, SendDigest, RotateAnalyticsSalt, RebuildSearchIndex)
│  ├─ Enums/ (ContentStatus, TalkShowMode, ResearchType, AchievementType, ContactStatus, SubscriberStatus, SectionType, CategoryScope, NotificationEvent)
│  ├─ Events/ + Listeners/
│  ├─ Filament/ (Resources/, Pages/, Widgets/, Forms/Components/, Support/)
│  ├─ Http/
│  │  ├─ Controllers/Api/V1/ (one per module)
│  │  ├─ Middleware/ (ForceJson, SecurityHeaders, TrackAdminSession, VerifyRevalidateSignature)
│  │  ├─ Requests/Api/V1/
│  │  └─ Resources/ (Post*, TalkShow*, ... API Resources + Collections)
│  ├─ Jobs/ (SendTelegramMessage, GenerateMediaVariants, IndexSearchDocument, RevalidateFrontend, ProcessAnalyticsBatch, LinkCheck)
│  ├─ Models/
│  ├─ Notifications/ (TelegramChannel.php, ContactReceived, ...)
│  ├─ Policies/
│  ├─ Providers/
│  ├─ Services/
│  │  ├─ Tiptap/ (DocumentValidator, HtmlRenderer, TextExtractor, ReadingTime, MediaReferenceExtractor)
│  │  ├─ Search/ (SearchIndexer, SearchQueryBuilder)
│  │  ├─ Analytics/ (VisitorHasher, UaParser, GeoResolver, BotDetector, UtmParser, ReferrerClassifier)
│  │  ├─ Telegram/ (TelegramClient, MessageFormatter, Throttler)
│  │  ├─ Seo/ (SitemapBuilder, FeedBuilder, JsonLdBuilder)
│  │  ├─ Frontend/ (RevalidationClient)
│  │  └─ Spam/ (TurnstileVerifier)
│  └─ Support/ (Slug, Html sanitizer wrappers, Arr helpers)
├─ bootstrap/  config/  database/{migrations,factories,seeders}  lang/en
├─ resources/{views,js,css}   # Filament theme, analytics React island, tiptap editor entry
├─ routes/{api.php,web.php,console.php}
├─ storage/  tests/{Unit,Feature,Api,Browser?}
```

## 3. Request Pipelines

### 3.1 Public API read (cached)
`Route → throttle:api-read → Controller → CacheRepository::remember(key, ttl, query) → ApiResource → JSON (ETag + Cache-Control)`.
Cache keys: `api:v1:{resource}:{slug|list-hash}`; invalidated by model observers → `Cache::tags` (Redis supports tags) → `RevalidateFrontend` job.

### 3.2 Contact submission
`POST /contact → FormRequest (validate + Turnstile) → StoreContactMessage (persist, hash IP → ip_hash for rate/spam analysis only) → event ContactReceived → listeners: queue Telegram, queue admin email, queue auto-reply`.

### 3.3 Publish
`Filament Action → PublishContent → status/ published_at → observers: regenerate derived fields, SearchIndexer, sitemap cache bust, RevalidateFrontend, Telegram "Article published" → ActivityLog`.

## 4. Events → Listeners

| Event | Listeners |
|-------|-----------|
| `ContentPublished` | IndexSearchDocument, RevalidateFrontend, NotifyTelegram(article_published), LogActivity |
| `ContentScheduled` | RevalidateFrontend(none), NotifyTelegram(article_scheduled) |
| `ContentUnpublished` | RemoveFromSearchIndex, RevalidateFrontend |
| `ContactReceived` | NotifyTelegram, SendAdminEmail, SendAutoReply |
| `SubscriberConfirmed` | NotifyTelegram |
| `Login` / `Failed` (Laravel auth events) | LogActivity, NotifyTelegram (new device / suspicious) |
| `MediaUploaded` | GenerateMediaVariants |
| `SettingsUpdated` | Cache::forget settings, RevalidateFrontend(settings, home) |
| `ExceptionReported` (selected) | NotifyTelegram (rate-limited) |

## 5. Queues & Workers

| Queue | Jobs | Workers (Horizon) | Retries / backoff |
|-------|------|-------------------|-------------------|
| `critical` | RevalidateFrontend | 1–2 | 5 / 5,15,60,300,900 s |
| `notifications` | Telegram, emails | 2 | 5 / exponential, respects Telegram `retry_after` |
| `media` | variants, EXIF, blurhash | 2 (memory 512 MB) | 3 / 30,120,600 s |
| `search` | index/remove | 1 | 3 |
| `analytics` | batch ingest, rollups | 2 | 3; ingest idempotent |
| `default` | misc | 1 | 3 |

Failed jobs table `failed_jobs`; Filament page lists with retry action; alert when > 5 failures/hour.

## 6. Scheduler (cron `* * * * * php artisan schedule:run`)

| Command | Schedule | Purpose |
|---------|----------|---------|
| `content:publish-due` | every minute | Publish scheduled items (uses DB lock) |
| `analytics:flush-buffer` | every minute | Move buffered Redis events to MySQL |
| `analytics:rollup --hour` | hourly at :05 | Update daily summaries incrementally |
| `analytics:rollup --day` | daily 00:20 UTC | Finalise previous day |
| `analytics:rotate-salt` | daily 00:00 UTC | New HMAC salt, purge salts older than 48 h |
| `analytics:purge` | daily 02:00 | Apply retention |
| `telegram:daily-report` | daily 08:00 (site timezone) | Daily analytics report |
| `telegram:weekly-report` | Mon 08:00 | Weekly report |
| `search:reindex --stale` | hourly | Safety reindex |
| `links:check-publications` | weekly Sun 03:00 | Broken-link scan |
| `newsletter:purge-pending` | daily | Remove unconfirmed > 7 d |
| `activitylog:clean` | daily | Retention 365 d |
| `backup:run` / `backup:clean` / `backup:monitor` | daily 01:30 / 01:45 / 02:15 | Backups (Spatie) |
| `health:check` + heartbeat | every minute | Scheduler heartbeat |
| `queue:prune-failed --hours=720` | daily | Housekeeping |
| `model:prune` | daily | Prunable models (contacts flagged spam > 90 d) |

All commands use `onOneServer()->withoutOverlapping()` as appropriate.

## 7. Caching

| Layer | Mechanism | TTL |
|-------|-----------|-----|
| Settings | Redis key `settings:all` | until updated |
| API lists/detail | Redis tagged cache | 10 min + invalidation |
| Menus/profile | Redis | 1 h + invalidation |
| Search results | Redis (query hash) | 2 min |
| Analytics dashboard queries | Redis | 60 s (realtime: 5 s) |
| HTTP | `Cache-Control: public, s-maxage=60, stale-while-revalidate=300` for GET content; `ETag` support |

## 8. Configuration Files

`config/kmdhrubo.php`: feature flags (`comments`, `newsletter`, `analytics`, `cookie_mode`), reading speed, embed allowlist, media limits, analytics retention defaults, Telegram defaults, search weights.

## 9. Observability

- Laravel log channel `stack` (daily file, JSON) + optional Sentry.
- Request ID middleware adds `X-Request-Id`, included in API errors ([API_ERROR_HANDLING.md](API_ERROR_HANDLING.md)).
- Horizon metrics; Spatie Health checks surfaced in admin.

## 10. Key Packages (baseline; verify)

`filament/filament`, `spatie/laravel-permission`, `spatie/laravel-activitylog`, `spatie/laravel-backup`, `spatie/laravel-health`, `laravel/horizon`, `laravel/sanctum`, `ueberdosis/tiptap-php`, `intervention/image`, `geoip2/geoip2`, `matomo/device-detector` (UA parsing), `jaybizzle/crawler-detect`, `mews/purifier` or `ezyang/htmlpurifier` (derived HTML sanitisation), `pragmarx/google2fa` (or Filament's built-in MFA), `larastan/larastan`, `pestphp/pest`.
