# Rich Text Editor Specification (Tiptap)

**Purpose:** Complete architecture of the reusable custom editor: features, extensions, toolbar, JSON schema, validation, rendering, media handling, autosave.
**Related:** [MEDIA_LIBRARY_SPECIFICATION.md](MEDIA_LIBRARY_SPECIFICATION.md), [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md), [THEME_SYSTEM.md](THEME_SYSTEM.md), [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md)

## 1. Principles

1. **JSON is the source of truth** (ADR-005). HTML/text are derived on the server.
2. **One schema, three consumers:** the editor (Tiptap/ProseMirror), the PHP validator/renderer, and the React renderer. A single versioned schema definition (a JSON Schema file `editor-schema.v1.json` shared by backend and frontend) prevents drift.
3. **Closed world:** only whitelisted nodes/marks/attrs are allowed. Unknown content is stripped on paste and rejected on save.
4. **Reusable:** packaged as `resources/js/editor/` (a framework-agnostic ES module `createEditor(options)`) wrapped by a Filament field. Presets: `full` (posts), `standard` (pages, biography), `basic` (abstracts, descriptions).

## 2. Feature Matrix

| Feature | Tiptap extension / approach | Presets |
|---------|-----------------------------|---------|
| Bold, Italic, Strike | StarterKit | all |
| Underline | `@tiptap/extension-underline` | all |
| Headings H1–H6 | Heading (levels 1–6). **H1 reserved:** in posts the page title is H1, so toolbar offers H2–H4 by default; H1/H5/H6 available via block menu with warning "Use sparingly" (configurable per preset) | full: H2–H6 + H1 (warn); standard: H2–H4 |
| Paragraph formatting | Paragraph, `HardBreak` (Shift+Enter) | all |
| Text align | TextAlign (left, center, right, justify) on paragraph/heading | full, standard |
| Lists (ordered, unordered, nested) | BulletList, OrderedList, ListItem (`Tab`/`Shift+Tab` indent) | all |
| Blockquote | Blockquote (+ optional citation attr) | full, standard |
| Horizontal rule | HorizontalRule | full, standard |
| Links | Link (autolink, `openOnClick:false`), custom link dialog (URL, text, new tab, nofollow, sponsored) | all |
| Image insert/resize/caption/align | Custom `figureImage` node (see §4) | full, standard |
| YouTube | Custom `youtubeEmbed` node (privacy-enhanced) | full |
| Video embed | Custom `videoEmbed` node (self-hosted MP4/WebM from Media Library with poster) | full |
| External embeds | Custom `linkEmbed` node → renders as rich **link card** (no third-party iframes except allowlist: Vimeo, SoundCloud, Spotify) | full |
| Tables | `@tiptap/extension-table` (+row, header, cell), header row toggle, add/remove row/col, no merge in v1 | full |
| Code block | CodeBlockLowlight (languages: plaintext, js, ts, php, json, bash, sql, python, html, css) | full |
| Inline code | Code mark | all |
| Text colour | TextStyle + custom `neutralColor` attr limited to tokens `gray-1..gray-3` | full |
| Highlight | Highlight (multicolor) limited to `highlight-1..3` | full |
| Undo/redo | History | all |
| Find & replace | Custom plugin (decorations): case, whole word, next/prev, replace/all | full, standard |
| Word/char count | CharacterCount extension | all |
| Reading time | Computed `ceil(words / 220)` from settings | full |
| Link editing | Bubble menu on link | all |
| Fullscreen | Toggle class + `Esc` | full, standard |
| Keyboard shortcuts | See §7 | all |
| Preview | Side/overlay preview using public renderer styles (`.prose-editorial`), light/dark switch | full |
| Autosave & recovery | §8 | full, standard |
| Placeholder, Gapcursor, Dropcursor | Standard UX | all |
| Typography (smart quotes, ellipsis) | Typography extension (English) | full, standard |
| Slash menu | `/` block inserter (headings, quote, image, YouTube, table, code, divider) | full |
| Accessibility checks | Inline warnings: missing alt, skipped heading levels, empty links | full |

## 3. Toolbar Layout (`full` preset)

