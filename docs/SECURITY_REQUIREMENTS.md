# Security Requirements

**Purpose:** Threat-aware security controls and a launch checklist for the whole platform.
**Related:** [USER_ROLES_AND_PERMISSIONS.md](USER_ROLES_AND_PERMISSIONS.md), [MEDIA_LIBRARY_SPECIFICATION.md](MEDIA_LIBRARY_SPECIFICATION.md), [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md)

## 1. Threat Model Summary

| Asset | Threats | Primary controls |
|-------|---------|------------------|
| Admin accounts | Credential stuffing, phishing, session theft | 2FA, rate limit, lockout, strong password policy, secure cookies, new-login alerts |
| Content integrity | Unauthorised edit, stored XSS | RBAC, policies, schema validation, sanitised derived HTML, CSP |
| Uploads | Malware, polyglots, SSRF, decompression bombs | MIME sniffing, re-encoding, isolated media host, limits |
| Visitor privacy | Over-collection | Analytics minimisation (ADR-008) |
| Contact/subscriber data | Leakage, spam | Not in public API; hashed IPs; Turnstile; encryption at rest for backups |
| Secrets | Leak in repo/logs | Env management, redaction, rotation |
| Availability | DoS, scraping | Rate limits, caching, Nginx limits, CDN |

## 2. Authentication & Sessions (SEC-AUTH)

| ID | Control |
|----|---------|
| SEC-AUTH-01 | Passwords hashed with **Argon2id** (`HASH_DRIVER=argon2id`, memory 64 MB, time 4, threads 1; tune on VPS) |
| SEC-AUTH-02 | Password policy: ≥ 12 chars, breached-password check (`Password::min(12)->uncompromised()`), no forced rotation |
| SEC-AUTH-03 | TOTP 2FA mandatory for Super Admin/Admin; recovery codes (hashed) |
| SEC-AUTH-04 | Login throttle: 5 attempts/min per email+IP, exponential lockout, generic error messages |
| SEC-AUTH-05 | Session cookie: `Secure; HttpOnly; SameSite=Lax`, host-only on `admin.kmdhrubo.com`, 120 min idle, regenerate on login, invalidate on password change |
| SEC-AUTH-06 | Password reset tokens 60 min, throttled; reset invalidates sessions |
| SEC-AUTH-07 | Admin allow-list option (IP/Cloudflare Access) as optional extra layer |
| SEC-AUTH-08 | Sanctum tokens only for service clients, abilities-scoped, rotated every 90 days, stored hashed (Sanctum default) |

## 3. Authorization (SEC-AUTHZ)

Policies on every model/resource; permission checks in Actions (not only UI); API Resources never expose hidden columns; mass-assignment protection; IDOR prevention through slug/ULID + visibility scopes; Horizon/Telescope gated to Super Admin; `Gate::before` only for Super Admin.

## 4. Input Validation & Output Encoding

- Form Requests for every endpoint; strict types; max lengths aligned with DB.
- **SQL injection:** Eloquent/Query Builder bindings only; raw expressions reviewed; FULLTEXT queries built with bound parameters and a sanitised boolean-mode operator allowlist.
- **XSS:** React escapes by default; no `dangerouslySetInnerHTML` except JSON-LD (serialised with `<`, `>`, `&`, U+2028/9 escaped); rich text rendered from JSON nodes; derived HTML passed through HTMLPurifier allowlist; search snippets allow only `<mark>`; Blade `{{ }}` escaping; Filament output escaped.
- **CSRF:** Admin via Laravel session CSRF tokens (Livewire handles); public API is stateless/no cookies so CSRF-immune; contact/newsletter protected by Turnstile + `Origin` check.
- **Open redirects:** redirect targets validated (internal paths or allowlisted hosts) for redirect manager; external links never auto-followed server-side.
- **SSRF:** remote fetch (image import, oEmbed checks, link checker) uses an `SsrfSafeHttpClient`: scheme http/https, DNS resolved then IP checked against private/link-local/loopback ranges, redirects revalidated, size/time caps.
- **Mail header injection:** subject/name sanitised; use framework mailables.

