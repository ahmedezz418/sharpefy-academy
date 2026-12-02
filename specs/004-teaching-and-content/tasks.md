# Tasks 004 (order matters: content first, it unblocks the owner's uploads)
## A. Content library
- [x] Migrations: lessons (program_id, unit, position, translatable title, kind, body, status), lesson_files, lesson_progress
- [x] Private disk + signed, authorized binary route with range support; real MIME/extension/size checks; never under public/
- [x] Policies: approved staff and assigned teachers manage; students need an active seat; guardians read only their own child
- [x] Admin/teacher library and rich-text/upload/video editor; drag reorder plus touch/keyboard controls; preview published student content
- [x] Student My learning: ordered lessons, mark done/undo, resume; existing handbook units displayed without re-import
- [x] Feature tests: private ranges, expiry, paused seats, unsafe HTML, MIME/size, family boundaries and teacher-material leakage
- [ ] NOT VERIFIED: browser content/editor/reorder/preview/reading/resume at 360/768/1280 in ar/en; no browser run in this sandbox
## B. Live sessions and tracking
- [x] MeetingProvider + registry/manager; local FakeProvider; config-off Zoom S2S adapter with mocked OAuth/API tests; Google Meet stub
- [x] Queued create/update/cancel with sessions; verified timestamped webhooks, idempotent attendance and recording attachment
- [x] Join window from 10 minutes before start until end; current seat/cohort authorization; original masterplan waiting message retained
- [x] Teacher session/schedule/attendance/log screens; separate personal attendance and learning-log views for students/guardians
- [x] Tests: join timing/seat, fake lifecycle, signatures/challenge/replay, idempotency/manual correction, recording guard and family isolation
- [ ] BLOCKED: owner - Zoom account/host/credentials/recording consent; real provider and hosting queue verification (switch steps: docs/TEACHING.md)
## C. Assignments
- [x] Assignments/submissions (text, private file, audio); MediaRecorder to capped PCM WAV; format/duration validation and fallback upload
- [x] Teacher review/feedback with submitted to needs_redo/accepted; student and guardian read views; spec 005 event hooks
- [x] Tests: targeted/circle access, submission/review transitions, deadline, MIME, actual audio cap, signed file and family isolation
- [ ] NOT VERIFIED: submit/review/redo/playback UI at 360/768/1280 ar/en; Chrome Android/iOS Safari recording/timeout/fallback (no device run)
## D. Close
- [x] Update STATE, ROADMAP, ARCHITECTURE, PERFORMANCE, PROGRESS; document decisions, upload limits and switch-on steps
- [ ] BLOCKED: environment - commit: git add -A cannot create .git/index.lock (Permission denied); implementation remains in the working tree
- [x] `bash scripts/check.sh` ALL GOOD (run by Claude outside the Codex sandbox, 2 Nov): 99 tests, build ok, 395 locale keys
- [x] Production build and gzip sizes measured (`python scripts/measure-bundles.py`): sign-in 231 KiB, learning 262 KiB, session 263 KiB, admin users 286 KiB (budgets not met; plan in docs/PERFORMANCE.md)
