# Launch checklist

## Business / legal (cannot be done in code)
- [ ] Register the company and put the real details in `.env` (`BRAND_LEGAL_NAME`, `BRAND_LEGAL_ADDRESS`, `BRAND_EMAIL`, `BRAND_SUPPORT_EMAIL`, `BRAND_TAX_ID`).
- [ ] Have an Azerbaijani lawyer review `lang/*/legal.php` (Privacy, Terms, Cookies, Legal compliance), especially personal-data registration obligations and the prohibited-items list.
- [ ] Confirm the claims on the landing page are true for your launch: "free", "60 days", "meet in public" advice.
- [ ] Check the local competition and write down the positioning (Tap.az is the dominant Azerbaijani classifieds site).
- [ ] Decide the final name, then follow "Changing the name" in the README.
- [ ] Have a native Azerbaijani speaker proofread `lang/az/*` (written carefully, but not by a native speaker).

## Infrastructure
- [ ] PHP 8.2+ with `intl`, `gd` (WebP), `mbstring`, `pdo_mysql`; MySQL 8 / MariaDB 10.6+ with a dedicated account.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES` if behind a proxy. The app refuses to boot otherwise.
- [ ] Real mail transport (`MAIL_*`) — password reset depends on it.
- [ ] `php artisan migrate --force`, `php artisan db:seed --class=AdminSeeder --force` (strong `ADMIN_PASSWORD`, 16+ chars), `php artisan storage:link`, `npm ci && npm run build`, `php artisan config:cache route:cache view:cache`.
- [ ] Queue worker + scheduler (`schedule:run` every minute) running under a process manager.
- [ ] S3-compatible storage for photos (`IMAGE_UPLOAD_DISK=s3`) and a CDN in front of it.
- [ ] Backups for the database and photos, and one tested restore.
- [ ] **Do not ship the committed demo database** (`database/database.sqlite`, `storage/app/public/demo/`): it contains known test passwords (TEST_CREDENTIALS.md). Start production from an empty database + `php artisan migrate --seed` with a real `ADMIN_*`. Never run `DemoSeeder` (it refuses in production) and remove `public/images/landing/*` screenshots of demo data if they show fake listings you do not want.
- [ ] Submit `https://your-domain/sitemap.xml` to Google Search Console and Bing Webmaster Tools.

## Product follow-ups worth considering
- Russian as a third language (widely used in Azerbaijan).
- E-mail verification, SMS verification for sellers.
- Photo moderation / duplicate detection; per-user listing limits.
- Real SMS provider for phone sign-in; push notifications for saved searches.
- Move search to Meilisearch / Elasticsearch once listings reach the hundreds of thousands.
