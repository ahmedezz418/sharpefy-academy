# Academic excellence workspace (022)

## Daily use

- `/academics`: find a learner's enrollment, record skill observations using the masterplan's four levels, maintain an individual plan, review grades and assignment feedback, draft a monthly report, and manage follow-up interventions. Students and linked guardians see their own record and approved reports; intervention working notes are staff-only.
- Reports snapshot the relevant cohort's calendar month and are immutable after approval. The PDF is an authenticated private response. A plan may reference an existing placement request belonging to the learner or guardian.
- `/teaching/question-bank`: author, edit or remove cohort questions with difficulty and an optional program skill. Exam creation can copy a question from this bank. Editing the bank never rewrites existing exams.
- Exams optionally have a 1–240 minute timer, selected question count, shuffled choices and pass threshold. Starting an attempt fixes the student's question snapshot. Answers autosave with revision checks; reconnecting restores the saved answers. The server grades saved answers at expiry. Existing exams retain one attempt by default. Responsible staff can grant one additional attempt at a time, to a maximum of ten. Previous results remain unchanged.
- `/academics/paths/{program}`: configure earlier-lesson completion, exam percentage, accepted assignment, skill level and release-time conditions. Conditions apply together. A documented student exception can be granted or revoked. Gate cycles are rejected, free previews are disabled for gated lessons, and protected files remain unavailable until the gate is met. Linked exam attempts cannot start before the linked lesson requirements are satisfied. Exams and assignments are cohort-scoped; select the intended cohort's assessment for live programs.
- `/academic-schedule`: manage weekly availability, review sessions, record actual teaching time, assign substitutes (admin), request makeup sessions (learner/guardian) and decide requests (admin). Approve an existing future session in the same cohort, or create an additional group session after availability/conflict checks. An approved replacement grants the requester access after enrollment completion; it does not reopen unrelated content. Attendance and teacher logs include the granted learner. No automatic credit/refund is created. Scheduling uses explicit timezones. An empty availability list permits scheduling subject to overlap checks.
- `/academic-certificates`: choose a program, configure optional attendance/exam/skill completion criteria, see unmet requirements and open the existing admin-only issuance flow with the learner/course selected. Issuance remains a deliberate admin action.
- `/academic-operations`: review report coverage, pending assignment correction, turnaround hours, open interventions, actual teaching minutes and supervision observations. An admin cannot supervise their own session. Approved hourly rates and estimated costs are visible only with financial permission; these estimates are not payroll.
- `/academic-providers`: admin-only configuration status with no credentials. This does not contact providers, send messages, charge cards or activate recording.

## Scheduled jobs

The existing scheduler runs `afiidah:grade-expired-exams` every minute and `afiidah:academic-warnings` daily. Warnings use configurable thresholds for repeated absence, overdue unsubmitted work and declining observations. Resolved evidence is not immediately recreated inside the same configured window. A warning is a reason for teacher review, never a diagnosis or public ranking.

## Preservation and limits

No audio/recording/upload feature is introduced. Existing media facilities remain as they were. No production credentials, payment amounts or financial policy have been invented. Real Zoom/email/payment acceptance requires the owner's provider configuration and a supervised integration test. Shared hosting still needs its existing cron and writable private Laravel storage. Do not publish fixture databases, SQL backups, private reports or QA credentials.

The migration preserves existing attempts as attempt 1 and adds new tables/nullable fields. Local MariaDB migration retained 12 users and 61 programs after a SQL backup. Avoid schema rollback after retakes exist: restore the previous code and retain additive schema, or use an explicit reviewed restoration plan.
