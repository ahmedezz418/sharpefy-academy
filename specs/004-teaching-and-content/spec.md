# 004 Teaching and content

**Status**: implementation in place; closure blocked by the sandbox production-build gate. Delivers live sessions, tracking, work, and **course content**.
Authority: masterplan §6, §9, §13.3-13.4. Rules: constitution II, IV, V.

## Stories
**Live sessions**
- As the system I create a meeting when a session is scheduled and store its link. `MeetingProvider` interface; `FakeProvider` is the default,
  `ZoomProvider` (Server-to-Server OAuth) is built and **off** until the owner has a Zoom account; Google Meet is a stub.
- As a student I see the join button enabled only from 10 minutes before the start, and only if my seat is active.
- As the system I record attendance automatically from provider webhooks (joined/left) and attach recordings when they arrive.
**Tracking**
- As a teacher I mark or correct attendance and write one learning-log entry per session (topic, task, a specific note, review date).
- As a guardian I read my own child's log and attendance; no one reads another family's. A student never sees classmates' data.
**Assignments**
- As a teacher I give a task to a circle or a student; as a student I answer with text, a file, or a **recorded audio** (size and length capped).
- As a teacher I listen/read and reply with feedback and a status (needs redo, accepted).
**Course content (upload and read)**
- As an admin or teacher I add lessons to a program or unit: **rich text, PDF/files, images, audio, and video**.
  Video is an embed link (YouTube unlisted, Vimeo, Bunny) for the first release; an uploaded MP4 is allowed up to a configured size.
- Content is visible only to students with an **active** seat in a circle of that program (or to staff). Files are stored outside `public/`
  and served through signed, authorised routes with range support for audio/video.
- As a student I open "My learning": next session, open tasks, and the program's lessons in order; I can mark a lesson done and resume.
- The handbook's unit lessons already stored in `programs.content` appear as the first lessons without re-importing.

## Acceptance
- Tests: join window and seat check · attendance idempotent per (session, student) · fake provider flow · guardian/child/other-family isolation ·
  content visible only to active students and staff · upload validation by real MIME type and size · uploaded files never executed · audio cap ·
  teacher notes still never reach a student response (extend the existing test).
- Browser: student, guardian, teacher flows at 360/768/1280 in ar and en; audio recording works on Chrome Android and iOS Safari (list what could not be tested).
- `docs/STATE.md` updated; unverified list honest.

## Constraints
Hostinger upload limits (`upload_max_filesize`, `post_max_size`): document them and fail with a clear message; no in-request media processing; queue anything heavy.
The first-release video path is external embeds so the server never streams large video.

## Out of scope
Auto-grading of recitation, live chat, discussion forums, gamification (masterplan §13.9).

## Decisions
- 2026-11-02: Work follows A → B → C. Port 8091 is reserved for this run, overriding the older 8090 instruction; no server was started.
- Basic rich text supports paragraphs/headings/lists/bold/italic, sanitized on the server with no attributes or executable nodes.
  Video supports approved YouTube/Vimeo/Bunny links and a click-to-load embed; optional MP4 remains capped. No client educational copy was invented.
- Existing handbook unit/lesson content appears first without a migration/import. Completion keys use the existing unit/lesson indexes;
  changing those indexes later requires an explicit progress migration. Uploaded lessons have stable IDs and their own order.
- A guardian selects only their own child and reads content/logs/work; only the student changes progress or submits work.
  Seats must be active in a planned/started circle for content, work, join and recordings. Historical personal logs/attendance remain readable.
- One log per session **and student** makes a specific private note possible without showing classmates' evaluations.
  Automatic attendance is separate from the log, so it is visible even before the teacher writes a note. Manual corrections win.
- Zoom maps known participant emails only. Unmatched participants/children need teacher attendance; display names are not proof of identity.
  Meeting work uses database jobs after commit; the fake is local only, Zoom is off, Google Meet is an unavailable stub.
- Assignment audio is mono PCM WAV (16 kHz, 16-bit), converted locally from MediaRecorder. Server checks real duration/bytes;
  fallback upload requires the same format. Default cap is 120 seconds. No media processing runs in an HTTP request.
- Accepted work is closed; redo permits resubmission; deadlines are enforced server-side. AssignmentSubmitted/SubmissionReviewed are spec 005 hooks.
- The standard check cannot run in this sandbox: Git Bash fails CreateFileMapping (Win32 5); Vite/esbuild and native config loading fail spawn EPERM.
  scripts/check.py is a portable equivalent that preserves failure exit codes. Quick ALL GOOD means lint/locales only, never a passed build.
- CLI syntax checks use PHP -n (pure parsing); configured lint crashed intermittently, even with OPcache off, while normal runtime tests passed.
  No system php.ini was edited and no runtime test checks were removed.

Verified locally: **99 tests / 660 assertions**, locale parity (395 keys), PHP syntax (isolated parser) and 36 Vue SFC compilations.

## Not verified
- **BLOCKED: environment** — no commit: git add -A cannot create .git/index.lock (Permission denied). All implementation remains in the working tree.
- **BLOCKED: environment** — production build/full bash scripts/check.sh ALL GOOD. Existing manifest predates 004 and lacks its eight pages;
  new bundle sizes cannot be measured. Direct Vue SFC compilation is syntax evidence only.
- **Needs a browser check** — content upload/editor/preview/reorder/reading/resume, teacher session/attendance/log/schedule,
  guardian selection/isolation, assignment submission/review/redo/playback, join timing and responsive navigation at 360/768/1280 in ar/en.
- **Needs real devices** — Chrome Android and iOS Safari microphone permission, recording, timeout, WAV conversion, upload fallback and audio playback.
- **BLOCKED: owner** — Zoom account/host/consent and credentials, approved real provider verification; no real external service was called.
  Hostinger upload limits and hosting database-queue execution have not been measured. See docs/TEACHING.md.
