# UI/UX Design System

**Purpose:** Define the monochrome editorial design language: tokens, typography, layout, components, motion and accessibility.
**Related:** [THEME_SYSTEM.md](THEME_SYSTEM.md), [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md), [PUBLIC_WEBSITE_SPECIFICATION.md](PUBLIC_WEBSITE_SPECIFICATION.md)

## 1. Principles

1. **Typography is the interface.** Hierarchy comes from size, weight, spacing, rules — not colour.
2. **Monochrome only.** Black, white and neutral grays. No accent colour, gradients, coloured shadows or decorative effects.
3. **Whitespace is a feature.** Generous vertical rhythm, restrained density.
4. **Content first.** Images are full-bleed or editorially cropped; no ornamental frames.
5. **Quiet interaction.** Underlines, weight and inversion (black↔white) signal state.

## 2. Colour Tokens (neutral only)

| Token | Light | Dark | Use |
|-------|-------|------|-----|
| `--bg` | `#FFFFFF` | `#0A0A0A` | Page background |
| `--surface` | `#FAFAFA` | `#141414` | Cards, inputs, code blocks |
| `--surface-2` | `#F4F4F4` | `#1C1C1C` | Hover, table stripes |
| `--fg` | `#0A0A0A` | `#FAFAFA` | Primary text |
| `--fg-secondary` | `#525252` | `#A3A3A3` | Body secondary, descriptions |
| `--fg-muted` | `#737373` | `#8A8A8A` | Metadata, captions (≥ 4.5:1 on `--bg`) |
| `--border` | `#E5E5E5` | `#262626` | Hairlines |
| `--border-strong` | `#D4D4D4` | `#3A3A3A` | Inputs, dividers |
| `--inverse-bg` | `#0A0A0A` | `#FAFAFA` | Primary buttons, selected chips |
| `--inverse-fg` | `#FFFFFF` | `#0A0A0A` | Text on inverse |
| `--focus` | `#0A0A0A` | `#FAFAFA` | 2 px focus ring, 2 px offset |
| `--overlay` | `rgba(0,0,0,.6)` | `rgba(0,0,0,.75)` | Lightbox/menu scrim |
| `--highlight` | `#E5E5E5` | `#3A3A3A` | Editor highlight, `<mark>` (text stays `--fg`) |

Contrast (computed): `--fg`/`--bg` ≥ 18:1; `--fg-secondary` ≥ 7:1; `--fg-muted` ≥ 4.7:1 in both themes. Re-verify with automated contrast tests ([TESTING_STRATEGY.md](TESTING_STRATEGY.md)).

## 3. Typography

| Role | Family | Fallback | Notes |
|------|--------|----------|-------|
| Display / Headings / Article body | **Newsreader** (variable, optical size) | `Georgia, 'Times New Roman', serif` | Editorial serif; opsz axis for large display |
| UI / Metadata / Captions / Nav | **Inter** (variable) | `system-ui, sans-serif` | Tabular numerals for dates |
| Code | **JetBrains Mono** | `ui-monospace, monospace` | Subset Latin |

Loaded via `next/font/google` (self-hosted at build), `display: swap`, subsets `latin`, preload only weights used above the fold.

### Scale (fluid with `clamp`)

| Token | Size (min→max) | Line height | Weight | Tracking | Usage |
|-------|----------------|-------------|--------|----------|-------|
| `display` | 3rem → 5.5rem | 1.02 | 500 | -0.025em | Hero name |
| `h1` | 2.25rem → 3.5rem | 1.08 | 500 | -0.02em | Page/article title |
| `h2` | 1.75rem → 2.25rem | 1.15 | 500 | -0.015em | Section |
| `h3` | 1.375rem → 1.625rem | 1.25 | 500 | -0.01em | Subsection |
| `h4–h6` | 1.125rem → 1rem | 1.3 | 600 (Inter for h5/h6, caps h6) | 0 | Minor |
| `lead` | 1.25rem → 1.5rem | 1.45 | 400 | 0 | Subtitle/standfirst |
| `article` | 1.125rem → 1.25rem | **1.7** | 400 | 0 | Article body (Newsreader) |
| `body` | 1rem | 1.6 | 400 | 0 | UI text (Inter) |
| `caption` | 0.8125rem | 1.45 | 400 | 0.005em | Image captions (Inter, `--fg-muted`) |
| `meta` | 0.75rem | 1.4 | 500 | 0.06em, uppercase | Eyebrows, dates, categories |

