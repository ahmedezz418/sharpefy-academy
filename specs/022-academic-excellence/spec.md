# Academic excellence, without audio features

Owner request: implement the proposed improvements except audio uploads, recording, and audio feedback. Preserve existing media behavior; introduce no audio endpoints or permissions.

## Accepted scope

1. Program skill catalog, four masterplan performance levels, baseline/formative/checkpoint/final/retention observations and chronological evidence in text.
2. Enrollment learning plans linked optionally to placement requests, unified assessment record, and teacher-approved monthly reports visible only to the student, linked guardian and responsible staff. Report snapshots do not change after approval.
3. Cohort question bank, optional exam timer, question selection, recoverable server-saved answers, explicitly authorized retakes, and course lesson integration. Preserve one attempt for existing exams by default.
4. Configurable early warnings for absences, overdue work and declining skill observations; teacher reviews and resolves interventions with an outcome and review date. Never diagnose a learner or rank children publicly.
5. Per-lesson progression requirements, student exceptions with reasons, program paths using existing prerequisites. Locked content and file URLs are denied server-side, not merely hidden by the UI.
6. Scheduling conflict checks, teacher availability, substitute assignments, auditable makeup requests and admin decisions. Do not invent compensation, refund or absence policy.
7. Certificate eligibility queue with unmet requirements; approval and PDF issuance stay admin-only. Add optional exam/skill/attendance criteria without changing old course rules.
8. Quality and operations view: approved reports, review turnaround, actual teaching minutes, supervision observations, optional approved hourly rates and estimated teaching cost, with financial fields permission-scoped.
9. Read-only provider readiness. No new credentials, live charges, external messages or automatic recording activation.

## Acceptance

All new views support ar/en/fr, RTL, phone layouts and the existing shell. Unrelated teachers, students and guardians cannot read or mutate another enrollment. Every foreign-key input is checked against its program/cohort. Approved reports and submitted attempts are immutable. Migrations are additive and preserve trial accounts/content. Regression tests, build and isolated browser flows must pass before incremental trial deployment and live smoke checks. Existing runtime configuration/uploads remain intact.

## Explicit exclusions

No new recording, audio uploads, speech scoring, waveform, AI diagnosis, public rankings, autonomous certificate issuance, autonomous financial adjustments, or live integration enablement without supplied credentials and owner-approved configuration.
