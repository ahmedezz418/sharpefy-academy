# Plan 004: teaching and content

Implement A → B → C, then close only when the full check passes. The user's run instructions override the older
one-spec-per-session convention and reserve **8091** for this agent; no server was needed or started.

## A. Content
Private learning disk; lessons/files/progress tables; ContentService owns writes, sanitization and ordering;
LearningAccess and model policies guard approved staff, assigned teachers and active seats. Handbook content stays in place.
Signed binary responses re-check access and support byte ranges. Basic rich HTML and approved video embeds avoid heavy editors/processors.

## B. Sessions
MeetingProvider registry; fake local default; disabled Zoom S2S adapter and disabled Google Meet stub.
SyncMeeting jobs follow session creation/schedule changes after commit. TeachingService owns attendance, log and schedule changes.
Verified, timestamped webhooks and unique event/student keys protect duplicates; manual corrections are retained.
Student/guardian views whitelist one student's data; join/recording redirects re-check the current seat.

## C. Assignments
AssignmentService owns targeted/circle tasks, submissions and review state changes. Signed private attachments share the learning disk.
MediaRecorder produces a locally converted PCM WAV; metadata/byte checks enforce duration without server-side media processing.
Submitted → accepted / needs_redo; needs_redo → submitted. Accepted is closed. Events expose spec 005 notification hooks.

## Proof and close
Feature tests cover access, family isolation, leakage, upload MIME/size/duration, signed ranges, join timing, duplicate events and fake/Zoom contracts.
UI strings come from locale_keys_learning.py for ar/en/fr and server validation. SFC syntax is checked directly when production build is blocked.
Close remains blocked on the full build and commit: Git Bash initialization/Node subprocesses are denied, and git add cannot create .git/index.lock.
No later spec starts until this gate is resolved. Browser/real-device and owner integration checks are explicitly tracked separately.
