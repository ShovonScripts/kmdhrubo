# Functional Requirements

**Purpose:** Numbered, testable functional requirements. Priority: **M** = MVP, **S** = V1.1, **F** = Future.
**Related:** [PUBLIC_WEBSITE_SPECIFICATION.md](PUBLIC_WEBSITE_SPECIFICATION.md), [ADMIN_CMS_SPECIFICATION.md](ADMIN_CMS_SPECIFICATION.md), [ACCEPTANCE_CRITERIA.md](ACCEPTANCE_CRITERIA.md)

## 1. Homepage (FR-HOME)

| ID | Requirement | P |
|----|-------------|---|
| FR-HOME-01 | Homepage is composed of ordered, toggleable **sections** stored in `page_sections` for page `home` | M |
| FR-HOME-02 | Section types: `hero`, `intro`, `featured_posts`, `latest_publications`, `featured_talk_shows`, `research_highlights`, `photo_highlights`, `achievements`, `selected_works`, `contact_cta`, `newsletter`, `custom_richtext` | M |
| FR-HOME-03 | Each section has title, eyebrow, optional description, item-selection mode (`auto_latest`, `auto_featured`, `manual`) and item limit | M |
| FR-HOME-04 | Admin can reorder (drag), enable/disable, and preview sections | M |
| FR-HOME-05 | Hero shows name, designation list (rotating text NOT required; static list), short intro, primary/secondary CTA, optional portrait | M |
| FR-HOME-06 | Newsletter section renders only when newsletter feature enabled | M |

## 2. About & Profile (FR-ABOUT)

| ID | Requirement | P |
|----|-------------|---|
| FR-ABOUT-01 | Profile entity holds name, headline, designations[], short bio, long bio (Tiptap JSON), portrait, location, email (public optional), research interests[], expertise[] | M |
| FR-ABOUT-02 | Education history CRUD (institution, degree, field, start/end, description, logo, sort) | M |
| FR-ABOUT-03 | Experience CRUD (organization, role, type, start/end/current, description, location) | M |
| FR-ABOUT-04 | Career timeline derived from education, experience, achievements, and manual milestones flagged `show_on_timeline` | M |
| FR-ABOUT-05 | CV download: uploaded PDF with download tracking event | M |
| FR-ABOUT-06 | Social links (platform, URL, icon key, sort, visibility) | M |

## 3. Blog & Articles (FR-POST)

| ID | Requirement | P |
|----|-------------|---|
| FR-POST-01 | Post fields: title, subtitle, slug (unique, auto + editable), excerpt, featured image (+alt, caption, credit), content JSON, categories (≥1, one primary), tags, SEO, OG image, status, published_at, is_featured, reading time, author | M |
| FR-POST-02 | Statuses `draft`, `scheduled`, `published`, `archived`; transitions per [CONTENT_WORKFLOW.md](CONTENT_WORKFLOW.md) | M |
| FR-POST-03 | Scheduled posts auto-publish within 60 s of `published_at` | M |
| FR-POST-04 | Reading time auto-calculated, overrideable | M |
| FR-POST-05 | Related posts: shared primary category + tag overlap score, max 3 (manual override list optional) | M |
| FR-POST-06 | Social share links: X, Facebook, LinkedIn, WhatsApp, Telegram, copy link, email | M |
| FR-POST-07 | List pages: paginate 12/page, filter by category/tag/year, sort by newest | M |
| FR-POST-08 | Content formats supported: text, images, YouTube, external links, mixed | M |
| FR-POST-09 | Slug change creates automatic 301 redirect entry | M |
| FR-POST-10 | Revision history (last 20) and autosave recovery | M |
| FR-POST-11 | Archive page by year/month | S |
| FR-POST-12 | Table of contents auto-generated from H2/H3 on long posts (toggle per post) | S |

## 4. Rich Text Editor (FR-EDIT)

Detailed list and acceptance in [RICH_TEXT_EDITOR_SPECIFICATION.md](RICH_TEXT_EDITOR_SPECIFICATION.md). Summary requirements:

