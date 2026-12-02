# 019 — Dashboard and management workspaces

Improve admin/student/teacher dashboards and make course/user management easier to scan and operate, preserving existing authorization and business workflows.

## Decisions
- Course management defaults to cards and offers a server-paginated table. Real totals distinguish all, registration-open, draft and review states; filters compose across query, department, category, state and membership tier. Filters preserve server pagination and shareable URLs. Course cards expose only management-safe metadata and supported editor destinations.
- Course details provide section navigation, summary facts and direct minimum-membership assignment through the existing protected endpoint. Legacy courses open their supported content editor; builder-managed courses open the studio.
- Users have real role/status totals, student/teacher/guardian tabs, search and filters, safe contact profile drawer, visible profile actions and explicit suspension confirmation. Existing approval/invitation/import/export/audit flows remain available. Impersonation remains super-admin only, with confirmation, audit and the existing stop/return banner. No arbitrary role conversion or security bypass added.
- Each role gets a permission-filtered action area; students/teachers do not receive admin links. Existing dashboard data scopes are unchanged. Light-mode semantic surface/text aliases and hero backgrounds now stay readable instead of inheriting dark-only colors.

## Verification
275 PHP tests passed / 10853 assertions; one optional legacy-fixture skip. 36 Node behavior tests and production build pass. Three new feature tests cover composed filters, overview totals, safe profile serialization and learner/teacher denials. A pre-existing AcademicCoreTest helper used only 900 random codes; after a unique-constraint failure and a passing focused rerun, the fixture now generates unique codes without changing assertions.
Chromium: normal admin/student/teacher login with mandatory staff 2FA; dashboards, teacher tab, contact drawer, course cards/table and section navigation. 36 route/theme/width combinations (360/768/1440; light/dark) had no document overflow or JS errors. English/French management screens and live draft/empty/reset workflow passed. Final screenshots in /workspace/artifacts/workspace-*.png; generated account handoff remains outside Git.

## Not verified
Public preview hosting/deployment, physical Safari/iOS and screen-reader audits. Existing 014 full visual/offline acceptance and production launch gates remain open. Graphify unavailable. No passwords, roles, prices, payment state or enrollment state changed by this task; normal demo 2FA recovery verification consumes one-use recovery codes.