## 5. CORS, Headers, TLS

| Item | Config |
|------|--------|
| CORS (API) | `allowed_origins=['https://kmdhrubo.com']` (+ localhost in local), `supports_credentials=false`, methods GET/POST/OPTIONS |
| TLS | Let's Encrypt (certbot) or Cloudflare origin certs; TLS 1.2/1.3; OCSP stapling; HSTS `max-age=31536000; includeSubDomains; preload` (after verification) |
| Public site headers | `Content-Security-Policy` (below), `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()`, `X-Frame-Options: DENY` (CSP `frame-ancestors 'none'`), `Cross-Origin-Opener-Policy: same-origin` |
| API headers | `X-Content-Type-Options`, `Cache-Control` per spec, `X-Robots-Tag: noindex`, `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'` |
| Admin headers | Above + `X-Frame-Options: SAMEORIGIN` (Filament modals), strict `Referrer-Policy`, CSP tuned for Livewire/Alpine (nonce) |

**Public CSP (starting point):**
```
default-src 'self';
script-src 'self' 'nonce-{nonce}' https://challenges.cloudflare.com;
style-src 'self' 'unsafe-inline';           /* tighten to nonces if feasible with Tailwind output */
img-src 'self' data: https://media.kmdhrubo.com https://i.ytimg.com;
font-src 'self';
connect-src 'self' https://api.kmdhrubo.com;
frame-src https://www.youtube-nocookie.com https://challenges.cloudflare.com;  (+ allowlisted embed providers)
media-src 'self' https://media.kmdhrubo.com;
object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; upgrade-insecure-requests
```
Roll out in `Report-Only` first, collecting reports to an endpoint, then enforce.

## 6. Uploads (SEC-UP)

See [MEDIA_LIBRARY_SPECIFICATION.md](MEDIA_LIBRARY_SPECIFICATION.md) §1–§7: extension + MIME allowlist, magic-byte sniffing, image decode test, re-encode derivatives, size/dimension limits, random storage paths, no execution on media host, SVG sanitisation (admin-only), filename sanitisation, per-user upload rate limit, optional AV scan.

## 7. Secure Embedding (iframes)

- Only YouTube via `youtube-nocookie.com` and allowlisted providers (config) — validated server-side by URL parser; `videoId` regex.
- iframe attributes: `loading="lazy"`, `referrerpolicy="strict-origin-when-cross-origin"`, `allow` minimal, `sandbox="allow-scripts allow-same-origin allow-presentation allow-popups"` where provider tolerates (YouTube embeds work with this set; if a provider breaks, drop sandbox for that provider only and document it).
- Arbitrary HTML/iframe input is **not** accepted anywhere.
- Facade pattern avoids loading third-party code until user intent.
- Our site is never framable (`frame-ancestors 'none'`).

## 8. Rate Limiting & Abuse (SEC-RATE)

Limits in [API_SPECIFICATION.md](API_SPECIFICATION.md) §17 via Laravel `RateLimiter` (Redis). Nginx `limit_req` zones: `api` 20 r/s burst 40, `login` 5 r/min. Turnstile on contact/newsletter; honeypot + time trap; disposable-email blocklist optional; spam scoring (links count, keyword list) sets `spam_score`; Fail2ban for SSH and Nginx auth failures; Cloudflare WAF rules (optional).

## 9. Secrets & Environment

- `.env` outside web root, `chmod 640`, owned by deploy user; never committed (`.env.example` only with placeholders).
- `APP_KEY` generated per environment; rotating requires re-encrypting settings (documented command).
- Secrets: `DB_PASSWORD`, `REDIS_PASSWORD`, `TELEGRAM_BOT_TOKEN`, `REVALIDATE_SECRET`, `TURNSTILE_SECRET`, `AWS_*`/S3, `MAIL_*`, `MAXMIND_LICENSE_KEY`, `PREVIEW_API_TOKEN`. Frontend receives only `NEXT_PUBLIC_*` public values.
- Secrets in CI via encrypted CI variables; deployment user has no sudo except service reload.
- Log scrubbing for tokens/passwords; `config:cache` in production.

