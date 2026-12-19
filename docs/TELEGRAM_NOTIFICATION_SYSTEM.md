# Telegram Notification System

**Purpose:** Specify the Telegram Bot integration: setup, architecture, events, configuration UI, history, failure handling and security.
**Related:** [BACKEND_ARCHITECTURE.md](BACKEND_ARCHITECTURE.md), [ENVIRONMENT_CONFIGURATION.md](ENVIRONMENT_CONFIGURATION.md), [ANALYTICS_SYSTEM.md](ANALYTICS_SYSTEM.md)

## 1. Requirements

| ID | Requirement |
|----|-------------|
| TG-01 | Send owner notifications via Telegram Bot API (`sendMessage`, HTML parse mode) |
| TG-02 | Token and chat IDs from environment (token) / encrypted settings (chat IDs); never exposed in UI or logs |
| TG-03 | Every notification is queued (never blocks a request) |
| TG-04 | Each event individually toggleable; quiet hours; throttling/grouping |
| TG-05 | History of all attempts with status, retry from admin |
| TG-06 | Retry with exponential backoff and respect for Telegram `retry_after` |
| TG-07 | Test message button; connection health check in System Health |
| TG-08 | Message content minimised (no full contact message bodies by default) |
| TG-09 | Daily & weekly analytics reports |
| TG-10 | Failures never break the primary action (publish, contact submit) |

## 2. Bot Setup (BotFather) — Procedure

1. In Telegram, open **@BotFather** → `/newbot` → name "KM Dhrubo Alerts", username must end with `bot` (e.g. `kmdhrubo_alerts_bot`).
2. Copy the **bot token** → set `TELEGRAM_BOT_TOKEN` in the backend `.env` (never commit; never put in frontend).
3. Optional hardening via BotFather: `/setprivacy` (enable), `/setjoingroups` → disable, `/setcommands` (empty or `/start`), `/revoke` if the token leaks.
4. Open a chat with the bot and send `/start`.
5. Obtain **chat ID**: call `getUpdates` once (or use the admin "Detect chat ID" helper which calls `getUpdates` and lists chats that messaged the bot) → store the numeric ID in Telegram Settings (stored encrypted in `settings`).
6. Press **Send test message** in admin.
7. Production: use **webhook is not required** (outbound only). Do not enable webhooks unless inbound commands are added later.

## 3. Architecture

```mermaid
flowchart LR
  E[Domain Event] --> L[NotifyTelegram Listener]
  L --> P{Preference enabled? quiet hours? throttle?}
  P -- no --> LOG1[notification_logs: skipped/throttled]
  P -- yes --> J[SendTelegramMessage job → queue notifications]
  J --> F[MessageFormatter]
  F --> C[TelegramClient POST sendMessage]
  C -->|ok| LOG2[logs: sent + message_id]
  C -->|429/5xx/timeout| R[release with backoff]
  C -->|4xx permanent| LOG3[logs: failed]
```

- `TelegramClient` (Guzzle/Laravel HTTP): base `https://api.telegram.org/bot{token}/`, timeout 10 s, connect 5 s, `retry` handled by queue not HTTP.
- `MessageFormatter`: per-event templates, HTML-escaped values, max 4096 chars (truncate with ellipsis), link previews disabled (`disable_web_page_preview`), `disable_notification` set for low-priority events.
- Laravel `Notification` class with custom `TelegramChannel` so events can add other channels (mail) later.
- `Throttler`: Redis counters per event — e.g. website errors max 5/hour then a summary; identical error fingerprint dedup for 15 min; global ≤ 20 msgs/min (Telegram limits ~30/s overall and 1/s per chat guidance — we stay far below).
- Quiet hours (site timezone): non-critical events are **held** and sent as one digest at the end of the window; critical (`suspicious_login`, `system_health_alert`) bypass.

## 4. Events