```
[Undo][Redo] | [Paragraph ▾ H2 H3 H4 …] | [B][I][U][S][Code] | [A color ▾][Highlight ▾] |
[Align ▾] | [• List][1. List][Outdent][Indent] | [❝ Quote][― Rule] | [Link] |
[Image][YouTube][Video][Embed][Table][{ } Code block] | [Find][Fullscreen][Preview] | ········ [Words • Chars • Min read • Saved ✓]
```
- Toolbar is sticky within the editor; collapses to an overflow menu < 900 px.
- Contextual **bubble menu** on text selection (B, I, U, link, highlight, clear formatting) and **floating menu** on empty lines (`+` inserter).
- Node-specific toolbars: image (align, size presets 25/50/75/100 %, caption toggle, alt, replace, remove), table (row/col/header/delete), embed (edit URL, remove).
- Icons: Lucide (monochrome); tooltips with shortcut hints; all controls are real `<button>`s with `aria-pressed`/`aria-label`.

## 4. Document Schema (v1)

`doc → block+`. The schema version is stored as a root attribute: `{"type":"doc","attrs":{"schemaVersion":1},"content":[…]}`. Migrations between versions are handled by a `DocumentUpgrader` in PHP.

### Nodes

| Node | Attrs | Content |
|------|-------|---------|
| `paragraph` | `textAlign?: left|center|right|justify` | inline* |
| `heading` | `level: 1–6`, `textAlign?` | inline* |
| `bulletList` / `orderedList` | `start?` (ordered) | listItem+ |
| `listItem` | — | paragraph block* |
| `blockquote` | `cite?: string(≤200)` | block+ |
| `codeBlock` | `language?: enum` | text* |
| `horizontalRule` | — | — |
| `hardBreak` | — | — |
| `figureImage` | `mediaId: ULID` (required), `alt: string≤255`, `decorative: bool`, `caption: string≤300 (inline marks not allowed)`, `credit?: string≤160`, `align: left|center|right|wide|full`, `widthPct: 25|50|75|100`, `link?: url` | — (leaf) |
| `youtubeEmbed` | `videoId: [A-Za-z0-9_-]{6,20}`, `start?: int`, `caption?`, `align: center|wide` | — |
| `videoEmbed` | `mediaId` (video), `posterMediaId?`, `caption?` | — |
| `linkEmbed` | `url` (https, host in allowlist or any for card), `title?`, `provider?` | — |
| `table` / `tableRow` / `tableHeader` / `tableCell` | `colspan/rowspan` fixed 1 in v1 | per ProseMirror table |
| `text` | — | marks |

### Marks
`bold`, `italic`, `underline`, `strike`, `code`, `link {href, target?, rel?}`, `textStyle {color?: gray-1|gray-2|gray-3}`, `highlight {color: highlight-1|highlight-2|highlight-3}`.
Mark exclusions: `code` excludes all other marks except `link`.

### Example
```json
{ "type": "doc", "attrs": { "schemaVersion": 1 }, "content": [
  { "type": "heading", "attrs": { "level": 2 }, "content": [ { "type": "text", "text": "The problem" } ] },
  { "type": "paragraph", "content": [ { "type": "text", "text": "Newsrooms are " }, { "type": "text", "marks": [ { "type": "bold" } ], "text": "shrinking" }, { "type": "text", "text": "." } ] },
  { "type": "figureImage", "attrs": { "mediaId": "01JABCDEF0123456789ABCDEFG", "alt": "An empty newsroom", "caption": "Dhaka, 2026", "align": "wide", "widthPct": 100 } },
  { "type": "youtubeEmbed", "attrs": { "videoId": "dQw4w9WgXcQ", "align": "center" } }
] }
```

## 5. Extension Architecture

