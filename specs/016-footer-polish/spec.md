# 016 — Public footer polish

Improve the shared public footer with the existing petrol/gold palette, a subtle geometric horizon, clear navigation, a program CTA and responsive layout. Preserve existing Arabic editorial text and use shared ar/en/fr labels for utilities. Keep the verified Instagram destination; remove placeholder social destinations.

## Decisions
Reuse existing public routes and design tokens. No provider, account, content approval or pricing changes. A shared Blade partial keeps the layout maintainable. Respect RTL, keyboard focus, 44px targets, reduced motion and both themes.

## Verification
Full project check passed: 263 PHP tests, 10481 assertions, one optional legacy fixture skip; 32 Node tests; production build. Chromium: 18 combinations (ar/en/fr × dark/light × 360/768/1440), no horizontal overflow, undersized footer link targets or placeholder hrefs. Local HTTP preview and desktop/mobile/light screenshots captured under /workspace/artifacts.

## Not verified
No public preview hosting facility is available in this environment. No deployment, external social request or production publication performed. Graphify is unavailable; the check script's graph pipeline does not establish graph refresh.
