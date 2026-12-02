# Browser checks carried from 004-007

These checks remain open; 007 checks are preserved below; current 008 checks are in STATE.md. Use built local assets on port 8091.

For **every step below, repeat at 360/768/1280 in ar and en**; for 006 also repeat fr to meet the spec. Use local test data after outside build; port 8091 only.
006 shell/home: /{locale}, /about, /methodology, /children, /teachers, /faq; verify every header/footer/goal/CTA/language link, preserved route,
mobile details menu/keyboard/skip link, no generic repeated placeholder FAQ, draft/operator/profile notices, 1.5 Arabic heading wrapping, 44px targets, 16px inputs, no horizontal scroll.
006 catalog/prices: /{locale}/programs search/state/empty/errors/pagination -> /programs/{slug}; verify exact locale text or explicit placeholder, no drafts/private material,
local wall-clock/time zone/days/start, aggregate seats, no roster/teacher account data. With local owner-set test plans, verify active EUR prices only and cache refresh after price/state/seat edits/deletes.
006 forms: publish local test contact/placement only; /{locale}/contact validates/retains scalar input, conditions/consent/files/errors/success; /placement guest login/adult form/child denied;
prefixed submissions preserve language and 005 private file/consent behavior. Separate browser sessions never share form values/tokens/errors; draft forms show an unavailable notice.
006 verify/policies: /{locale}/verify known/unknown/invalid code and revoked certificate; code/kind/date/status only, no names/programs/grades; language links preserve a code result.
/{locale}/policies/{terms,attendance,pause,refunds,privacy,safeguarding,certificates,complaints} show preview warning/noindex locally; production remains 404, footer pending (keep all providers off).
006 cache/SEO/fonts: inspect clean guest MISS -> HIT; logged-in/query/error pages BYPASS; form/verify no-store; edits invalidate. Inspect canonical/hreflang/sitemap/robots and safe Course JSON-LD.
Network: public CSS + local fonts + small install script, zero Vue/Vuetify/third-party fonts. Cold font load/CLS, slow network and enlarged text must retain readable stable layout.
006 PWA: HTTPS or localhost install prompt/manifest/icons/launch in Android Chrome and iOS Safari Add to Home Screen; after an online visit go offline in each language;
only generic offline guidance appears. Reconnect refreshes live data; no saved form answers, verification, account pages or private content in Cache Storage. Check worker update/unregister.
006 Lighthouse: after authorized staging setup run mobile performance/accessibility/best-practices/SEO for home/catalog/detail/pricing/contact/verify in ar/en/fr; record real scores/CLS in PERFORMANCE (target >=90 each).
005 admin/forms/inbox: /admin/forms create all 11 types/translations/conditions/reorder/preview/draft/publish; validation preserves input; search/status/notes/pagination and CSV match.
005 public: /forms/contact conditional consent/PDF/JPEG/PNG/5MiB/MIME/413/honeypot/rate-limit; placement adult/guardian -> /requests/{id} private recommendation/date/zone; support staff-only inbox -> expiring family code/person picker.
005 communication/certificates: /messages consent/preferences/read/pagination and bounded log queue; correct child feedback/reminder links; child read-only; disabled vendors hidden.
/certificates four attested kinds/family print/save-PDF/Arabic shaping; /verify/{code} minimal logged-out result/revocation; wrong family denied. /admin/translations off/fake review/edit/approve/stale rejection; never auto-publish.
004 /teaching/content upload/editor/reorder, /learning handbook done/undo/resume/signed-ranged files/guardian isolation; /teaching/sessions reschedule/cancel/attendance/logs/join windows/current seats;
/teaching/assignments deadlines/review/redo/accepted, /work/{id} text/file/audio/guardian read-only. Android/iOS mic grant/deny/start/stop/120-second WAV/fallback/playback and private-file errors.


## Spec 007 exact checks (preserved from STATE before 008)
**Repeat EVERY step at 360/768/1280 in ar and en; also fr for the required all-screen French pass. Build outside first; local port 8091 only.**
007 auth: /login,/teacher/login,/admin/login,/register,/forgot-password,/reset-password and /user/confirm-password: native language select/role radios/remember,
required/errors/focus/password reset/locale preservation; marked draft/current policy version and stale-version rejection; 44px targets, 16px inputs, Arabic 1.5 headings, no horizontal scroll.
007 2FA: fresh admin/super_admin/teacher business URL -> /account/security; enable -> password -> QR scan; invalid/array/valid OTP -> recovery display;
logout -> OTP/recovery sign-in; reused recovery denied, replace codes invalidates old codes; expired password guard; staff disable and impersonated settings denied.
Check invalid enrollment code appears beside its input; no QR/recovery secret in Inertia props/history/Cache Storage. Test real Android/iPhone authenticator handoff.
007 privacy: /account/privacy self/guardian child export -> worker -> private ZIP/data/files -> expiry/purge; wrong family/assigned teacher/child/impersonator/download URL denied;
/admin/privacy pagination/review/reject; counts/status after retry; no staff notes/credentials in student ZIP/UI. No deletion-complete option; verify stale child ownership revokes download.
007 guardian: /guardian/children consent placeholder/version/required checkbox, stale-version errors and preserved input; child remains name/username/age band only.
007 CSS/locale/CSP: inspect auth and ALL existing dashboard pages/tables/dialogs/nav/dark mode after utility pruning; active language JSON and Vuetify pack only (built-in en may be shared);
no lost responsive/grid/rounded/elevation/color utility. Report-only console on public/auth/forms/learning/audio/embedded video/billing/print/PWA, then enforced CSP; no blocked required scripts.
007 staging/quality (only after owner authorization): SECURE cookies/HSTS/.env/vendor/upload-script denial; cron stops -> /ops/health 503/real monitor alert -> recovery;
Android+iPhone sign-in/pay/join/mic grant-deny/120s/playback; keyboard/labels/errors/zoom/contrast; Lighthouse public/auth/dashboard and UAT.md. Record actual evidence, not assumptions.
Prior 004-006 exact scenarios are preserved in **docs/BROWSER-CHECKS.md**: teaching/content/audio/family; forms/messages/certificates/print/translations;
public pages/catalog/prices/contact/placement/verify/policy previews/cache/SEO/fonts/CLS/PWA/offline/install. All still pending; repeat widths/locales above.
Outside driver: npm run build -> python scripts/measure-bundles.py -> full scripts/check.sh; record current JS/CSS/fonts per active language and all budget overruns in PERFORMANCE.md.


## Not verified
All listed checks remain pending; no browser was used in the 007 run.
