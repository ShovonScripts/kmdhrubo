# Environment Configuration

**Purpose:** Authoritative list of environment variables and configuration files for backend and frontend. **Values shown are placeholders; never commit real secrets.**
**Related:** [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md), [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md)

## 1. Backend `.env` (Laravel)

| Variable | Example / default | Secret | Description |
|----------|-------------------|:------:|-------------|
| `APP_NAME` | `"KM Dhrubo"` | | |
| `APP_ENV` | `production` | | `local|staging|production` |
| `APP_KEY` | *(generated)* | ✔ | `php artisan key:generate` |
| `APP_DEBUG` | `false` | | Must be false outside local |
| `APP_URL` | `https://api.kmdhrubo.com` | | |
| `APP_TIMEZONE` | `UTC` | | Storage TZ; display TZ is a setting (default `Asia/Dhaka`) |
| `ADMIN_DOMAIN` | `admin.kmdhrubo.com` | | Filament domain |
| `API_DOMAIN` | `api.kmdhrubo.com` | | |
| `FRONTEND_URL` | `https://kmdhrubo.com` | | CORS, canonical, links |
| `MEDIA_URL` | `https://media.kmdhrubo.com` | | Public media base |
| `LOG_CHANNEL` / `LOG_LEVEL` | `stack` / `warning` | | |
| `DB_CONNECTION` | `mysql` | | |
| `DB_HOST` `DB_PORT` | `127.0.0.1` `3306` | | |
| `DB_DATABASE` `DB_USERNAME` | `kmdhrubo` `kmdhrubo_app` | | Least-privilege user (no SUPER/FILE) |
| `DB_PASSWORD` | `CHANGE_ME` | ✔ | |
| `REDIS_HOST` `REDIS_PORT` `REDIS_PASSWORD` | `127.0.0.1` `6379` `CHANGE_ME` | ✔ | Queue/session instance |
| `REDIS_CACHE_PORT` | `6380` | | Cache instance (if split) |
| `CACHE_STORE` | `redis` | | |
| `QUEUE_CONNECTION` | `redis` | | |
| `SESSION_DRIVER` | `redis` | | |
| `SESSION_LIFETIME` | `120` | | minutes idle |
| `SESSION_SECURE_COOKIE` | `true` | | |
| `SESSION_SAME_SITE` | `lax` | | |
| `SESSION_DOMAIN` | *(empty → host-only)* | | **Do not** set to `.kmdhrubo.com` |
| `HASH_DRIVER` | `argon2id` | | |
| `FILESYSTEM_DISK` | `public` | | `public` or `s3` |
| `AWS_ACCESS_KEY_ID` `AWS_SECRET_ACCESS_KEY` `AWS_DEFAULT_REGION` `AWS_BUCKET` `AWS_ENDPOINT` `AWS_URL` `AWS_USE_PATH_STYLE_ENDPOINT` | — | ✔ | S3-compatible (R2/B2/Spaces) |
| `MAIL_MAILER` `MAIL_HOST` `MAIL_PORT` `MAIL_USERNAME` `MAIL_PASSWORD` `MAIL_ENCRYPTION` | smtp… | ✔ | Transactional mail |
| `MAIL_FROM_ADDRESS` `MAIL_FROM_NAME` | `no-reply@kmdhrubo.com` | | SPF/DKIM/DMARC required |
| `ADMIN_NOTIFY_EMAIL` | `owner@example.com` | | Contact notifications |
| `ADMIN_EMAIL` `ADMIN_NAME` | seed only | | Used by `SuperAdminSeeder` |
| `TELEGRAM_BOT_TOKEN` | `CHANGE_ME` | ✔ | From BotFather |
| `TELEGRAM_DEFAULT_CHAT_ID` | optional | ✔ | Overridden by encrypted setting |
| `TURNSTILE_SECRET_KEY` | `CHANGE_ME` | ✔ | Server verify |
| `TURNSTILE_SITE_KEY` | public | | Returned by `/site` |
| `REVALIDATE_URL` | `https://kmdhrubo.com/api/revalidate` | | |
| `REVALIDATE_SECRET` | `CHANGE_ME` (≥ 32 bytes) | ✔ | HMAC shared secret |
| `PREVIEW_TOKEN_ABILITY` | `preview:read` | | Sanctum token ability |
| `ANALYTICS_ENABLED` | `true` | | |
| `ANALYTICS_COOKIE_MODE` | `false` | | |
| `ANALYTICS_HASH_PEPPER` | `CHANGE_ME` | ✔ | Extra HMAC key mixed with daily salt |
| `ANALYTICS_RESPECT_DNT` | `true` | | |
| `MAXMIND_LICENSE_KEY` | `CHANGE_ME` | ✔ | GeoLite2 updater (`geoipupdate`) |
| `GEOIP_DB_PATH` | `/var/lib/GeoIP/GeoLite2-City.mmdb` | | |
| `SANCTUM_STATEFUL_DOMAINS` | *(empty)* | | No SPA cookie auth |
| `CORS_ALLOWED_ORIGINS` | `https://kmdhrubo.com` | | comma list |
| `TRUSTED_PROXIES` | `*` or Cloudflare CIDRs | | For correct client IP |
| `HORIZON_PATH` | `horizon` (admin host) | | |
| `SENTRY_LARAVEL_DSN` | optional | ✔ | |
| `BACKUP_ARCHIVE_PASSWORD` | `CHANGE_ME` | ✔ | Spatie backup encryption |
| `BACKUP_DISK` | `s3_backups` | | Offsite |
| `FEATURE_NEWSLETTER` | `true` | | Defaults for settings seeding |
| `FEATURE_COMMENTS` | `false` | | ADR-015 |

