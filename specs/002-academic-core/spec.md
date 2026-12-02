# 002 Academic core (done)

**Status**: complete, committed.

## Stories
- As an admin I see the 52 handbook programs in 8 departments, edit titles/descriptions, and move a program only along the legal states
  (draft, in review, approved, registration open, full, started, closed, archived).
- As an admin I add a circle (teacher, seats, weekdays, time, zone, start) and get the full session schedule generated.
- As a student or guardian I see only open programs, their circles and seats left, and request a seat or ask to be notified.
- As the system I hold seats under a lock, waitlist when full, and promote the first in line when a seat frees.
- As a student I see my next session in my own time zone; a waitlisted or unpaid student gets no join link.

## Acceptance (`tests/Feature/AcademicCoreTest.php`)
DST-safe schedule (Paris) · no duplicate sessions · state machine and no mass-assigned state · capacity, waitlist, promotion, duplicates,
waitlist-only programs · guardian can enrol only their own child · catalogue shows only open programs and never teacher material ·
importer idempotent and never touches admin-owned state.

## Not verified / carried forward
Seat lock under real concurrency on MySQL (spec 007) · en/fr names for levels and ages (owner) · students reading lesson content (spec 004).
