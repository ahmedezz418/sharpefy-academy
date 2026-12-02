# 020 — Seven workspace workflows

Implement the seven accepted improvements: actionable admin task center, student membership summary, complete user workspace, reviewed bulk operations, teacher weekly calendar, course readiness checklist, and personal saved filters.

## Decisions
- Use real scoped data and existing permissions/actions; no new impersonation mechanism or live payment operations.
- Bulk approval applies to pending non-staff learner/guardian/teacher accounts. Course bulk actions assign an active category or a membership tier. A server-side review records the exact selection, action and fingerprint, expires in ten minutes and is consumed once. Revalidate authorization and changed rows under locks; no partial commits.
- Saved views belong to their creator and contain only supported filters, never arbitrary destinations. Selection remains limited to the visible page, up to 50 items.
- Readiness is editorial guidance, not a new publication/access rule. It checks translated titles/descriptions, cover, published structured lessons, active category and bundle assignment.
- Calendar is a timezone-aware read-only weekly view with links to existing session/attendance and assignment screens.

## Follow-up: light-mode surfaces
Home and role dashboards must use light cards, panels and controls with dark readable text in light mode. Shared headers, drawers, dialogs, creation wizard, generated course covers and mobile navigation must follow the selected theme. Preserve the dark theme and the existing Arabic content. The protected creative partial remains unchanged; external theme styles adapt its surfaces and text.

## Verification / limitations
Full local check: 286 PHP tests passed / 11296 assertions; one optional legacy-fixture skip. All 39 Node checks, locale parity, PHP lint and production build passed. Real Chromium interactions exercised all seven workflows against an isolated database/storage copy; no JavaScript errors. The responsive matrix covers six dashboard/management routes at 360/768/1440 in light/dark (36 combinations), including the profile drawer and keyboard focus for calendar days. Home/pricing add 12 responsive/theme combinations (48 total). Computed light-theme background/text checks passed on 18 pages and three modal states, including login forms, reports, course wizard, user profile and bulk review. The roles screen returns 403 for the demo admin and was not visually verified.

No live payment, external provider or deployment. Physical iOS/Safari, full screen-reader/forced-colours audit, production MySQL locking and scale remain unverified. The computed text check omits SVG artwork and gradient-filled text; these are checked visually. Graphify is unavailable; the check script's graph label does not establish a graph refresh.