## 10. Data Protection

- DB and backups encrypted (server disk encryption + GPG/age for offsite backups).
- Encrypted columns: 2FA secrets, encrypted settings (chat IDs, API keys).
- IP addresses: hashed (HMAC) where needed; analytics none.
- Data subject requests: documented procedure to delete a contact/subscriber record.
- Retention defaults: contacts 24 months, activity logs 365 days, notification logs 180 days.

## 11. Logging, Monitoring, Audit

Activity log (create/update/delete/publish/login/permission change/settings change/export/backup download) with causer, subject, diff (sensitive fields redacted). Failed login events. Laravel logs rotated daily 14 d. Alerting via Telegram `website_error`, `suspicious_login`, `system_health_alert`. Optional Sentry with PII scrubbing.

## 12. Dependency & Supply Chain

`composer audit` and `npm audit` in CI (fail on high); Dependabot/Renovate weekly; lockfiles committed; pinned major versions; verify package provenance (official orgs); `npm ci --ignore-scripts` where feasible; third-party scripts: Turnstile only.

## 13. Server Hardening

SSH keys only, root login disabled, UFW (22 restricted, 80, 443), Fail2ban, unattended-upgrades, separate system users for PHP-FPM / Node, MySQL bound to localhost, Redis bound to localhost with password + `protected-mode yes`, disable PHP `expose_php`, `open_basedir`, `disable_functions` (exec etc. except where Intervention/Imagick requires none), Nginx `server_tokens off`, deny dotfiles, deny `.php` under `storage`/media paths.

## 14. Backup & Recovery Security

Encrypted, offsite, restore-tested; backup download only for Super Admin via expiring signed URL; backup credentials separate. See [BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md).

## 15. Security Checklist (pre-launch gate)

**Authentication**
- [ ] 2FA enforced for all admin-level users
- [ ] Argon2id configured; password policy active
- [ ] Login throttling & lockout tested
- [ ] Session cookies Secure/HttpOnly/SameSite verified
- [ ] Default/seed credentials removed; owner password changed

**Application**
- [ ] `APP_DEBUG=false`, `APP_ENV=production`
- [ ] All routes covered by policy/permission tests
- [ ] Editor schema validator rejects hostile payloads (fixtures)
- [ ] No `dangerouslySetInnerHTML` except JSON-LD (lint rule)
- [ ] CSP enforced (after Report-Only period) and no violations in key flows
- [ ] CORS limited to the public origin
- [ ] Rate limits verified (contact, search, collect, login)
- [ ] Turnstile working; honeypot present

**Uploads & Media**
- [ ] Disguised-file tests (PHP-in-JPG, SVG with script) rejected/sanitised
- [ ] Media host executes no PHP
- [ ] Decompression-bomb limit tested

**Infrastructure**
- [ ] UFW + Fail2ban active; SSH password auth disabled
- [ ] MySQL/Redis not publicly reachable (port scan)
- [ ] TLS A/A+ on SSL Labs; HSTS enabled
- [ ] `.env` perms 640; not in webroot; not in git history (secret scan)
- [ ] Horizon/Telescope protected
- [ ] Unattended security upgrades on

**Privacy**
- [ ] No raw IP in DB (query scan test passes)
- [ ] Privacy policy published and accurate
- [ ] Retention jobs scheduled and verified

**Operations**
- [ ] Backups running, encrypted, offsite; restore drill done
- [ ] Alerting (Telegram + email) tested end-to-end
- [ ] Dependency audit clean (no high/critical)
- [ ] Incident response notes documented (who/what/how to revoke tokens, rotate keys)

## 16. Incident Response (brief)

1. Contain (disable user/token, enable maintenance mode, block IP/ASN at firewall/Cloudflare).
2. Preserve logs and snapshot.
3. Rotate secrets (`APP_KEY` procedure, DB, Redis, Telegram token via BotFather `/revoke`, revalidate secret, Sanctum tokens).
4. Restore from clean backup if integrity doubtful.
5. Post-mortem and checklist update; notify affected parties if personal data exposed (as required by law).