| ID | Requirement | P |
|----|-------------|---|
| FR-EDIT-01 | All formatting features enumerated in the brief available in toolbar and/or shortcuts | M |
| FR-EDIT-02 | Content saved as validated Tiptap JSON; invalid nodes rejected server-side | M |
| FR-EDIT-03 | Images inserted from Media Library, with resize, alignment, caption, alt | M |
| FR-EDIT-04 | YouTube/video embed via URL paste with provider allowlist | M |
| FR-EDIT-05 | Autosave every 10 s of inactivity to server revision + local fallback; draft recovery prompt | M |
| FR-EDIT-06 | Find & replace, word/char count, reading time, fullscreen, preview | M |
| FR-EDIT-07 | Editor supports light/dark theme in admin | M |
| FR-EDIT-08 | Editor component reusable for posts, pages, biography, research abstracts | M |

## 5. Talk Shows (FR-TALK)

| ID | Requirement | P |
|----|-------------|---|
| FR-TALK-01 | Fields: headline, subheadline, description (rich text), thumbnail, mode (`embed` / `external`), youtube_url, youtube_id (parsed), external_url, external_source_name, guest info (JSON list: name, title, org, url), host info (JSON), show_date, category, tags, featured, status, SEO | M |
| FR-TALK-02 | Embed mode: detail page shows privacy-enhanced YouTube embed (`youtube-nocookie.com`) with lite-load facade | M |
| FR-TALK-03 | External mode: card and detail CTA link to `external_url` (`target=_blank`, `rel="noopener noreferrer"`); card click redirects directly | M |
| FR-TALK-04 | Validation: embed mode requires valid YouTube URL; external mode requires https URL | M |
| FR-TALK-05 | List with filter by category, year; featured strip | M |

## 6. Publications (FR-PUB)

| ID | Requirement | P |
|----|-------------|---|
| FR-PUB-01 | Fields: headline, media organization (FK to `media_organizations`: name, logo, website), thumbnail, published_on, short description (≤ 300 chars), original_url, category, featured, status, SEO | M |
| FR-PUB-02 | No internal detail page by default; cards link directly to `original_url` (`rel="noopener noreferrer"`). Optional internal "stub" page for SEO is **not** created | M |
| FR-PUB-03 | Filter by outlet, category, year | M |
| FR-PUB-04 | Link health check job flags broken original URLs (weekly) | S |

## 7. Research (FR-RES)

| ID | Requirement | P |
|----|-------------|---|
| FR-RES-01 | Research item types: `project`, `paper`, `working_paper`, `published_research`, `conference`, `academic_project`, `document` | M |
| FR-RES-02 | Fields: title, type, abstract (rich text), authors (JSON), venue, status (`ongoing`,`completed`,`under_review`,`published`), publication_date, DOI, citation (text + BibTeX), external_url, keywords, category, featured, SEO | M |
| FR-RES-03 | Files: multiple PDFs/documents via `research_files` with label and download count | M |
| FR-RES-04 | DOI rendered as `https://doi.org/{doi}` link; validated pattern | M |
| FR-RES-05 | "Cite this" block with copy button (plain + BibTeX) | S |
| FR-RES-06 | External academic profile links (Google Scholar, ORCID, ResearchGate, Academia, SSRN) in profile | M |
| FR-RES-07 | `ScholarlyArticle` structured data only for items with real publication data | S |

## 8. Photography (FR-PHOTO)

| ID | Requirement | P |
|----|-------------|---|
| FR-PHOTO-01 | Albums (title, slug, description, cover, category, date, location, featured, status) | M |
| FR-PHOTO-02 | Photos (image, title, caption, description, alt, location text + optional lat/lng, taken_at, camera metadata (EXIF subset), credit, album, category, featured, sort) | M |
| FR-PHOTO-03 | Gallery grid (responsive masonry or justified), album page, photo detail page | M |
| FR-PHOTO-04 | Fullscreen lightbox viewer with keyboard (←/→/Esc) and swipe | M |
| FR-PHOTO-05 | EXIF GPS stripped from public derivatives unless "show exact location" enabled | M |
| FR-PHOTO-06 | Bulk upload to album | M |

