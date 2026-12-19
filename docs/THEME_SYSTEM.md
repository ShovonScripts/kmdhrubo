# Theme System (Light / Dark)

**Purpose:** Implementation specification for global theming across public site, editor and admin.
**Related:** [UI_UX_DESIGN_SYSTEM.md](UI_UX_DESIGN_SYSTEM.md), [FRONTEND_ARCHITECTURE.md](FRONTEND_ARCHITECTURE.md)

## 1. Requirements

| ID | Requirement |
|----|-------------|
| TH-01 | Three states: `light`, `dark`, `system` (default `system`) |
| TH-02 | Preference persisted in `localStorage` key `theme`; cookie `theme` mirrors **resolved** choice (`light`/`dark`/`system`) for SSR where beneficial |
| TH-03 | No flash of incorrect theme (FOIT): blocking inline script in `<head>` sets `class="dark"` / `style.colorScheme` before first paint |
| TH-04 | Toggle accessible: button with `aria-label="Switch theme"`, menu (Light/Dark/System) or cycle; reflects state via `aria-pressed`/text |
| TH-05 | `system` follows `prefers-color-scheme` live (listener) |
| TH-06 | Theme applies to all pages, article renderer, lightbox, forms, charts, embeds' surrounding chrome |
| TH-07 | Editor (admin) and preview inherit panel theme; "Preview as public site" toggle in editor lets author preview light/dark |
| TH-08 | Cross-tab sync via `storage` event |
| TH-09 | Images/photos are never inverted; logos use `filter` rules; transparent PNG/SVG marks get `dark:invert` only if flagged `is_monochrome_mark` |

## 2. Implementation (Next.js)

- Library: `next-themes` (`attribute="class"`, `defaultTheme="system"`, `enableSystem`, `disableTransitionOnChange`, `storageKey="theme"`), mounted in root layout inside a Client Component `ThemeProvider`.
- `<html lang="en" suppressHydrationWarning>`.
- Tailwind 4: `@custom-variant dark (&:where(.dark, .dark *));` tokens defined as CSS variables on `:root` and `.dark`.
- `color-scheme: light dark` set per theme so form controls and scrollbars adapt.
- `<meta name="theme-color">` two tags with `media="(prefers-color-scheme: ...)"` (white / `#0A0A0A`) plus JS update when user overrides.

```css
:root{ --bg:#fff; --fg:#0a0a0a; --fg-secondary:#525252; --fg-muted:#737373; --border:#e5e5e5; color-scheme: light; }
.dark{ --bg:#0a0a0a; --fg:#fafafa; --fg-secondary:#a3a3a3; --fg-muted:#8a8a8a; --border:#262626; color-scheme: dark; }
@theme inline { --color-bg: var(--bg); --color-fg: var(--fg); /* … all tokens … */ }
```

### Toggle states

```mermaid
stateDiagram-v2
  [*] --> System
  System --> Light: choose Light
  System --> Dark: choose Dark
  Light --> Dark
  Dark --> Light
  Light --> System
  Dark --> System
```

## 3. Static Rendering Considerations

Pages are statically cached and identical for both themes (theme resolved client-side by CSS variables) — **no theme-specific server rendering** to preserve CDN/ISR caching. Cookie mirroring is used only to set the initial `<html class>` for non-JS clients; the script remains authoritative.

## 4. Editor & Admin

- **Filament:** dark mode enabled (`->darkMode()`), default system. Custom theme CSS maps Filament CSS variables to neutral tokens.
- **Tiptap content area:** uses `.prose-editorial` class shared with the public renderer, which reads the same CSS variables, guaranteeing WYSIWYG parity in both themes. Editor-only chrome (toolbar, bubble menu) uses Filament surface tokens.
- **Highlight/text colour in content:** limited to neutral palette entries (see [RICH_TEXT_EDITOR_SPECIFICATION.md](RICH_TEXT_EDITOR_SPECIFICATION.md) §6) stored as **semantic tokens** (`gray-1…gray-5`, `highlight-1…3`), never hex, so they adapt per theme.

## 5. Semantic Neutral Content Palette

| Token | Light | Dark |
|-------|-------|------|
| `text-gray-1` | `#0A0A0A` | `#FAFAFA` |
| `text-gray-2` | `#525252` | `#A3A3A3` |
| `text-gray-3` | `#737373` | `#8A8A8A` |
| `highlight-1` | `#E5E5E5` | `#3A3A3A` |
| `highlight-2` | `#D4D4D4` | `#4A4A4A` |
| `highlight-3` (inverse) | bg `#0A0A0A` fg `#FFF` | bg `#FAFAFA` fg `#0A0A0A` |

## 6. Testing

Playwright: toggle persistence, system emulation (`colorScheme` context option), no-flash check (screenshot first paint), axe in both themes, visual regression snapshots per theme. See [TESTING_STRATEGY.md](TESTING_STRATEGY.md).
