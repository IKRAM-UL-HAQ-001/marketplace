# ReMarket production readiness

**Review date:** 2026-12-10.

**Current decision: NO-GO.** Source-level remediations are in place, but a production deployment still needs real provider configuration and staging verification. See [SECURITY_REMEDIATION.md](SECURITY_REMEDIATION.md) for the changes and remaining checklist.

## Source remediations

- Replaced browser bearer-token persistence with same-origin session-cookie authentication and CSRF protection; added legacy token revocation and a default token expiration.
- Added a CSP and browser security headers to the PWA shell.
- Restricted listing, avatar, and chat image references to files uploaded by the current account.
- Removed exact public listing coordinates while preserving nearby sorting and seller editing.
- Added account-aware login and registration limits, failed-login fingerprint logging, endpoint throttles, and open-report deduplication.
- Added production boot checks for HTTPS origins, database and session configuration, mail, queue workers, object storage, Reverb, and Firebase/Web Push.
- Corrected setup instructions and added a sanitized archive script.

## Verification status

No Laravel tests or browser end-to-end tests were run as part of this remediation. The attached audit records that the available PHP runtime lacks `mbstring` and a PDO database driver, so its Laravel suite and database integration checks could not run. Staging verification remains outstanding.

## Production dependencies

Before release, configure HTTPS, a dedicated MySQL account, Secure encrypted session cookies, explicit CORS and Reverb origins, a real mail provider and sender domain, durable queue workers, S3-compatible image storage, a Firebase service-account file outside `public/`, Firebase web configuration and VAPID, backups, monitoring, and restore/rollback procedures. The application intentionally refuses to boot in production when required security integrations are absent or use development defaults.

Run the functional and authorization checklist in `SECURITY_REMEDIATION.md` against a disposable HTTPS staging deployment before approving production.
