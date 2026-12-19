# Backup and Recovery

**Purpose:** Define backup scope, schedule, retention, encryption, restore procedures and drills.
**Related:** [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md), [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md), [ADMIN_CMS_SPECIFICATION.md](ADMIN_CMS_SPECIFICATION.md) (module 30)

## 1. Objectives

| Objective | Target |
|-----------|--------|
| RPO (max data loss) | ≤ 24 h (DB), ≤ 7 d (media originals if local) — improvable with binlog PITR |
| RTO (time to restore) | ≤ 4 h to a new VPS |
| Retention | Daily × 14, weekly × 8, monthly × 12 |
| Offsite | Mandatory (different provider/region) |

## 2. What is Backed Up

| Asset | Method | Frequency |
|-------|--------|-----------|
| MySQL database | `spatie/laravel-backup` (`mysqldump --single-transaction --routines --triggers`) | Daily 01:30 |
| Uploaded media (`storage/app/public`, `storage/app/private/originals`) | Spatie backup files include **or** rsync/rclone incremental to offsite (preferred for large sets) | Daily incremental; weekly full verify |
| Environment config | Encrypted `.env` copies (backend/frontend) + Nginx/systemd configs (infra repo) | On change + weekly |
| Redis | Not backed up (cache/queue); queue loss acceptable; sessions re-login | — |
| GeoIP DB | Re-downloadable | — |
| Code | Git remote + release artefacts | per release |
| Optional PITR | MySQL binary logs retained 7 d, shipped offsite | continuous |
If media lives in S3/R2: enable **bucket versioning** and lifecycle rules; replicate to a second bucket weekly.

## 3. Schedule & Automation

`backup:clean` 01:45 → `backup:run` 01:30 → `backup:monitor` 02:15 (alerts if newest backup > 36 h or storage > threshold) as listed in [BACKEND_ARCHITECTURE.md](BACKEND_ARCHITECTURE.md) §6. Notification channels: Telegram `system_health_alert` + email on failure. Admin **Backup Management** page (Super Admin): list backups (date/size/disk/status), **Run backup now** (queued), **Download** (expiring signed URL, activity-logged), **Restore instructions** (read-only runbook, no one-click restore from UI).

## 4. Security of Backups

- Archives encrypted (`BACKUP_ARCHIVE_PASSWORD`, AES-256) before leaving the server; offsite credentials write-only where supported (append-only/object-lock for ransomware resilience).
- Separate credentials from application runtime keys; stored in password manager (not only on the VPS).
- Integrity: SHA-256 manifest per run; weekly automated verify (download last backup, `gunzip -t`, test import into scratch DB).
- Access limited to Super Admin; downloads logged.
- Backups contain PII (contacts/subscribers) — retention and deletion requests: erased records disappear from live DB immediately and from backups at rotation (documented in privacy policy).

## 5. Restore Procedures

### 5.1 Content/DB corruption (same server)
1. Enable maintenance: `php artisan down`.
2. Download latest good archive; decrypt/unzip to `/tmp/restore`.
3. `mysql -e "CREATE DATABASE kmdhrubo_restore"`; import dump; verify counts.
4. Swap: rename databases or import into live after dumping current as `pre_restore_{ts}.sql`.
5. `php artisan migrate --force` (if code ahead), `cache:clear`, `config:cache`, `search:reindex`, `analytics:rollup --days=30`.
6. `php artisan up`; smoke tests; trigger frontend revalidate-all (`php artisan frontend:revalidate --all`).

### 5.2 Accidental content deletion
Prefer **soft-delete restore** in admin (90-day window) or revision restore; otherwise selective table restore from backup into scratch DB and copy rows.

### 5.3 Full server loss (disaster recovery)
1. Provision VPS (same OS), apply hardening and stack per [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md) (scripted: Ansible/bash in infra repo).
2. Restore configs (`.env`, Nginx, systemd) from encrypted store.
3. Deploy latest release tag (backend & frontend).
4. Restore DB, then media (`rclone sync` back).
5. Update DNS/Cloudflare origin IP; issue certificates.
6. Start Horizon/scheduler; verify health page; send Telegram test.
7. Run post-restore checks (§6). Target ≤ 4 h.

### 5.4 Compromise recovery
Rebuild from clean image rather than clean in place; restore data from backup predating intrusion; rotate **all** secrets ([ENVIRONMENT_CONFIGURATION.md](ENVIRONMENT_CONFIGURATION.md) §7); review activity logs; force password resets & 2FA re-enrolment.

## 6. Post-Restore Verification Checklist

- [ ] Row counts per major table within expected ± tolerance
- [ ] Latest published post present; media loads (sample 20 URLs)
- [ ] Admin login + 2FA works; roles intact
- [ ] Scheduled content queue sane (no mass-publish of stale items — run `content:publish-due --dry-run`)
- [ ] Search index rebuilt; sitemap correct
- [ ] Analytics aggregates intact (raw events may be partial)
- [ ] Telegram & mail test messages succeed
- [ ] Frontend serving fresh data (revalidate)

## 7. Restore Drills

Quarterly: restore latest backup to a scratch VPS/container, run checklist, time it, record result in `docs/ops/restore-drills.md` (create when first drill is performed), update this document with lessons learned.

## 8. Retention of Related Logs

Backup run history 12 months; Spatie backup notifications; `activity_logs` include backup run/download events.
