# Security runbook (007)

Local tests prove guards; this document does not authorize production or real provider calls.

## Staff access
Admin, super_admin and teacher accounts must confirm a Fortify TOTP secret before accessing business routes.
/account/security: enable -> password confirmation -> local QR -> valid authenticator code -> save recovery codes.
QR labels use email/username, because Fortify login is a request field rather than a persisted column.
Subsequent sign-ins require TOTP or a one-use recovery code. Codes can be regenerated after recent password confirmation.
Staff cannot disable 2FA; impersonators cannot edit security/privacy. Suspend the account and revoke sessions if a device is lost;
a super-admin must verify identity out of band before an operator resets encrypted Fortify secrets/codes and forces re-enrollment.
There is no public self-service bypass. Protect/escrow APP_KEY: losing it invalidates encrypted TOTP secrets and recovery codes.
At rollout, revoke pre-existing staff sessions (database sessions for affected user IDs), including impersonation sessions,
and remember tokens. Rotate the session cookie name if all sessions must be invalidated. Verify staff re-login before cut-over.

## Headers and uploads
SecurityHeaders applies nosniff, DENY framing, strict-origin-when-cross-origin and restricted camera/location/payment permissions.
Same-origin microphone permission remains for assignment recording. Auth/security responses are private/no-store.
CSP starts with SECURITY_CSP_ENFORCE=false (Content-Security-Policy-Report-Only); inspect console/network on every documented
flow before true. No collector/third-party telemetry is configured. Scripts are self-only; form conditions moved to /form-fields.js.
Style unsafe-inline is required by Vuetify's generated theme/layout styles; no unsafe-eval is allowed. Only the content service's
YouTube privacy/Vimeo/Bunny iframe hosts are allowed. Payment navigation is a server redirect.
SECURITY_HSTS=true emits one-year HSTS only on HTTPS; no includeSubDomains/preload until all subdomains are reviewed.
Do not enforce the production CSP on Vite HMR. Staging uses built assets. Review the policy with every new embed/vendor.
Apache public/.htaccess denies dotfiles, uploaded script extensions and backup/config/database archives. Private upload disks,
exports, backups, .env and vendor stay outside document root; never symlink private disks to public/storage. Disable PHP execution
for any independently configured public upload directory at host level too. Verify /storage/test.php and /.env return 403/404.

## Rate-limit audit
| Surface | Limit / scope |
|---|---|
| Fortify sign-in | 5/min normalized login + IP |
| TOTP/recovery challenge | 5/min pending login ID |
| Register/reset/password-confirm/2FA enrollment-confirm-regeneration POSTs | 10/min route + account or IP |
| Forms incl prefixed embedded forms | 5/min IP; honeypot/MIME/size/revision/conditions remain |
| Public verify incl localized lookup | 30/min IP |
| Payment and meeting webhooks | 120/min IP, then signature/reverification |
| Privacy request | 3/hour account; password-confirmed; idempotent pending request |
| Privacy staff review / health probe | 30/min / 60/min IP |
CSRF remains on browser writes. Only verified webhook paths are exempt. Trust only known host proxies for client-IP forwarding;
no blanket trust-all proxy change was made. Production sessions need Secure/HttpOnly/SameSite cookies under HTTPS.

## Secret rotation
1. Record affected provider/account, operator and time, never the secret. Keep optional providers off during setup.
2. Under owner authorization create replacement credentials and store in private .env, never build/Vue.
3. Configure sender and replacement webhook secret together in a controlled window; rebuild config cache.
4. Send test-mode signed events, replay them and inspect one record/transition; verify amount mismatch/late events.
5. Revoke old credentials and record non-secret evidence. One active webhook secret per provider is supported; coordinate provider
   retries/maintenance instead of assuming overlapping secrets. Test-mode real calls are still an owner-run launch gate.
6. Rotate DB/SMTP/optional credentials similarly and restart queued workers.
APP_KEY is different: never key:generate on an existing app. Escrow it separately and plan decrypt/re-encrypt or re-enrollment.
Backups without the original key cannot recover Fortify secrets. Never copy the compromised old site's credentials.

## Dependency audit
Results are recorded in docs/LAUNCH.md. Repeat composer audit --locked and npm audit against the same release lockfiles before
staging. Do not run audit fix blindly. An advisory scan does not establish absence of vulnerabilities.

## Not verified
Browser/host enforced CSP/HSTS and Apache rules, real provider secret rotation, production session revocation, penetration and
accessibility review, future dependency advisories and host upload/runtime limits. See STATE browser steps.