```
resources/js/editor/
├─ index.ts                    # createEditor(options): Editor
├─ presets/{full,standard,basic}.ts
├─ schema/editor-schema.v1.json  # shared JSON Schema (also consumed by PHP validator + frontend types)
├─ extensions/
│  ├─ FigureImage.ts           # node view (Alpine/vanilla DOM), resize handles, caption input
│  ├─ YoutubeEmbed.ts          # URL parser, privacy iframe node view
│  ├─ VideoEmbed.ts
│  ├─ LinkEmbed.ts
│  ├─ NeutralColor.ts          # restricted colour attr
│  ├─ FindReplace.ts           # ProseMirror plugin with decorations
│  ├─ SlashMenu.ts  BlockHandle.ts
│  ├─ A11yChecks.ts            # decorations for warnings
│  ├─ Autosave.ts              # debounce + dispatch events
│  └─ Shortcuts.ts
├─ ui/ (Toolbar, BubbleMenu, LinkDialog, ImageDialog, EmbedDialog, FindBar, Statusbar, SlashList)
├─ filament/TiptapField.js     # Alpine component binding to Livewire entangle
└─ styles/editor.css           # uses .prose-editorial tokens
```
Filament integration: Blade component `<x-forms.tiptap-editor wire:model="data.content_json" preset="full" :context="['type'=>'post','id'=>$record?->id]">`. Editor state syncs to Livewire **debounced 800 ms** and on blur/save; large docs sent as JSON string.
Custom attributes only through `addAttributes` with `parseHTML/renderHTML` defined so paste/clipboard remains sane; `renderHTML` also used by tiptap-php for derived HTML.

## 6. Colour & Highlight (monochrome)

Stored as **tokens**, not hex (see [THEME_SYSTEM.md](THEME_SYSTEM.md) §5). Toolbar swatches show light-theme preview with label; theme-aware resolution at render time via classes `text-gray-1` … `bg-highlight-1`.

## 7. Keyboard Shortcuts

| Action | Shortcut |
|--------|----------|
| Bold / Italic / Underline / Strike | ⌘/Ctrl+B / I / U / Shift+X |
| Inline code | ⌘/Ctrl+E |
| Link | ⌘/Ctrl+K |
| Heading 2/3/4 | ⌘/Ctrl+Alt+2/3/4 |
| Paragraph | ⌘/Ctrl+Alt+0 |
| Bullet / Ordered list | ⌘/Ctrl+Shift+8 / 7 |
| Blockquote | ⌘/Ctrl+Shift+B |
| Code block | ⌘/Ctrl+Alt+C |
| Align left/center/right/justify | ⌘/Ctrl+Shift+L/E/R/J |
| Undo / Redo | ⌘/Ctrl+Z / Shift+Z (or Y) |
| Find / Replace | ⌘/Ctrl+F (when editor focused) / ⌘/Ctrl+H |
| Insert image | ⌘/Ctrl+Shift+I |
| Fullscreen | ⌘/Ctrl+Shift+F ; Esc exits |
| Preview | ⌘/Ctrl+Shift+P |
| Save draft | ⌘/Ctrl+S |
| Hard break | Shift+Enter |
| Indent / outdent list | Tab / Shift+Tab |
| Slash menu | `/` at empty line |
A "Keyboard shortcuts" help dialog opens with `?` (when not typing) or from toolbar overflow.

## 8. Autosave & Draft Recovery

```mermaid
sequenceDiagram
  participant Ed as Editor
  participant LS as localStorage
  participant API as Admin API (Livewire/endpoint)
  Ed->>Ed: change (debounce 10s idle / 60s max)
  Ed->>LS: write {docKey, json, ts, serverVersion}
  Ed->>API: POST autosave (content_revisions kind=autosave)
  API-->>Ed: {revisionId, savedAt}
  Ed->>LS: mark synced
  Note over Ed,LS: On open: compare LS.ts vs record.updated_at
  Ed->>Ed: if LS newer & unsynced → prompt "Recover unsaved changes?" (Restore / Discard / View diff)
```
- Server autosave stores into `content_revisions` (kind `autosave`), **does not** overwrite the published `content_json` for published items; for drafts it also updates the draft working copy. Published items edit a *working copy*; "Update" publishes it. (MVP simplification: published posts are edited in place with autosave writing revisions only; the live content changes only on explicit Save.)
- Keep last 20 revisions per item (autosaves collapsed: max 1 per 2 min); pruning job.
- Offline/failed network: status bar "Saved locally"; retries with backoff; `beforeunload` warning when unsynced.
- Conflict detection: save includes `updated_at` version; mismatch → modal (Overwrite / Reload / Compare). Optimistic locking in the Action.
- Local storage key: `kmd:editor:{type}:{id|new}`; entries expire after 14 days; cleared after successful save.