Article measure: `max-width: 68ch`. Drop cap optional for lead paragraph (`::first-letter`, serif 4.5 em, weight 500).
Numerals: `font-variant-numeric: tabular-nums` for dates/stats. Hyphenation off; `text-wrap: balance` on headings, `pretty` on paragraphs.

## 4. Spacing, Grid, Radius, Elevation

- **Spacing scale:** 4-pt base: 4, 8, 12, 16, 24, 32, 48, 64, 96, 128 (`space-1…10`).
- **Container:** max 1200 px (wide 1440 px for gallery); gutters 20 px (mobile), 32 px (≥ 768), 48 px (≥ 1280).
- **Grid:** 12 columns ≥ 1024 px, 6 at tablet, 4 on mobile; editorial layouts: 8/4 lead + sidebar, 4×3 cards, asymmetrical 7/5 hero.
- **Section rhythm:** 96–128 px vertical padding desktop, 64 px mobile; separated by 1 px `--border` rules.
- **Radius:** 0 for images/cards (editorial sharpness); 2 px inputs/buttons; full only for avatar/chips.
- **Elevation:** none. Overlays use border + scrim; no drop shadows (at most `0 1px 0 var(--border)`).

## 5. Components

| Component | Spec |
|-----------|------|
| Button primary | Inverse fill, 44 px high, Inter 500 14 px, uppercase optional; hover: invert to outline |
| Button secondary | 1 px `--border-strong`, transparent; hover `--surface-2` |
| Link (inline) | Underline 1 px offset 3 px; hover thickness 2 px; visited same colour |
| Link (nav) | No underline; active = underline + weight 600 |
| Chip/filter | 32 px, 1 px border; selected = inverse |
| Card (post) | Image 3:2, eyebrow (category), title h3, excerpt 2 lines, meta row; hover: title underline, image `scale(1.01)` over 300 ms (disabled with reduced motion) |
| Publication row | Grid: outlet (logo grayscale) · headline · date · arrow ↗; hairline separators |
| Form fields | 48 px, 1 px border, label above, helper text muted, error text with icon + `aria-describedby` |
| Tables | Hairlines, zebra via `--surface` |
| Blockquote | Serif italic 1.5×, left 2 px `--fg` rule |
| Figure | Caption beneath, credit in meta style, alignment variants (left/right float ≥ 768 px, center, wide, full) |
| Lightbox | Full-screen `--overlay`, controls as icon buttons, focus trap, ESC close, swipe |
| Toast | Inverse surface, bottom center, `role="status"` |
| Skeleton | Static `--surface-2` blocks (shimmer only if motion allowed, and monochrome) |

Images: all photos shown in colour as authored (photographs are content, not UI). **Graphic/UI elements and outlet logos** render in grayscale via CSS filter. A "Grayscale gallery" toggle is **not** provided.

## 6. Iconography

Lucide icon set, stroke 1.5 px, `currentColor` only. Social icons in monochrome outline.

## 7. Motion

Durations 150 ms (micro) / 300 ms (surface). Easing `cubic-bezier(.2,.0,.0,1)`. No parallax, no autoplay carousels. `prefers-reduced-motion: reduce` disables transforms and smooth scroll.

## 8. Accessibility

- WCAG 2.2 AA; visible focus (`outline: 2px solid var(--focus); outline-offset: 2px`).
- Landmarks: header/nav/main/footer; single `h1` per page; heading order never skipped in renderer (editor warns).
- Alt text required on images unless explicitly marked decorative.
- Touch targets ≥ 44 × 44 px; no hover-only affordances.
- Lightbox/menus: focus trap, `aria-modal`, return focus.
- Language attribute `lang="en"`.
- Forms: native validation messages augmented by `aria-live` summary.

## 9. Admin Panel Styling Decision

The Filament panel follows the same neutral tokens (Filament `Color::Neutral` as primary; dark mode enabled). Statuses use icons/labels/patterns, not hue. See [ADMIN_CMS_SPECIFICATION.md](ADMIN_CMS_SPECIFICATION.md) §7.

## 10. Breakpoints

| Name | Min width |
|------|-----------|
| `sm` | 640 |
| `md` | 768 |
| `lg` | 1024 |
| `xl` | 1280 |
| `2xl` | 1536 |

Mobile-first; layouts collapse: 3-col → 2-col → 1-col; sidebar content stacks under article; header collapses at < 768 px.

## 11. Voice & Microcopy (English)

Plain, precise, understated. Examples: "Read at The Daily Star ↗", "Message sent. Thank you — I'll reply soon.", "Nothing here yet."
