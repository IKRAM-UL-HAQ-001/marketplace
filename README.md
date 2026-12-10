# ReMarket

ReMarket is a local secondhand marketplace served as an installable Progressive Web App (PWA) by its Laravel backend. The PWA and versioned REST API share one origin. Browser sign-in uses Laravel's session cookie with CSRF protection; the PWA does not persist API bearer tokens in JavaScript storage.

## Marketplace features

- Browse categories, nearby listings, and search results with price, condition, city, area, distance, and sort filters.
- Open listings with photo galleries, approximate seller location, seller profiles, reviews, save/share/report actions, and direct messaging.
- Register, sign in, request a password reset, edit a profile and photo, and choose a Pakistani city or use browser location.
- Create and edit listings through a guided flow, save drafts, submit for review, track active/pending/sold listings, and mark sales complete.
- Manage favorites, conversations, image messages, read receipts, notifications, blocked accounts, and appearance.
- Install the PWA on supported browsers. The app shell and brand assets are cached for launch; account and marketplace actions need a network connection.

## Requirements

- PHP 8.2+, Composer, Node.js/npm, and MySQL.
- PHP `mbstring`, `intl`, `pdo_mysql`, `fileinfo`, `openssl`, and `sodium` extensions.

## Local setup

Run these commands from the repository root (`marketplace/`):

```powershell
Copy-Item .env.example .env
composer install
npm ci
php artisan key:generate
```

Create a MySQL database, then set its local credentials and a unique `ADMIN_PASSWORD` in `.env` before continuing:

```powershell
php artisan migrate --seed
php artisan storage:link
npm run build
composer run dev
```

The PWA is served at `http://localhost:8000`, the JSON API at `/api/v1`, and the Filament administrator panel at `/admin`. `composer run dev` starts the Laravel server, queue worker, Reverb, logs, and Vite development server. Local uploads use `IMAGE_UPLOAD_DISK=public`; the public storage link is required.

## Service configuration

The local environment uses the `log` mailer, which writes password reset messages to application logs. Configure a real mail provider and a sender domain before production. Production also requires HTTPS, a dedicated MySQL account, secure encrypted session cookies, explicit CORS and Reverb origins, durable queue workers, S3 compatible image storage, Firebase web and private service-account configuration, a Web Push VAPID key, backups, monitoring, and a tested restore and rollback procedure.

The application rejects production boot when its security-sensitive integration settings are missing or use development defaults. Set Firebase service-account credentials to a file outside `public/`. Never place `.env`, service-account credentials, or provider secrets in source control or a release archive.

To create a source archive that omits local secrets, dependencies, logs, and runtime caches while retaining lockfiles and built public assets, run:

```powershell
.\scripts\package-source.ps1
```

See [SECURITY_REMEDIATION.md](SECURITY_REMEDIATION.md) for the implemented audit remediations and the staging work still required before release.
