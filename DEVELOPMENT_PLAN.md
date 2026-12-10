# ReMarket Development Plan

## Current architecture

- Laravel serves the responsive browser app and `/api/v1` from the same origin.
- The installable PWA uses vanilla JavaScript, the browser History API, a web manifest, and service workers.
- Laravel Sanctum authenticates marketplace actions; MySQL stores users, listings, categories, favorites, messages, reviews, reports, blocks, and notifications.
- Filament remains the administrator interface for moderation and marketplace management.
- Reverb, Firebase Cloud Messaging, mail, object storage, and queue delivery are configured through private deployment settings.

## Converted user journeys

Welcome/onboarding, authentication and password reset, home, explore/search/filter, categories/subcategories, listing details and photo gallery, create/edit listing wizard, my listings and moderation states, location selection, favorites, conversations and image messages, member profiles and reviews, notifications, settings, reports, blocks, and installable PWA support are implemented in the web client.

## Remaining release work

1. Configure a production mail transport, MySQL, storage, HTTPS, CORS, secure cookies, Reverb/WSS, queue workers, Firebase web credentials, and Web Push VAPID key.
2. Exercise the full PWA flows in current desktop and mobile browsers against staging APIs and real integration services.
3. Verify migrations, image uploads, email reset delivery, private chat authorization, push delivery, moderation, backup recovery, and operational monitoring before release.

The source Flutter client and its Android/iOS projects were removed as part of the PWA migration. The Laravel API and Filament admin remain the application backend.
