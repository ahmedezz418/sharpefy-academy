# 001 Foundation (done)

**Status**: complete, committed. Retrospective spec: what was built and how it is proved.

## Stories
- As a visitor I sign in through the entry point of my role (`/login`, `/teacher/login`, `/admin/login`); a wrong portal fails exactly like a wrong password.
- As a student or guardian I register and wait for an admin; nobody can self-register as teacher or staff.
- As a guardian I add children who sign in with a username and no email; a child never sees billing.
- As a super admin I sign in as any non-super-admin user, see a banner, return, and every start/stop is audited.
- As an admin I approve, reject, suspend and reactivate accounts, and invite teachers who set their own password.
- As anyone on a phone I get a clean shell: collapsible rail on desktop, off-canvas drawer on phones, ar/en/fr, light/dark.

## Acceptance (all proved by tests in `tests/Feature/{AuthPortalTest,AdminUsersTest,GuardianChildTest}.php`)
Role gating · pending/suspended handling · policies (admin cannot touch admin/super admin) · impersonation rules and audit ·
child sign-in by username · locale key parity (build fails on drift).
Browser-measured: rail icons centred in RTL and LTR; drawer focus trap, Esc, backdrop, focus return; no horizontal scroll at 360.

## Out of scope here
2FA enrolment screens and enforcement (spec 007) · approval emails (spec 005).