## 2. Frontend `.env.production` (Next.js)

| Variable | Example | Secret | Notes |
|----------|---------|:------:|-------|
| `NEXT_PUBLIC_SITE_URL` | `https://kmdhrubo.com` | | |
| `NEXT_PUBLIC_API_URL` | `https://api.kmdhrubo.com/api/v1` | | Beacon only |
| `NEXT_PUBLIC_MEDIA_HOST` | `media.kmdhrubo.com` | | Image loader/CSP |
| `NEXT_PUBLIC_TURNSTILE_SITE_KEY` | `0x4AAAA…` | | |
| `API_BASE_URL` | `https://api.kmdhrubo.com/api/v1` or internal URL | | Server-side fetch |
| `REVALIDATE_SECRET` | same as backend | ✔ | HMAC verification |
| `PREVIEW_API_TOKEN` | Sanctum token | ✔ | `preview:read` |
| `DRAFT_SECRET` | random | ✔ | Draft Mode entry |
| `NODE_ENV` | `production` | | |
| `PORT` `HOSTNAME` | `3000` `127.0.0.1` | | |
| `NEXT_TELEMETRY_DISABLED` | `1` | | |

Variables are validated at startup by `lib/env.ts` (zod) — the build/boot fails fast when required values are missing.

## 3. Laravel Configuration Files (key settings)

| File | Notes |
|------|-------|
| `config/kmdhrubo.php` | features, reading speed (220), embed allowlist, media limits/variants, analytics defaults, Telegram defaults, search weights |
| `config/cors.php` | Paths `api/*`; origins from env |
| `config/sanctum.php` | `guard` empty; token expiration 90 d |
| `config/filesystems.php` | `public` (root `storage/app/public`, url `MEDIA_URL`), `private`, `s3`, `s3_backups` |
| `config/queue.php` / `horizon.php` | Queues & supervisors per [BACKEND_ARCHITECTURE.md](BACKEND_ARCHITECTURE.md) §5 |
| `config/backup.php` | Spatie backup (DB + selected storage, encrypted, notifications) |
| `config/health.php` | Checks list |
| `config/permission.php` | Teams off; cache 24 h |
| `config/activitylog.php` | table `activity_logs`, retention 365 d |
| `config/database.php` | MySQL `strict`, `charset utf8mb4`, `sslmode` if remote |
| `config/session.php`, `config/hashing.php` | per SEC-AUTH |

## 4. Next.js Configuration (`next.config.ts` outline)

`output: 'standalone'`, `images: { loader: 'custom', loaderFile: './lib/image/loader.ts' }`, `poweredByHeader: false`, `headers()` for security headers/CSP, `experimental` flags avoided, `trailingSlash: false`, `reactStrictMode: true`, `redirects()` for www→apex (also in Nginx).

## 5. Runtime Settings stored in DB (`settings` table, editable in admin)

Groups: `general` (site name, tagline, timezone, default OG image), `seo` (templates, robots AI policy), `contact` (categories, public email, auto-reply text), `social`, `features` (newsletter, search), `analytics` (retention, store_city, cookie_mode override, respect_dnt), `privacy`, `mail`, `telegram` (encrypted chat IDs, quiet hours), `editor` (autosave interval, embed allowlist). DB settings override env defaults where both exist (documented precedence: **DB > env > config default**), except secrets which are env-only.

## 6. `.env.example` Policy

Both apps ship `.env.example` with every key, safe placeholders, comments; CI check ensures every `env()` call in config has an entry. Local secrets via `.env.local`/`.env`, ignored by git.

## 7. Secret Rotation Cheat-Sheet

| Secret | How to rotate | Side effects |
|--------|---------------|--------------|
| `REVALIDATE_SECRET` | Update both apps, restart | brief revalidation failures |
| `TELEGRAM_BOT_TOKEN` | BotFather `/revoke`, update env, `config:cache`, restart Horizon | — |
| `TURNSTILE_SECRET_KEY` | Cloudflare dashboard | update both site key (frontend) & secret |
| `PREVIEW_API_TOKEN` | Revoke/recreate Sanctum token | preview unavailable until updated |
| `APP_KEY` | Documented procedure: decrypt/re-encrypt encrypted settings & 2FA secrets (`php artisan kmd:rotate-app-key`) | logs out all sessions |
| DB/Redis passwords | Change in service + env, reload | brief downtime |
| `ANALYTICS_HASH_PEPPER` | Change at midnight UTC | visitor continuity resets (acceptable) |
