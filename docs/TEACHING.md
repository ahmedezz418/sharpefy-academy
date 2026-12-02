# Teaching: local operation and switches (spec 004)

## Content and upload limits
`/teaching/content` is the staff/assigned-teacher library; `/learning` is the student's or guardian's reading view.
Handbook units are read directly from `programs.content`, ahead of uploaded lessons. No re-import is needed.
Drafts stay out of student responses. Published rich text permits only basic formatting, without attributes or executable nodes.
Reordering uses drag/drop and equivalent keyboard/touch buttons. Preview shows published student content.

The `learning` disk is `storage/app/learning`, outside `public`, without Laravel's automatic storage-serving route.
Every download needs an authenticated, approved account, an unexpired signature and a current authorization check.
Symfony's binary response serves byte ranges; documents/images download as attachments, audio/video can play inline.
No uploaded content is executed. Do not link this disk into `public/storage`.

Application defaults: `LEARNING_FILE_MAX_KB=10240`, `LEARNING_VIDEO_MAX_KB=51200`, `LEARNING_AUDIO_MAX_SECONDS=120`.
Allowed lesson types: PDF, text, JPEG/PNG/WebP, MP3/WAV/OGG/M4A and MP4; MIME comes from file bytes as well as an extension allowlist.
Video embeds use approved YouTube/Vimeo/Bunny hosts; the iframe loads only after a click. Large video belongs on the video provider.
The actual cap is the smaller of the application cap, PHP `upload_max_filesize`, PHP `post_max_size` (including form overhead),
and any web-server cap. The local CLI reports **40M / 40M**; Hostinger values have not been measured.
Set both PHP limits above the required upload plus overhead using the hosting PHP settings. Do not raise the application cap blindly.
Oversized POST requests return a translated 413 page; PHP-rejected individual files receive upload validation errors.

Student submissions accept text, PDF/images/text attachments or PCM WAV audio. The recorder uses MediaRecorder then converts locally
to mono 16 kHz / 16-bit WAV; the server checks the actual RIFF format, byte count and duration. It does no media conversion.
Fallback uploads must use this WAV format. Microphone permissions, HTTPS (localhost is allowed), browser decoding and mobile recording
are not verified. Deadline checks happen on the server. Accepted submissions are closed; redo allows resubmission.

## Meetings (off for real vendors)
`config/meetings.php` is the registry; business code uses `MeetingProvider`. A new vendor needs a class and one registry entry.
The fake is local/tests only and refuses production. Its optional webhook secret is blank in `.env.example`; supply a local test value
to exercise signed joined/left/recording events. It opens a labelled local placeholder, never a real meeting.
Scheduling, changes and cancellation enqueue `SyncMeeting` after commit. Use the database queue worker/cron; do not use Node at runtime.
Disabled providers leave join links absent. The join route checks the current seat, cohort and the interval from start minus 10 minutes
until the end. Dashboards expose that route, not the raw provider URL. Recordings have an authorized redirect route too.

Zoom uses [Server-to-Server OAuth](https://developers.zoom.us/docs/internal-apps/s2s-oauth/) and
[signed webhooks](https://developers.zoom.us/docs/api/webhooks/). No real account or API call has been used.
Owner switch-on steps (not performed):
1. Approve the Zoom account, host, recording/consent policy and scopes for meeting creation/update/deletion,
   participant joined/left and recording completed. Check the current Zoom scope requirements before enabling.
2. Supply `ZOOM_ACCOUNT_ID`, `ZOOM_CLIENT_ID`, `ZOOM_CLIENT_SECRET`, `ZOOM_HOST_ID`, `ZOOM_WEBHOOK_SECRET` only in the runtime environment.
3. Register `/webhooks/meetings/zoom` on an approved HTTPS domain; validate the challenge and event subscriptions.
4. Set `ZOOM_ENABLED=true`, `MEETING_PROVIDER=zoom`, `MEETING_FAKE_ENABLED=false`; clear cached config; start the database queue cron.
5. Rehearse create/update/cancel, signatures, replay, attendance, recording authorization and failure/retry handling with an approved test account.

Webhook events and their attendance changes commit together. A unique event key and (session, student) key handle duplicates.
Manual attendance corrections win over subsequent automatic status changes. Zoom matches known participant emails only;
unmatched participants (including children without email) require the assigned teacher to mark attendance. Display names are never identities.
Google Meet is explicitly unavailable. AssignmentSubmitted / SubmissionReviewed events are the notification hooks for spec 005.

## Not verified
Production build is blocked by sandbox `spawn EPERM`; Git Bash initialization fails with CreateFileMapping / Win32 error 5.
The portable `python scripts/check.py` runs the same checks and reports the build failure honestly; `quick` checks lint/locales only.
Both scripts use PHP -n for pure syntax lint: configured standalone lint intermittently crashed even with OPcache off; runtime tests retain normal PHP.
Vue SFC compilation is a syntax check, not a production build or browser check. The existing manifest is from before spec 004.
Browser flows at 360/768/1280 in ar/en, Android/iOS audio, real Zoom, queue execution on hosting and Hostinger upload limits remain open.
No commit was created: sandbox permissions deny creating .git/index.lock during git add -A. Resume with Git write permission after the build gate passes.
