# Acceptance Criteria

**Purpose:** Verifiable acceptance criteria (Given/When/Then style summaries) mapped to requirements and tests, plus the release gate.
**Related:** [FUNCTIONAL_REQUIREMENTS.md](FUNCTIONAL_REQUIREMENTS.md), [NON_FUNCTIONAL_REQUIREMENTS.md](NON_FUNCTIONAL_REQUIREMENTS.md), [TESTING_STRATEGY.md](TESTING_STRATEGY.md)

Test column: `E#` = Playwright scenario in [TESTING_STRATEGY.md](TESTING_STRATEGY.md) §4; `F` = Pest feature/API test; `U` = unit; `C` = component/page test; `M` = manual.

## 1. Authentication & Access

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-AUTH-01 | Admin/Super Admin cannot reach the panel without completing 2FA | SEC-AUTH-03 | E1, F |
| AC-AUTH-02 | 6th failed login within a minute is throttled with generic message; Telegram `suspicious_login` raised at threshold | SEC-AUTH-04 | F |
| AC-AUTH-03 | Author cannot publish or edit another user's post (UI hidden and API/Action denied) | FR-ADM-01 | E19, F |
| AC-AUTH-04 | Analyst can open analytics but receives 403 on content resources | FR-ADM-01 | E19, F |
| AC-AUTH-05 | The last Super Admin cannot be deleted or demoted | Roles §4 | F |

## 2. Profile & About

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-PROFILE-01 | Editing designations, bio, education and experience in admin updates `/about` within 10 s | FR-ABOUT-01..04 | F, E |
| AC-PROFILE-02 | CV download button serves the PDF and records a `cv_download` event | FR-ABOUT-05 | F, C |
| AC-PROFILE-03 | Person JSON-LD contains only configured fields and valid `sameAs` URLs | SEO §3 | U, C |

## 3. Articles & Editor

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-POST-01 | Given a draft with ≥ 1 category and content, when Publish is used, then the article is public at `/blog/{slug}`, in sitemap, RSS and search within 60 s | FR-POST-02 | E4 |
| AC-POST-02 | Given a scheduled time T, the post is invisible before T and visible ≤ 60 s after T | FR-POST-03 | E5 |
| AC-POST-03 | Drafts, scheduled, archived and trashed posts never appear in any public endpoint (list, detail, related, prev/next, search, sitemap, feed) | FR-POST-02 | F |
| AC-POST-04 | Changing a published slug creates a 301 from the old URL | FR-POST-09 | E18, F |
| AC-POST-05 | Reading time auto-updates and manual override persists | FR-POST-04 | U |
| AC-POST-06 | Related posts exclude the current post and unpublished items | FR-POST-05 | F |
| AC-POST-07 | Article page includes title, canonical, OG, Twitter, Article + Breadcrumb JSON-LD | NFR-SEO-01 | C, M |
| AC-EDIT-01 | Every feature in the editor matrix is available and operable by keyboard/shortcut where specified | FR-EDIT-01 | E3, C |
| AC-EDIT-02 | Saved content is validated JSON; a payload with a disallowed node/mark/`javascript:` link is rejected with 422 | FR-EDIT-02 | U, F |
| AC-EDIT-03 | Inserting an image from the library yields a `figureImage` node; public page renders `srcset` AVIF/WebP with width/height | FR-EDIT-03 | E6 |
| AC-EDIT-04 | Pasting a YouTube URL creates a `youtubeEmbed`; public page loads no YouTube iframe until play and uses `youtube-nocookie.com` | FR-EDIT-04 | E7, C |
| AC-EDIT-05 | After closing the tab with unsaved edits, reopening offers recovery that restores ≥ the last 10 s of work | FR-EDIT-05 | E13 |
| AC-EDIT-06 | Rendering parity: all fixtures produce structurally equivalent output in PHP and React renderers | ADR-006 | U (CI) |
| AC-EDIT-07 | Publishing is blocked if an image lacks alt text and is not marked decorative | Workflow §5 | F |

## 4. Talk Shows

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-TALK-01 | Embed mode requires a valid YouTube URL; detail page shows facade and nocookie player | FR-TALK-02/04 | E8 |
| AC-TALK-02 | External mode card opens `external_url` in a new tab with `rel="noopener noreferrer"` | FR-TALK-03 | E9 |
| AC-TALK-03 | External-mode items return 404 on internal URL and are excluded from sitemap | Content model §4 | F |
| AC-TALK-04 | Guests/hosts display on detail page; mode switch clears incompatible fields after confirmation | FR-TALK-01 | C |

## 5. Publications

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-PUB-01 | Each row links directly to `original_url`; outbound click event is recorded | FR-PUB-02 | E10 |
| AC-PUB-02 | Description > 300 chars rejected; duplicate original URL rejected | FR-PUB-01 | F |
| AC-PUB-03 | Filters by outlet/category/year work and persist in URL | FR-PUB-03 | C |

## 6. Research

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-RES-01 | PDF upload accepted (≤ 50 MB), non-PDF disguised as PDF rejected | FR-RES-03 | F |
| AC-RES-02 | DOI validates and renders `https://doi.org/…`; invalid DOI rejected | FR-RES-04 | U |
| AC-RES-03 | Download endpoint increments counter and redirects to file | FR-RES-03 | F |
| AC-RES-04 | Citation text and BibTeX are copyable | FR-RES-05 | C |

