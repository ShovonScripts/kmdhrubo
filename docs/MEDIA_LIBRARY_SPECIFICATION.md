# Media Library Specification

**Purpose:** Specify uploads, storage, processing, metadata, usage tracking, serving and the admin Media Library UI.
**Related:** [RICH_TEXT_EDITOR_SPECIFICATION.md](RICH_TEXT_EDITOR_SPECIFICATION.md), [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md), [DATABASE_DESIGN.md](DATABASE_DESIGN.md)

## 1. Supported Types & Limits

| Kind | MIME (validated by content sniffing, not extension) | Max size | Notes |
|------|------------------------------------------------------|----------|-------|
| Image | `image/jpeg`, `image/png`, `image/webp`, `image/avif`, `image/gif` | 25 MB | Max 12,000 px longest side; GIF first-frame variants |
| SVG | `image/svg+xml` | 500 KB | **Only for Super Admin/Admin**, sanitised (strip scripts, `foreignObject`, event attrs, external refs); served with `Content-Security-Policy: sandbox` and never inlined |
| Document | `application/pdf` | 50 MB | Research files, CV, certificates |
| Video | `video/mp4`, `video/webm` | 250 MB | Poster required for use in editor; YouTube preferred |
| Audio | `audio/mpeg`, `audio/mp4` | 100 MB | Stored; no public player in MVP |
Configurable in `config/kmdhrubo.php`. PHP/Nginx limits aligned (`upload_max_filesize`, `post_max_size`, `client_max_body_size` ≥ 260 MB for videos).

Blocked outright: executables, scripts, HTML, archives (unless Super Admin enables zip for datasets — [FUTURE]).

## 2. Upload Pipeline

```mermaid
flowchart TD
  U[Upload chunk/stream] --> V1[Validate size, extension allowlist]
  V1 --> V2[Sniff MIME with finfo + decode image header]
  V2 -->|fail| X[Reject 422]
  V2 --> H[Compute SHA-256]
  H --> D{Duplicate checksum?}
  D -- yes --> R[Offer reuse existing]
  D -- no --> S[Store original under random path]
  S --> M[Create media row status=pending]
  M --> Q[Queue GenerateMediaVariants]
  Q --> P[Strip GPS/EXIF from derivatives, extract safe EXIF, auto-orient]
  P --> G[Generate AVIF/WebP/JPEG at 320/640/960/1280/1920 + blur placeholder]
  G --> Rdy[status=ready, variants JSON]
```

- **Storage path:** `media/{YYYY}/{MM}/{ulid}/{slug}.{ext}`; variants in the same folder `{slug}-{w}.{fmt}`. Original filename kept only in DB (`original_name`), sanitised for display.
- **Images re-encoded** for derivatives (no pass-through of uploaded bytes for public variants) which neutralises polyglot payloads. The **original** is stored privately (not publicly linked) unless `kind` is document/video (served directly).
- **Variants:** widths ≤ original width only (no upscaling); quality AVIF 55, WebP 78, JPEG 82 (mozjpeg if available); strip all metadata except ICC profile; `blur_data_url` 16 px wide JPEG base64.
- **Photography:** also stores "display" 2560 variant optionally (setting) and extracts EXIF subset (camera, lens, ISO, aperture, shutter, focal length, taken_at). GPS retained in DB only for admin prefill (never exposed unless `show_exact_location`).
- **Chunked upload** via `/admin-api/media/upload` (Filament FileUpload with chunk size 5 MB, or tus-style endpoint) with progress and resumability for ≥ 25 MB files.
- **Rate limit** admin uploads 60/min/user.

## 3. Storage & Serving

| Environment | Disk | URL |
|-------------|------|-----|
| Local/dev | `public` disk (`storage/app/public`, symlinked) | `http://localhost/storage/...` |
| Production default | `public` disk on VPS, served by Nginx at `https://media.kmdhrubo.com/` (ASM-12) | static, long-cache |
| Production option | S3-compatible (Cloudflare R2 / Backblaze B2 / DO Spaces) via `FILESYSTEM_DISK=s3`, public bucket or CDN domain | same URL contract |

- Static headers: `Cache-Control: public, max-age=31536000, immutable` (paths are content-addressed by ULID folder; replacing a file generates a **new path version** `/v{n}/` to bust caches).
- `X-Content-Type-Options: nosniff`; PDFs `Content-Disposition: inline` with filename; downloads counted via API endpoint for research files.
- Media host has **no cookies** and no PHP execution (`location ~ \.php$ { return 404; }`).
- Private originals: `storage/app/private/originals/…` (not web-accessible) for images; admin can download via signed URL.

## 4. Metadata

`alt_text`, `title`, `caption`, `credit`, `folder`, dimensions, size, MIME, checksum, EXIF subset, uploader, timestamps, usage count (derived). Per-use overrides (alt/caption in rich text and `featured_image_*` columns) supersede library defaults without mutating the library record.

## 5. Usage Tracking & Deletion Rules

- `mediables` + direct FK columns provide the **usage list** shown in the media detail panel (links to the using records).
- Rich text usage extracted on each save (`MediaReferenceExtractor`) → `mediables(collection='inline')`.
- Deleting media in use is blocked with a list of usages (override: "Replace with…" action swaps references).
- Soft delete → file retention 30 days → purge job removes originals/variants after confirming no usages.
- Orphan scan command `media:orphans` lists files without DB rows and rows without files.

## 6. Admin UI (`MediaLibraryPage`)

| Feature | Detail |
|---------|--------|
| Views | Grid (thumbnails) / List (table); infinite scroll |
| Filters | Kind, folder, date range, uploader, unused, missing alt text |
| Search | filename, title, alt, caption |
| Upload | Drag-drop zone, multi-file, progress, retry, duplicate detection prompt |
| Folders | Virtual folders (`folder` path string); move action; create/rename |
| Detail panel | Preview, metadata form, copy URL, usage list, replace file, download original, delete |
| Bulk actions | Move, delete (if unused), set credit, add to album (photos) |
| Picker mode | Same UI in modal, `kind` and `max` constraints, returns ULIDs |
| Accessibility | Keyboard selection, `aria-selected`, alt text prompt on upload |
| Permissions | `media.manage`, authors limited to own uploads for delete |

## 7. Image Security Checklist (summary)

MIME sniffing + decode test, re-encode derivatives, size/dimension caps (decompression bomb guard with `Imagick::setResourceLimit`), strip metadata, random storage paths, sanitised SVG or disabled, no direct execution, SSRF-safe remote import (resolve DNS, block private ranges, 10 s timeout, 15 MB cap, redirect limit 3), antivirus optional (`clamav`) for documents [V1.1]. Full list in [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md).

## 8. API Exposure

Media objects appear only embedded in content responses (see [API_SPECIFICATION.md](API_SPECIFICATION.md) §2). There is no public media listing endpoint.
