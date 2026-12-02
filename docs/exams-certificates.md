# Exams and PDF certificates

## Exams

- Open **Exams and results** (`/exams`). An admin or a cohort's assigned teacher can create an exam for that cohort.
- Add questions, two to eight options per question, one correct option, and points. Save as a draft; drafts are hidden from students.
- Open the exam when students should start. Closing blocks new submissions; reopening allows students who have not submitted to participate.
- Each student has one attempt by default. Responsible staff may authorize another attempt with a reason; earlier results remain unchanged. Questions become immutable after the first opening.
- Grading runs on the server. Students receive their score, percentage, and answer review immediately. Results remain available after the exam closes.
- Optional timers, question selection, option shuffling, question-bank reuse and recoverable saved answers are documented in `ACADEMIC-EXCELLENCE.md`.
- Results are visible to the student, their linked guardian, the cohort's assigned teacher, and admins. Students cannot access other students' results or the answer key.

## Certificates

- An admin uses **Certificates** (`/certificates`) to select an enrolled student and course. Printed student/course names are optional overrides; the selected records determine ownership and eligibility.
- A completion certificate requires a closed/archived course or a completed enrollment, plus the existing course certificate eligibility rules. Other existing document types remain available under the additional options.
- Confirm the details and issue. The platform generates the built-in Arabic PDF and places it in the student's certificate list. The linked guardian can also download it.
- PDFs are private authenticated downloads, stored outside the public webroot. Teachers cannot issue certificates. Revocation disables subsequent PDF downloads and updates verification status.
- Printed names are snapshots, so later profile changes do not silently alter an issued document. The PDF includes an issue date, unique code, and a verification link; public verification omits student identity.

## Deployment

Run `composer install --no-dev --prefer-dist --optimize-autoloader`, `php artisan migrate --force`, build frontend assets, and refresh configuration/routes/views. The migration adds exams, attempts, and nullable PDF fields to certificates; it does not replace existing data. The private certificates disk and mPDF cache need normal Laravel storage write permissions.

Validation: feature tests cover weighted grading, repeat submission behavior, teacher ownership, guardian privacy, closed exams, completion eligibility, real PDF output, revocation, and generation failure rollback. Browser checks exercise teacher authoring, student submission, all four result viewers, admin issuing, student downloading, and mobile layouts.