## 7. Photography, Achievements

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-PHOTO-01 | Bulk upload of 20 images creates photos with variants; processing status visible | FR-PHOTO-06 | F, M |
| AC-PHOTO-02 | Lightbox supports ←/→/Esc/swipe, traps focus and restores it on close | FR-PHOTO-04 | E16 |
| AC-PHOTO-03 | GPS coordinates absent from public API/derivatives unless `show_exact_location` | FR-PHOTO-05 | F, U |
| AC-ACH-01 | Achievements grouped by year with type filter; attachments downloadable | FR-ACH-03 | C |

## 8. Engagement, Search, Telegram

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-CONTACT-01 | Valid submission shows confirmation, stores row, queues admin email + Telegram | FR-CONTACT-04/05 | E11 |
| AC-CONTACT-02 | Honeypot filled, time-trap, failed Turnstile or 6th submission/hour are rejected | FR-CONTACT-03 | F |
| AC-CONTACT-03 | If Telegram is down the submission still succeeds and the failure is logged/retried | TG-10 | F |
| AC-NEWS-01 | Subscribing twice or with unknown/existing email returns identical response (no enumeration); confirmation needed to become `confirmed` | FR-NEWS-01 | F |
| AC-SEARCH-01 | Query returns only published, indexable content across 5 types with snippets containing only `<mark>` markup | FR-SEARCH-01/03 | F, E15 |
| AC-SEARCH-02 | Unpublishing removes an item from results ≤ 60 s | FR-SEARCH-04 | F |
| AC-TG-01 | Each enabled event produces one `notification_logs` row; disabled events produce none | TG-04 | F |
| AC-TG-02 | 429/5xx cause retry with backoff; 403 fails permanently and raises admin alert | TG-06 | F |
| AC-TG-03 | Bot token never appears in logs, UI, API or stored payloads | TG-02 | F (scan) |

## 9. Analytics & Privacy

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-ANA-01 | Visiting a public page creates a pageview visible in realtime ≤ 15 s | ANA-09 | E17 |
| AC-ANA-02 | No database column or log line contains a raw IP address for analytics traffic | NFR-PRIV-01 | F (scan) |
| AC-ANA-03 | Same client has the same visitor hash within a UTC day and a different one the next day | ADR-008 | U |
| AC-ANA-04 | Known bots (UA fixtures) are not recorded | ANA-05 | U |
| AC-ANA-05 | With DNT/GPC and `respect_dnt=true`, tracker sends nothing | ANA-12 | C |
| AC-ANA-06 | Retention job removes raw events older than configured days and keeps aggregates | NFR-PRIV-02 | F |
| AC-ANA-07 | Dashboard overview matches aggregate fixtures (visitors, sessions, pageviews, engaged rate) with correct comparison deltas | ANA-10 | F |
| AC-ANA-08 | Admin's own visits and Draft Mode are excluded | ANA-11 | C |

## 10. Cross-cutting & Release Gate

| ID | Criterion | Req | Test |
|----|-----------|-----|------|
| AC-THEME-01 | Toggle cycles Light/Dark/System; choice persists across reload; no flash of wrong theme | TH-01..04 | E14 |
| AC-THEME-02 | All text/background token pairs meet contrast thresholds in both themes | NFR-A11Y-02 | U (script) |
| AC-A11Y-01 | axe finds zero critical/serious issues on every page type in both themes | NFR-A11Y-01 | C/E |
| AC-A11Y-02 | Full keyboard operation of nav, forms, lightbox, filters, editor | NFR-A11Y-01 | E, M |
| AC-PERF-01 | Lighthouse mobile: Perf ≥ 90, A11y/BP/SEO ≥ 95 on Home, Article, Gallery | NFR-PERF-02 | CI |
| AC-PERF-02 | List endpoints satisfy query-count budgets (no N+1) | NFR-PERF-03 | F |
| AC-SEO-01 | `sitemap.xml`, `robots.txt`, `rss.xml` valid; noindex rules honoured; canonical per page | SEO §5–8 | C, M |
| AC-SEC-01 | Security checklist ([SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md) §15) fully ticked | NFR-SEC-01 | M |
| AC-SEC-02 | Hostile uploads (PHP-in-JPG, SVG script, oversized pixels) rejected or neutralised | SEC-UP | F |
| AC-OPS-01 | Daily backup runs, is encrypted, offsite; restore drill passes checklist | NFR-REL-02 | M |
| AC-OPS-02 | System Health shows green; alerts fire for simulated failures (queue stalled, disk, backup stale) | FR-ADM-03 | F, M |
| AC-OPS-03 | Zero-downtime deploy with rollback proven on staging | Deployment §7 | M |

### Release Gate (all must be true)

1. All **Must** FRs implemented; no open P1/P2 defects.
2. All AC items above pass (automated where marked).
3. CI green including nightly E2E, visual, audit.
4. Security checklist, SEO checklist, go-live checklist complete.
5. Owner UAT sign-off on staging with real content.
6. Docs updated; CHANGELOG entry; version tagged.