## 9. Validation (server)

`TiptapDocumentValidator` (PHP) executes on save (Filament form rule + API for any future writes):
1. JSON well-formed, depth ≤ 20, node count ≤ 20,000, size ≤ 2 MB.
2. Every node/mark type in whitelist; attrs match JSON Schema (types, enums, lengths).
3. `mediaId` exists, not soft-deleted, correct `kind`.
4. Links: scheme ∈ `http|https|mailto|tel`; `javascript:`/`data:` rejected. External links get `rel="noopener noreferrer"` automatically.
5. YouTube `videoId` regex; `linkEmbed.url` https only; provider allowlist from config.
6. Table dimensions ≤ 20×20 (configurable).
7. Heading policy warnings (non-blocking): skipped levels, multiple H1.
8. Publish-time checks (blocking, only on publish): images have alt or `decorative=true`; no empty headings; at least one text node.

On success the Action derives: `content_html` (tiptap-php renderer → HTMLPurifier whitelist), `content_text`, `word_count`, `reading_time_minutes` (unless manual), `toc` (cached), and syncs `mediables` (usage) via `MediaReferenceExtractor`.

## 10. Rendering

- **Public frontend:** `RichTextRenderer` React component (Server Component) — see [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md) §5. Styles in `.prose-editorial` shared with the editor.
- **Backend HTML (derived):** RSS feed, email previews, search snippets, JSON-LD `articleBody` fallback (not used), accessibility fallback. Never rendered by the frontend as raw HTML.
- Figures render as `<figure><picture>…</picture><figcaption>caption <span class="credit">credit</span></figcaption></figure>`; alignment classes `align-left|right|center|wide|full`.
- YouTube renders facade → iframe `https://www.youtube-nocookie.com/embed/{id}?rel=0&start={s}`; `title` attr from caption/alt; `allow="encrypted-media; picture-in-picture; fullscreen"`; `allowfullscreen`; `referrerpolicy`.
- Tables wrapped in scroll container; first row semantic `<th scope="col">` when header.
- Code blocks: server-side highlighting (Shiki at build/render on the server) to avoid shipping client JS.

## 11. Media Handling in Editor

1. **Insert image:** opens Media Library modal (upload tab + library tab). Selection inserts `figureImage{mediaId, alt prefilled from media.alt_text}`.
2. **Drag-drop / paste image:** uploads via `/admin-api/media/upload` (progress UI), then inserts node when ready; failure shows inline error node placeholder.
3. **Alt text** required unless `decorative` toggled; caption and credit editable inline.
4. **Resize:** width presets + free drag handles snap to presets (stored as `widthPct`), preserving aspect ratio (frontend uses media intrinsic dimensions; no pixel sizes stored).
5. **Replace** image keeps attrs; **Remove** only removes the node (media remains).
6. Pasting from Word/Google Docs: sanitised by ProseMirror `transformPastedHTML` → strip styles, classes, fonts, colours; convert to schema nodes.
7. External image URLs pasted are **not hot-linked**: offered "Import to Media Library" (server fetch with SSRF protections, size/MIME limits) — otherwise dropped.

## 12. Editor Performance & Limits

Document ≤ 2 MB JSON (~150k words theoretical; practical < 30k words). Node views lazy-render images (`loading=lazy`). Livewire payload debounced; autosave diff not required (whole JSON). Large tables virtualised **not** required.

## 13. Testing

Unit: schema validation fixtures (valid/invalid), renderer parity (PHP vs React structural snapshot over the same fixtures), shortcut registry. Component: toolbar states. E2E (Playwright in admin): insert image, resize, caption, YouTube embed, table, find/replace, autosave + recovery after reload, fullscreen, preview. See [TESTING_STRATEGY.md](TESTING_STRATEGY.md).

## 14. Future (not in MVP)

Collaborative editing (Yjs/Hocuspocus), comments/suggestions, AI assist, footnotes node, pull-quote node, gallery node, audio embed, table cell merging.
