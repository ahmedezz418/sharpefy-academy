# Design brief: Afiidah identity across the whole platform

Owner's words (2 Nov 2026): the platform must look like the home page of the live site (afiidah.com): **the same design, identity and colours**,
applied to every button, menu, list and screen. **Dark colour inlaid with gold/amber.** A modern Material feel, but the **new** kind: gradients, depth,
tasteful motion. **Strong, bold, modern Arabic type, never thin.** A rich dashboard. Beautiful sign-in pages per user type. A great icon library.
This brief supersedes the earlier "light Google-style" decision (constitution amended to v1.1.0).

## Sources to study (read-only)
- Live site: https://afiidah.com/ (look at the home page only).
- Old project, home only: `../affidah/resources/views/home.blade.php`, `resources/views/partials/hero.blade.php`, `resources/css/tokens.css`,
  `hero.css`, `home.css`. Take **colour, type feeling, glass surfaces, gradients and motion ideas**. Do not copy markup. Do not touch that project.
- Logo: `design/brand/logo-source.webp` (a geometric Kufic wordmark "أفئدة" in deep navy `#2F3456`-like ink). Trace it to a clean SVG (`resources/js/Components/Brand/Logo.vue`
  and `resources/views/partials/logo.blade.php`), with a one-colour and a gold-on-dark version. Never stretch or recolour it outside the brand palette.

## Palette (tokens already exist; extend, never replace)
Petrol scale 950-500 (`#02090D` to `#275D76`) and amber scale 300-700 (`#F7D399` to `#A36417`) are the base. Add: a **gold gradient** (amber 300 to 500 to 600),
a **petrol gradient** (950 to 800 to 700), a soft **glow** (amber at 20-35% alpha), glass surfaces (white at 6-12% alpha with blur), and semantic
colours for success, warning, error, info that keep contrast on dark. Single source: `resources/js/theme/tokens.js`, mirrored as CSS variables in
`resources/css/tokens.css` for the Blade site. No raw hex in components.

## Mode
**Dark-first**: the shell, sidebar, hero bands, cards and auth pages are deep petrol with gold accents and gradient edges. Provide a **light mode** with the same
identity (warm paper surfaces, petrol text, gold accents) and a switch. Dense data screens (tables, forms) must stay readable: use lighter elevated petrol
surfaces, high contrast text, gold only for emphasis, focus and primary actions.

## Typography
- **Bold, modern Arabic**. Candidates to try side by side and choose one pair: headings **Noto Kufi Arabic** (700-900, geometric, matches the logo) or **Readex Pro** / **Tajawal 800**;
  body **IBM Plex Sans Arabic** (500-600), **Cairo** or **Almarai**. Latin: **Plus Jakarta Sans** or **Outfit** (600-800). Quran text keeps **Amiri**.
- Never use a weight below 500 for UI text. Self-host (variable fonts where possible), `font-display: swap`, subset to Arabic + Latin.
- Arabic headings that wrap: `line-height` 1.45-1.5. Numbers: Western digits by default, an option for Eastern-Arabic.

## Shape, depth, motion
- Radius 16-24, pills for chips, soft inner highlight on cards, 1 px gold-tinted borders at low alpha, layered shadows with a petrol tint.
- Gradients on hero bands, primary buttons, stat cards, progress bars and active nav items. A subtle **kufic-grid pattern** as a background texture (SVG, tiny).
- Motion is **CSS first**: page enter (fade + 8 px rise), staggered cards, number count-up, hover lift, press scale, animated gradient sheen on primary buttons,
  skeleton shimmer, sidebar group expand, a draggable-item lift. Duration tokens 120/200/320 ms, one easing curve set. `prefers-reduced-motion` turns it all off.
  A JS animation library is allowed only if lazy-loaded and the budget below still holds.

## Icons
A rich, consistent set, offline and tree-shaken (no CDN): use `unplugin-icons` with Iconify collections (suggested **Solar** duotone/bold for the main set, **Lucide**
for utility, **Material Symbols** for system). One wrapper `AppIcon` (name, size, tone, animated variant). An icon gallery page in dev. Navigation and quick actions
always have an icon; icons that imply direction flip in RTL.

## Layout principles
Rich but calm: a clear hierarchy, a hero band per screen with the title, a primary action, and context help; cards in a 12-column grid; sticky action bars; empty states
with illustration and a next step; skeletons while loading. Every page has: breadcrumb, title, subtitle, primary action, secondary actions, help (`?`) that opens a drawer.

## Non-negotiables (constitution still applies)
ar/en/fr for every string via the locale tables · RTL and LTR · 360 px: no horizontal scroll, tap targets 44 px, inputs 16 px · WCAG AA contrast on dark (check gold on petrol) ·
keyboard and focus rings (gold) · status never by colour alone · no layout shift.
**Performance budget**: sign-in ≤ 170 KiB gzip total, dashboard ≤ 230 KiB, animations on the compositor only (transform/opacity), no animation on first paint of the
largest text, fonts subset and preloaded. Measure with `python scripts/measure-bundles.py` and record in `docs/PERFORMANCE.md`.
