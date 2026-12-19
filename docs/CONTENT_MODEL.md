# Content Model

**Purpose:** Describe every content type, its purpose, public exposure, relations and editorial rules in one place.
**Related:** [DATABASE_DESIGN.md](DATABASE_DESIGN.md), [CONTENT_WORKFLOW.md](CONTENT_WORKFLOW.md), [API_SPECIFICATION.md](API_SPECIFICATION.md)

## 1. Overview

```mermaid
flowchart LR
  subgraph Authored on-site
    Post[Post / Article]
    Page[Static Page]
    Res[Research item]
    Photo[Photo & Album]
    Ach[Achievement]
    Prof[Profile, Education, Experience]
  end
  subgraph Catalogue of off-site work
    Pub[Publication]
    Talk[Talk show / Appearance]
  end
  Post --- Cat[Category]
  Post --- Tag[Tag]
  Talk --- Cat
  Pub --- Org[Media Organization]
  Res --- File[Research File]
  Post --- Media[(Media)]
  Photo --- Media
  Home[Homepage Sections] -. curate .-> Post & Pub & Talk & Res & Photo & Ach
```

## 2. Type Catalogue

| Type | Purpose | Public URL | Body rich text | Status workflow | Searchable | In sitemap | Taxonomy |
|------|---------|-----------|:--:|:--:|:--:|:--:|----------|
| Post | Original articles/essays | `/blog/{slug}` | ✔ | ✔ | ✔ | ✔ | N categories (1 primary) + tags |
| Page | Static content (privacy, terms, custom) | `/{slug}` | ✔ | ✔ | ✔ (flag) | ✔ | — |
| Talk show (embed) | Video appearance hosted on YouTube | `/talk-shows/{slug}` | ✔ (description) | ✔ | ✔ | ✔ | 1 category + tags |
| Talk show (external) | Appearance link-out | none (card → external) | summary only | ✔ | ✔ (links out) | ✘ | 1 category + tags |
| Publication | Article published elsewhere | none (row → original) | short description | ✔ | ✔ (links out) | ✘ | 1 category, outlet |
| Research item | Paper/project/document | `/research/{slug}` | ✔ (abstract) | ✔ | ✔ | ✔ | 1 category + tags + keywords |
| Album | Photo grouping | `/photography/albums/{slug}` | description text | ✔ | ✘ (v1) | ✔ | 1 category |
| Photo | Single photograph | `/photography/photos/{slug}` | caption/description text | ✔ | ✘ (v1) | ✔ | 1 category + tags |
| Achievement | Award/certification/milestone | none (listed on `/achievements`) | description text | ✔ | ✘ | ✘ | type + 1 category |
| Profile | The owner's identity | `/about` | ✔ (bio) | — (singleton) | — | ✔ (about) | — |
| Education / Experience | Timeline entries | on `/about` | plain text | visibility flag | ✘ | — | — |
| Homepage section | Layout block | `/` | custom type only | enabled flag | ✘ | — | — |
| Menu / item | Navigation | — | — | visibility | — | — | — |
| Category / Tag | Taxonomy | `/blog/category/{slug}`, `/blog/tag/{slug}` (posts only in v1) | description | — | ✘ | ✔ if ≥ 1 item | — |

## 3. Field Reference (editorial summary)

| Type | Required | Optional | Derived (system) |
|------|----------|----------|------------------|
| Post | title, slug, content, ≥ 1 category, status | subtitle, excerpt, featured image(+alt/caption/credit), tags, SEO, featured flag, ToC flag, related override | content_html, content_text, word_count, reading_time, toc, search doc, revisions |
| Talk show | headline, mode, show_date, mode-specific URL | subheadline, description, thumbnail, guests, hosts, program, category, tags, SEO, featured | youtube_id, embed_url |
| Publication | headline, outlet, original_url, published_on | thumbnail, description (≤ 300), category, featured, SEO | original_url_hash, link_status |
| Research | title, type, research_status | abstract, authors, venue, date, DOI, citation/BibTeX, files, external_url, keywords, category, tags | doi_url, download counts |
| Album | title, slug | cover, description, date, location, category | photo_count |
| Photo | image, alt text, title | caption, description, location, taken_at, credit, album, category, tags | EXIF subset, blur placeholder |
| Achievement | title, type, achieved_on | issuer, description, url, attachments, category, featured, timeline flag | — |
| Page | title, slug, content | template, SEO, show_in_search | — |

## 4. Business Rules

1. **Slugs** unique per type, lowercase ASCII; reserved: `blog, talk-shows, publications, research, photography, achievements, contact, search, about, api, admin, rss.xml, sitemap.xml, robots.txt, _next, media, privacy` (privacy is a system page and allowed only for that system page).
2. A post **must** have exactly one primary category.
3. Talk show `mode=embed` requires a valid YouTube URL; `mode=external` requires an `https` URL; switching mode clears the other field after confirmation.
4. Publications never store article bodies; description ≤ 300 chars (ASM-14); duplicate `original_url` blocked.
5. External-mode talk shows and publications are **never** assigned an internal URL; the frontend must not generate one.
6. Photos with GPS data: coordinates are stored for admin only; public output requires `show_exact_location`.
7. Research with `doi` must match `^10\.\d{4,9}/\S+$`; `doi_url` derived.
8. Deleting a category with items is blocked (RESTRICT for posts) or reassign flow offered; other types fall back to `NULL`.
9. Media used in published content cannot be hard-deleted.
10. Archived content is unlisted from lists/search/sitemap but its URL still resolves with `noindex` and a banner "This article has been archived" (posts only); other archived types return 404.
11. `featured` items are limited by display slots, not by count; ordering = `published_at` desc unless manual order set (sort_order).
12. Homepage "manual" sections may only reference **published** items; unpublishing an item silently drops it from the section.

## 5. Display Rules (public)

| Type | List card fields | Default sort |
|------|------------------|--------------|
| Post | image, category, title, excerpt (2 lines), date, reading time | published_at desc |
| Talk show | thumbnail, headline, program/source, date, mode indicator (↗ for external) | show_date desc |
| Publication | outlet (logo/name), headline, date, description, ↗ | published_on desc |
| Research | type label, title, authors, venue/year, DOI chip, file/PDF chip | publication_date desc (nulls last) |
| Album | cover, title, count, date | event_date desc / sort_order |
| Photo | image (no overlay text), title on hover/focus | taken_at desc / sort_order |
| Achievement | year, title, issuer, type label | achieved_on desc |

## 6. Taxonomy Seed (starter; editable)

- post: Journalism, Research Notes, Opinion, Photography Essays, Student Life, Books & Writing
- talk_show: Interviews, Panels, Hosted Shows
- publication: Reporting, Features, Opinion & Analysis, Research Commentary
- research: Journalism Studies, Migration, Media & Society (placeholder — owner to edit)
- photo: Portraits, Street, Documentary, Travel
- achievement: (types serve as classification; category optional)