## 9. Achievements (FR-ACH)

| ID | Requirement | P |
|----|-------------|---|
| FR-ACH-01 | Types: `award`, `certification`, `scholarship`, `academic`, `recognition`, `milestone` | M |
| FR-ACH-02 | Fields: title, type, issuer, date, description, url, images/documents (via `mediables`), featured, show_on_timeline | M |
| FR-ACH-03 | Public list grouped by year with type filter | M |

## 10. Contact (FR-CONTACT)

| ID | Requirement | P |
|----|-------------|---|
| FR-CONTACT-01 | Form: name, email, category, subject, message, consent checkbox | M |
| FR-CONTACT-02 | Categories configurable in settings (default: General, Media Inquiry, Speaking/Interview, Research Collaboration, Photography, Other) | M |
| FR-CONTACT-03 | Spam protection: Turnstile (or honeypot + time-trap) + rate limit 5/hour/IP | M |
| FR-CONTACT-04 | Server-side validation; inline errors; success confirmation; optional auto-reply email | M |
| FR-CONTACT-05 | Admin email + Telegram notification via queue | M |
| FR-CONTACT-06 | Admin inbox: status (`new`,`read`,`replied`,`spam`,`archived`), notes, export CSV | M |

## 11. Search (FR-SEARCH)

| ID | Requirement | P |
|----|-------------|---|
| FR-SEARCH-01 | Search across posts, talk shows, publications, research, pages | M |
| FR-SEARCH-02 | Filter by content type; sort by relevance (default) or date | M |
| FR-SEARCH-03 | Paginated (10/page), highlighted snippets, min query length 2 | M |
| FR-SEARCH-04 | Only `published` and non-`noindex`-excluded content indexed; unpublish removes from index within 60 s | M |
| FR-SEARCH-05 | Search query logging (aggregated, no user ID) for admin insight | S |

## 12. Newsletter (FR-NEWS) — optional

| ID | Requirement | P |
|----|-------------|---|
| FR-NEWS-01 | Email-only form; double opt-in confirmation email; token expiry 48 h | M-opt |
| FR-NEWS-02 | One-click unsubscribe link | M-opt |
| FR-NEWS-03 | Admin list, export, manual remove; Telegram alert on confirmed signup | M-opt |

## 13. Pages, Navigation, Redirects (FR-CMS)

| ID | Requirement | P |
|----|-------------|---|
| FR-CMS-01 | Static pages (privacy, terms, colophon, custom) with Tiptap content and SEO | M |
| FR-CMS-02 | Menus (`header`, `footer`, `footer_legal`) with nested items, internal/external links | M |
| FR-CMS-03 | Redirect manager (301/302/410) with hit counter | M |
| FR-CMS-04 | Global settings: site identity, SEO defaults, social, contact categories, feature flags, analytics, retention, Telegram | M |

## 14. Analytics (FR-ANA)

See [ANALYTICS_SYSTEM.md](ANALYTICS_SYSTEM.md). Requirements ANA-01…ANA-12 are defined there and are part of MVP unless marked otherwise.

## 15. Telegram (FR-TG)

See [TELEGRAM_NOTIFICATION_SYSTEM.md](TELEGRAM_NOTIFICATION_SYSTEM.md). Requirements TG-01…TG-10 defined there.

## 16. Admin & Governance (FR-ADM)

| ID | Requirement | P |
|----|-------------|---|
| FR-ADM-01 | Role-based access; granular permissions per resource | M |
| FR-ADM-02 | Activity log for create/update/delete/publish/login events | M |
| FR-ADM-03 | System Health page (queue, scheduler heartbeat, disk, DB, Redis, last backup) | M |
| FR-ADM-04 | Backup management page (list, trigger, download link for Super Admin) | M |
| FR-ADM-05 | Two-factor authentication (TOTP) for admin users | M |

## 17. Traceability

Each FR maps to acceptance criteria in [ACCEPTANCE_CRITERIA.md](ACCEPTANCE_CRITERIA.md) and to roadmap tasks in [DEVELOPMENT_PHASES.md](DEVELOPMENT_PHASES.md).
