# Deployment Guide (VPS)

**Purpose:** Production topology, server setup, Nginx concepts, processes, deployment workflow and monitoring.
**Related:** [ENVIRONMENT_CONFIGURATION.md](ENVIRONMENT_CONFIGURATION.md), [BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md), [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md)

> All examples are **concepts** with placeholders. Do not commit real secrets or hostnames' credentials.

## 1. Topology

```mermaid
flowchart TB
  U[Visitors] --> CF[Cloudflare DNS/CDN/WAF]
  CF --> NG[Nginx :443]
  subgraph VPS["VPS Ubuntu 24.04"]
    NG -->|kmdhrubo.com| NX[Next.js :3000 - systemd/PM2]
    NG -->|api.kmdhrubo.com| PF[PHP-FPM unix socket - Laravel public/]
    NG -->|admin.kmdhrubo.com| PF
    NG -->|media.kmdhrubo.com| ST[(storage/app/public static)]
    PF --> MY[(MySQL 8 :3306 localhost)]
    PF --> RD[(Redis :6379 localhost)]
    HZ[Horizon / queue workers - systemd] --> RD
    HZ --> MY
    CR[cron - schedule:run] --> PF
  end
  NX -->|server-side API fetch via loopback| NG
  HZ --> TG[api.telegram.org]
  PF --> OBJ[(Optional S3/R2 + offsite backups)]
```

| Host | Serves | Upstream |
|------|--------|----------|
| `kmdhrubo.com` (+ `www` → 301 apex) | Next.js public site | `127.0.0.1:3000` |
| `api.kmdhrubo.com` | Laravel REST API (public + `/collect`) | PHP-FPM `public/index.php` |
| `admin.kmdhrubo.com` | Filament (same Laravel codebase) | PHP-FPM |
| `media.kmdhrubo.com` | Static media | filesystem (or S3 CDN) |

Laravel config distinguishes hosts: Filament panel `->domain('admin.kmdhrubo.com')`; API routes `Route::domain('api.kmdhrubo.com')` for `api/v1`; admin-only `/admin-api` under the admin domain. Sessions/cookies scoped host-only (no `SESSION_DOMAIN` wildcard) so the public/API hosts never receive admin cookies.

## 2. Server Requirements

| Resource | Minimum | Recommended |
|----------|---------|-------------|
| CPU/RAM | 2 vCPU / 4 GB | **4 vCPU / 8 GB** |
| Disk | 60 GB SSD | 80–160 GB SSD (media grows; consider S3/R2) |
| OS | Ubuntu 24.04 LTS | same |
| Network | 1 Gbps shared; IPv4+IPv6 | — |
| Software | Nginx, PHP 8.3 FPM (+ extensions `bcmath, curl, dom, fileinfo, gd, imagick, intl, mbstring, mysql, opcache, redis, xml, zip, exif`), Composer 2, Node.js LTS, MySQL 8, Redis 7, Supervisor/systemd, certbot, fail2ban, ufw, jpegoptim/libavif/webp libs, git |

## 3. Nginx Concepts

**Common:** `server_tokens off; gzip/brotli on; client_max_body_size 260m` (only on admin media endpoints; API default 2m).

**kmdhrubo.com**
```
server { listen 443 ssl http2; server_name kmdhrubo.com;
  # ssl_certificate … ; add_header HSTS …;
  location /_next/static/ { proxy_pass http://127.0.0.1:3000; add_header Cache-Control "public, max-age=31536000, immutable"; }
  location / { proxy_pass http://127.0.0.1:3000; proxy_set_header Host $host; proxy_set_header X-Forwarded-For $remote_addr;
               proxy_set_header X-Forwarded-Proto https; proxy_http_version 1.1; proxy_read_timeout 30s; }
}
server { listen 443 ssl; server_name www.kmdhrubo.com; return 301 https://kmdhrubo.com$request_uri; }
```
**api.kmdhrubo.com** (Laravel)
```
server { listen 443 ssl http2; server_name api.kmdhrubo.com; root /var/www/kmdhrubo/backend/current/public; index index.php;
  add_header X-Robots-Tag "noindex, nofollow" always;
  location = /api/v1/collect { access_log off; limit_req zone=collect burst=60 nodelay; try_files $uri /index.php?$query_string; }
  location /api/ { limit_req zone=api burst=40 nodelay; try_files $uri /index.php?$query_string; }
  location / { return 404; }               # only /api/* exposed on this host
  location ~ \.php$ { fastcgi_pass unix:/run/php/php8.3-fpm-kmd.sock; include fastcgi_params;
                      fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name; internal; }
  location ~ /\.(?!well-known) { deny all; }
}
```
**admin.kmdhrubo.com**: same root; `location / { try_files $uri /index.php?$query_string; }`; `location = /login { limit_req zone=login burst=5; … }`; security headers; optional `allow`/`deny` or Cloudflare Access; `client_max_body_size 260m; fastcgi_read_timeout 300;` for uploads.
**media.kmdhrubo.com**: `root …/storage/app/public; location ~* \.(php|phtml|phar)$ { return 404; } add_header Cache-Control "public, max-age=31536000, immutable"; add_header X-Content-Type-Options nosniff; autoindex off;` no cookies.
Rate-limit zones defined in `http {}`: `limit_req_zone $binary_remote_addr zone=api:10m rate=20r/s; zone=login:10m rate=5r/m; zone=collect:10m rate=30r/s;` (behind Cloudflare use `real_ip` module with CF ranges).

## 4. Process Management

