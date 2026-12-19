# Content Workflow

**Purpose:** Define lifecycle states, transitions, permissions, scheduling, revalidation and editorial checklists.
**Related:** [CONTENT_MODEL.md](CONTENT_MODEL.md), [USER_ROLES_AND_PERMISSIONS.md](USER_ROLES_AND_PERMISSIONS.md), [BACKEND_ARCHITECTURE.md](BACKEND_ARCHITECTURE.md)

## 1. States

| State | Meaning | Public visibility |
|-------|---------|-------------------|
| `draft` | Work in progress | Hidden |
| `scheduled` | Approved; `published_at` in the future | Hidden until due |
| `published` | Live (`published_at <= now`) | Visible |
| `archived` | Retired; kept for reference | Unlisted (posts: URL resolves with noindex; others 404) |
| *(trashed)* | Soft-deleted (`deleted_at`) — orthogonal to status | Hidden everywhere |

## 2. State Machine

```mermaid
stateDiagram-v2
  [*] --> draft: create
  draft --> published: Publish now (publish perm)
  draft --> scheduled: Schedule (future date)
  scheduled --> draft: Unschedule
  scheduled --> scheduled: Reschedule
  scheduled --> published: scheduler at due time
  published --> draft: Unpublish
  published --> archived: Archive
  archived --> published: Republish
  archived --> draft: Restore to draft
  draft --> [*]: Trash (soft delete)
  archived --> [*]: Trash
  published --> published: Edit & update
```

Rules:
- Only users with `{resource}.publish` can move to `scheduled`/`published`, unpublish, archive.
- Authors can only create/edit **own drafts**; an Author's "Submit for review" sets `needs_review` flag (visible badge, Telegram optional) — implemented as a boolean on posts via `review_requested_at` **[V1.1]**; in MVP Authors notify the Editor out-of-band.
- Trashing a published item first unpublishes it (removes from index, sitemap, cache).
- `published_at` semantics: for `published` it is the **public date shown**; editing it on a published item is allowed (admin warning: changes ordering and RSS GUID **not** changed — GUID is stable `post:{id}`).
- Scheduling requires `published_at > now() + 1 minute` in site timezone.

## 3. Transition Side-Effects (Actions)

| Transition | Side effects |
|------------|--------------|
| → `published` | Validate publish checklist (§5); set `published_at = now()` if empty; regenerate derived fields; sync `mediables`; index in `search_index`; `seo` default fill; create revision `publish`; dispatch `RevalidateFrontend([...tags])`; Telegram `article_published`; activity log |
| → `scheduled` | Validate checklist; store `published_at`; revision; Telegram `article_scheduled`; activity log |
| `scheduled` → `published` (scheduler) | Same as publish; actor = system; runs under DB row lock (`SELECT … FOR UPDATE SKIP LOCKED`) to prevent double publish |
| `published` → `draft`/`archived` | Remove from search index; revalidate tags (`post:{slug}`, lists, `sitemap`, `home`); keep redirects untouched |
| Edit published item | Save creates revision; derived fields regenerated; slug change → auto-301 + revalidate both old and new tags; `updated_at` drives `dateModified` and sitemap `lastmod` (only when content/title/media changed — not for view counters) |
| Trash | Unpublish effects + hide in admin default view; restore returns to `draft` |

Tags revalidated on content changes: `posts`, `post-list`, `post:{slug}`, `home`, `sitemap`, category/tag list tags, `search` is dynamic (no tag).

## 4. Scheduler Logic (`content:publish-due`)

```
every minute:
  for type in [post, talk_show, publication, research, album, photo, achievement, page]:
     chunk(100) rows where status='scheduled' AND published_at <= now()
        lock row; transition via PublishContent action (same code path as manual)
        on failure: log, keep status 'scheduled', Telegram website_error (deduped), retry next minute
```
Guarantees: at-least-once with idempotent transition (checks status again after lock); latency ≤ 60 s; missed runs (downtime) are caught up on next run, newest `published_at` preserved (not rewritten) so ordering is correct; dry-run flag for restores.

## 5. Publish Checklist (blocking vs warning)

| Check | Posts | Other types | Level |
|-------|:-----:|:-----------:|-------|
| Title/headline present | ✔ | ✔ | Block |
| Slug valid & unique | ✔ | ✔ | Block |
| ≥ 1 category (primary set) | ✔ | — | Block (posts) |
| Body non-empty | ✔ | pages | Block |
| Mode-specific URL valid | — | talk show/publication/research | Block |
| Image alt text for all images (or decorative) | ✔ | thumbnails | Block |
| Featured image set | ✔ | recommended | Warn |
| Excerpt present (≤ 300 for publication description) | ✔ | publication | Warn / Block(pub > 300) |
| Meta description present (or auto-fallback OK) | ✔ | ✔ | Warn |
| Heading structure OK | ✔ | pages | Warn |
| External links valid scheme | ✔ | ✔ | Block |
| Spell-check (browser native) | ✔ | — | Info |

## 6. Editorial Roles in Practice

- **Owner (Super Admin/Admin):** full control, publishes directly.
- **Editor/assistant:** drafts and publishes after owner's instruction, manages media/contacts.
- **Author (optional):** drafts only.
Two-person approval is not enforced (ASM-01); can be added through `review_requested_at` + notifications.

## 7. Revisions

- Created on: manual save, publish/update, autosave (collapsed). Stored in `content_revisions.snapshot` (title, subtitle, excerpt, content_json, featured image refs, taxonomy ids, seo).
- Retention: last 20 per item (autosaves count within); pruned after save.
- Restore: loads snapshot into the form as an **unsaved change** (user reviews and saves) — never silently overwrites.
- Diff view: text-level diff of `content_text` + metadata table of changed fields.

## 8. Slugs & Redirects Workflow

1. Slug auto-generated from title on first save while draft; editable until first publish freely.
2. After publish, editing slug shows confirmation: "A 301 redirect will be created from the old URL."
3. System creates `redirects` row (`is_auto=1`), collapses chains, and revalidates affected tags.
4. Deleting content: option "Redirect to…" or "Return 410".

## 9. Homepage & Curation Workflow

Mark items `is_featured`; sections in `auto_featured` mode pick them; `manual` sections list explicit ids. Changes to featured flags trigger `home` revalidation. Admin "Preview home" opens Draft Mode.

## 10. Preview Workflow

1. Author clicks **Preview** → Laravel builds a signed URL (expires 30 min) → `https://kmdhrubo.com/api/draft?secret=…&type=post&id=…&sig=…`.
2. Next route handler validates signature + `DRAFT_SECRET`, enables Draft Mode, redirects to the page; page fetches `/api/v1/preview/{type}/{id}` with service token (`no-store`).
3. Draft banner "Preview — not published" with exit link; `noindex`; analytics disabled.

## 11. Moderation of Inbound Content

Contact messages: `new → read → replied | spam | archived`; spam auto-flag by score ≥ 5 (still stored 90 days, then pruned). Newsletter: `pending → confirmed → unsubscribed`; pending purged after 7 days. Comments: disabled (ADR-015).

## 12. Content Governance

Quarterly content audit: broken publication links (link checker), missing alt/SEO, outdated research statuses, unpublished drafts > 90 days (dashboard widget). Content licensing notes: images require `credit` for non-owned works; publications link-out only.
