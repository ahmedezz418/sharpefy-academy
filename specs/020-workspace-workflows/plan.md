# 020 implementation plan

Use the existing Laravel policies, role navigation and Vue shell. Add personal saved views and expiring, actor-bound bulk reviews. Keep bulk application atomic and audited, rechecking permissions, record fingerprints, category availability and builder revisions under locks. Readiness remains guidance; it does not change course publication or access.

Return scoped task, membership, teacher calendar and user profile data through workspace services. Separate academic and financial permissions. Add Vue components to the existing role dashboards and management screens; reuse the existing studio for builder courses and private learning storage for legacy covers. Localize ar/en/fr through the shared locale script.

The user's follow-up includes light-mode repair across home and dashboards. Make surface gradients, glass, accent text and nested controls theme-aware; migrate hardcoded dark surfaces and pale text in shared components. Provide a light home illustration/creative-section treatment through external styles without editing the protected creative Blade partial. Keep overlays and artwork colours appropriate to their purpose.

Validate authorization, atomicity, expiration, builder revisions, membership access and data isolation with feature tests. Exercise all seven workflows in Chromium against an isolated SQLite copy and isolated learning storage. Check 360/768/1440 layouts in light/dark, English/French management layouts, computed light-theme text contrast/surfaces and screenshots. Report physical-device, production database/provider and deployment limitations explicitly.