| Event key | Trigger | Default | Priority | Content (example) |
|-----------|---------|---------|----------|-------------------|
| `contact_received` | New contact message | On | normal | "📩 New message · Media Inquiry · from Jane Roe · Subject: Interview request · [Open in admin]" (no body; optional preview 120 chars via setting) |
| `newsletter_subscribed` | Subscriber confirmed | On | low | "New subscriber: j***@example.org (total 412)" |
| `comment_received` | Comment (feature off) | Off/disabled | normal | — |
| `article_published` | Post → published | On | low | "Published: {title} — {url}" |
| `article_scheduled` | Post → scheduled | On | low | "Scheduled: {title} for {datetime tz}" |
| `admin_login` | Successful admin login (new device/IP-hash) | On | normal | "New admin login · {name} · {device/browser} · {country} · {time}" |
| `suspicious_login` | ≥ 5 failed logins / lockout / login from new country | On | **critical** | "⚠ Suspicious login attempts for {email masked}: {n} in {m} min from {country}" |
| `website_error` | 5xx exception (deduped) | On | high | "❗ 500 on /blog/x · RuntimeException · request {id}" |
| `daily_report` | 08:00 site tz | On | low | Yesterday visitors, pageviews, top 3 pages, top country, new contacts |
| `weekly_report` | Mon 08:00 | On | low | Week totals vs prior week, top content, sources |
| `system_health_alert` | Health check failing (queue lag, disk > 85 %, backup stale > 36 h, scheduler heartbeat missing, SSL < 14 d) | On | **critical** | "🛑 {check} failing: {summary}" |

Emojis are acceptable in Telegram messages (not part of site UI). Enum `NotificationEvent` mirrors these keys.

## 5. Admin Configuration (`TelegramSettingsPage`)

| Section | Controls |
|---------|----------|
| Connection | Token status (`Configured ✓` / `Missing`, never the value), bot username (via `getMe`), chat IDs (add/remove; encrypted), **Send test**, **Run connection check** |
| Events | Table of events: enable toggle, priority, silent toggle, per-event options (preview length, thresholds) |
| Schedule | Daily/weekly report times, timezone display, quiet hours window |
| Throttling | Error notification cap, dedup window |
| History | `NotificationLogResource`: filter by event/status/date; view sanitised payload; **Retry** failed; bulk purge |
Permissions: `telegram.manage` (Super Admin full; Admin preferences only — cannot change token/chat IDs).

## 6. Failure Handling

| Failure | Behaviour |
|---------|-----------|
| Network timeout/5xx | Job `release()` with backoff 30 s, 2 m, 10 m, 30 m, 2 h (max 5 tries) |
| `429 Too Many Requests` | Read `parameters.retry_after`, release for that duration (+1 s) |
| `400` bad request (e.g. malformed HTML) | Retry once as plain text; else mark failed |
| `401/403/404` (bad token, bot blocked, chat not found) | No retry; log failed; raise Filament DB notification + email to admin (once per 24 h); health check turns failing |
| Queue down | Contact still saved (notification is async); health check alerts via other channel (email) |
| `failed()` hook | Writes `notification_logs.status=failed` with sanitised error (no token) |
Invariant: exceptions in notification code are caught at listener level; the originating request always succeeds.

## 7. Security

- Token only in server env (`config('services.telegram.token')`); **redacted** from logs (`Http::withOptions` + log scrubbing of `/bot[0-9]+:[A-Za-z0-9_-]+/`).
- Chat IDs encrypted (`Crypt`/`is_encrypted` setting) and masked in UI (`…1234`).
- Payload sanitisation before storing in `notification_logs` (no secrets, truncated).
- Outbound allowlist: only `api.telegram.org`.
- No inbound webhook in MVP → no public attack surface.
- Rotate token via BotFather `/revoke`; admin shows "last token check".
- Personal data minimisation: email masked in subscriber alerts; contact body excluded by default.

## 8. Data

`notification_preferences` (event, channel, enabled, config JSON) and `notification_logs` per [DATABASE_DESIGN.md](DATABASE_DESIGN.md). Retention: logs 180 days.

## 9. Testing

`Http::fake()` for Telegram: success, 429 with retry_after, 403 blocked, timeout, HTML-parse failure fallback; preference/quiet-hour/throttle logic table tests; assertion that contact submission succeeds when Telegram fails; token never appears in log fixtures; E2E: submit contact form → log row `sent` (with fake). See [TESTING_STRATEGY.md](TESTING_STRATEGY.md).

## 10. Future

Inbound commands (`/stats`, `/pause`), inline "Mark as read" buttons via webhook, multi-recipient routing by event.
