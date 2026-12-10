# Security audit remediation

**Remediation date:** 2026-12-10.

## Implemented in this workspace

- The browser client now uses same-origin Laravel session cookies and CSRF tokens. The PWA no longer stores Sanctum bearer tokens in `localStorage`, and it removes previously stored token values when it starts.
- A migration revokes all previously issued Sanctum bearer tokens; tokens issued to stateless API clients expire after 60 minutes by default.
- App pages receive a Content Security Policy, clickjacking protection, MIME sniffing protection, and a strict referrer policy. Runtime service configuration is loaded from a same-origin JavaScript endpoint rather than an inline script.
- Listing, avatar, and chat photos must be files uploaded through the authenticated upload endpoint. The API only accepts paths belonging to the submitting account and maps those paths to the configured storage URL when returning data. Arbitrary remote image URLs are rejected.
- Public product responses no longer expose latitude or longitude. Sellers still receive their own coordinates for editing and nearby search continues to use stored coordinates.
- Login and registration now have account-aware and IP rate limits. Failed logins write pseudonymous fingerprints rather than raw email addresses or phone numbers. Conversation creation, message sends, reviews, reports, and image uploads have request limits. Repeated open reports from the same account for the same target are deduplicated.
- Production boot now rejects development mail, local sessions, non-durable queues, local image storage, missing Firebase and Web Push configuration, missing Reverb, insecure origins, and other unsafe defaults.
- The README setup commands now use the actual repository root. A PowerShell packager creates source ZIPs without `.env`, provider secrets, dependencies, logs, user uploads, and runtime caches.

## Data and credentials to handle

The local `.env` application key and local Reverb credentials were regenerated. This invalidates local encrypted cookies and sessions. If the exposed values from the audit archive were copied into any shared, staging, or production environment, rotate those environment-specific credentials in the relevant host and Reverb service as well; this workspace cannot change remote deployments or provider accounts.

Previously stored remote image URLs are not migrated or fetched. Replace those values by re-uploading the photos through the authenticated upload flow before release. The new API intentionally stops rendering legacy arbitrary-host image URLs.

## Release blockers outside the source workspace

Production cannot start until deployment owners supply real values and services for HTTPS, a dedicated MySQL account, explicit CORS/Reverb origins, secure session cookies, a production mail transport and sender domain, S3-compatible storage, a private Firebase service-account file, Firebase web settings and VAPID, queue workers, backups, monitoring, and restore/rollback procedures. The production guard will reject missing required configuration.

The audited staging flows still need to be exercised against a disposable MySQL-backed HTTPS deployment with real mail, storage, queue, Reverb, and Firebase integrations. That includes authorization checks for admin actions, product ownership, and conversation participants; account recovery; listing moderation; search and pagination; uploads; favorites; reviews; messaging and receipts; push; reports; PWA installation/offline behavior; backup restoration; and rollback. The attached audit also records that the available PHP runtime lacks `mbstring` and a PDO database driver, so the Laravel suite and database-backed flows could not be completed there.