| Process | Manager | Notes |
|---------|---------|-------|
| PHP-FPM | systemd | dedicated pool/user `kmd-php`, `pm=dynamic`, `pm.max_children≈20` (8 GB), `request_terminate_timeout=60s` (300 s on admin pool) |
| Next.js | **systemd** unit (or PM2 `cluster` with 2 instances) | `node .next/standalone/server.js` (`output: 'standalone'`), `PORT=3000`, `HOSTNAME=127.0.0.1`, user `kmd-node`, `Restart=always`, `MemoryMax=1G` |
| Horizon | systemd unit `php artisan horizon` | `TimeoutStopSec=60`; `horizon:terminate` on deploy |
| Scheduler | cron: `* * * * * kmd-php cd /var/www/kmdhrubo/backend/current && php artisan schedule:run >> /dev/null 2>&1` | |
| MySQL, Redis | systemd | Redis `maxmemory 512mb`, `allkeys-lru` **not** for queue DB → use separate Redis DB/instance: `noeviction` for queues, `allkeys-lru` for cache (two instances or logical DBs with caution — recommended: two instances ports 6379 queue/session, 6380 cache) |

## 5. Directory Layout

```
/var/www/kmdhrubo/
├─ backend/
│  ├─ releases/20260315-1200/    (git checkout + vendor)
│  ├─ current -> releases/…      (symlink)
│  └─ shared/{.env, storage/}    (storage symlinked into each release)
├─ frontend/
│  ├─ releases/…  current -> …   (standalone build + .next/static + public)
│  └─ shared/.env.production
└─ backups/ (local staging, offsite sync)
```
Permissions: code owned by `deploy`; `storage` and `bootstrap/cache` writable by `kmd-php` (775 / group); `.env` 640; Next releases read-only to `kmd-node`.

## 6. SSL

Certbot (nginx plugin or DNS-01 for wildcard if using Cloudflare DNS) — certificates for apex, `www`, `api`, `admin`, `media`; auto-renew timer; or Cloudflare "Full (strict)" with origin certificates. HSTS after validation. Monitor expiry (health check).

## 7. Deployment Workflow

```mermaid
flowchart LR
  G[git tag / main merge] --> CI[CI: tests + build artefacts]
  CI --> RS[rsync / scp release to VPS]
  RS --> BE[Backend: composer install --no-dev, link shared, migrate --force, cache config/routes/events/views, filament:optimize, storage:link]
  BE --> SW[Symlink switch current -> new]
  SW --> RL[php-fpm reload; horizon:terminate; opcache reset]
  RL --> FE[Frontend: switch standalone release, restart kmd-next]
  FE --> HC[Health checks + smoke tests]
  HC -->|fail| RB[Rollback symlinks + migrate:rollback if safe]
```
Steps (backend): `composer install --no-dev --optimize-autoloader --classmap-authoritative` → `php artisan down --retry=60` (only for destructive migrations) → `migrate --force` → `config:cache route:cache event:cache view:cache` → `filament:optimize` (if available) → switch symlink → `systemctl reload php8.3-fpm` → `php artisan horizon:terminate` (systemd restarts) → `php artisan up`.
Steps (frontend): CI builds with production env → upload `.next/standalone`, `.next/static`, `public` → switch symlink → `systemctl restart kmd-next` (zero-downtime variant: start new on :3001, switch Nginx upstream, stop old) → warm key pages (`curl` list) → verify.
**Migrations policy:** backward-compatible (expand → migrate → contract) so rollback of code is safe. Tooling: Deployer (PHP) or a GitHub Actions SSH script; keep last 5 releases.
**Smoke tests post-deploy:** `/api/v1/site` 200, `/` 200 with expected title, sample article 200, admin login page 200, queue heartbeat, `horizon:status` running.

## 8. Environments

| Env | Domain | Notes |
|-----|--------|-------|
| local | `localhost:3000` / `localhost:8000` | Docker Compose (MySQL, Redis, Mailpit) optional |
| staging | `staging.kmdhrubo.com`, `api-staging…`, `admin-staging…` | basic auth, `noindex`, test Turnstile keys, separate Telegram bot/chat |
| production | as above | — |

## 9. Monitoring & Logging

| Concern | Tooling |
|---------|---------|
| Uptime | External monitor (UptimeRobot/BetterStack) on `/`, `/api/v1/site`, admin login; alerts to email + Telegram |
| Errors | Laravel daily logs (JSON), Next.js stdout → journald, optional Sentry (both apps) |
| Metrics | Horizon, Spatie Health (admin System Health), `netdata` or Prometheus node_exporter optional |
| Logs rotation | logrotate (Nginx, PHP-FPM, Laravel 14 d) |
| DB | slow query log, `mysqltuner` quarterly |
| Disk/CPU/mem | Health checks + threshold Telegram alerts (disk > 85 %) |
| SSL expiry | Health check < 14 d |
| Security | Fail2ban status, unattended-upgrades reboots window, `lynis` quarterly |

## 10. Scaling Path

Vertical first. Then: offload media to R2/S3 + CDN; move MySQL to managed instance; separate Redis; add second app node behind load balancer (shared sessions in Redis, shared storage S3); Next.js on separate node or platform. Analytics ingest to ClickHouse when > 5M events/month.

## 11. Go-Live Checklist

DNS (A/AAAA, CAA), TLS valid on all hosts, `APP_ENV=production`, `APP_DEBUG=false`, caches built, queue & scheduler verified, owner account configured, Telegram test passed, mail SPF/DKIM/DMARC, robots/sitemap live, Search Console verified, backups + restore drill done, monitoring alerts tested, staging `noindex` confirmed. Cross-check [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md) §15 and [ACCEPTANCE_CRITERIA.md](ACCEPTANCE_CRITERIA.md).
