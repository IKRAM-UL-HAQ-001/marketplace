# Marketplace — second-hand classifieds for Azerbaijan

A bilingual (Azerbaijani / English) second-hand marketplace, installable as a PWA. *Marketplace* is the
working name — it lives in one place (`BRAND_NAME`) and can be changed globally at any time.

Built to test the idea quickly: a persuasive public landing page, public (limited) listings, free sign-up that
unlocks seller contact details, and a seller dashboard with real view tracking. **No in-app chat** — buyers call,
WhatsApp or e-mail the seller directly.

## What is in the MVP

| Area | What it does |
|---|---|
| Public site (`/az`, `/en`) | Landing page, About, Safety tips, Privacy, Terms, Cookies, Legal compliance, Contact, Complaint / report form, header + footer, language switch, cookie consent |
| Browse | Public listing grid with search (accent-insensitive: `gence` finds `Gəncə`), category, city, price, condition, sort. Guests see the first 3 pages, then a sign-up wall. **No contact data is ever sent to guests.** |
| Recommendations | "Picked for you" strip based on categories viewed / saved / contacted and recent searches (members always, visitors only after accepting cookies). Falls back to trending. |
| Accounts | Register as buyer or seller, log in with e-mail **or** Azerbaijani phone number, password reset, enable selling later, delete account (personal data erased) |
| Buyers | See phone, WhatsApp, e-mail and address on every listing, save listings |
| Sellers | Dashboard: views per day (14-day chart), views / contact taps / saves per listing, create / edit / renew / mark sold / delete. Photos are compressed on the phone and re-encoded to WebP on the server (EXIF/GPS stripped) |
| Admin (`/admin`) | Filament: moderation queue (approve/reject with reason), users, categories, cities, inbox for contact messages, complaints and listing reports, stats widget |
| PWA | Installable, offline page, caches static assets and photos only (never HTML with personal data) |
| SEO | Server-rendered pages, `hreflang`, canonical URLs, JSON-LD (Organization, WebSite, Product), `sitemap.xml`, `robots.txt`, Open Graph image |

## Run it locally (fresh clone)

The repository ships with a **ready-made SQLite database** (`database/database.sqlite`: categories, cities, admin,
sellers, buyers and 48 listings) and the demo photos (`storage/app/public/demo/`), so there is nothing to seed.

Requirements: PHP 8.2+ with `mbstring`, `gd`, `pdo_sqlite`, `fileinfo`, `openssl`, `sodium`, **`intl`**
(the Filament admin panel needs it: `sudo apt install php8.3-intl`), Composer, Node 20+.

```bash
composer install
composer setup          # copies .env, generates the app key, links storage, npm ci, npm run build
composer run dev        # server, queue worker, schedule worker, log tail, Vite
```

Open <http://localhost:8000>. All logins (admin, sellers, buyers) are in **[TEST_CREDENTIALS.md](TEST_CREDENTIALS.md)**.
Reset the demo data at any time with `php artisan migrate:fresh --seeder=DemoSeeder`.

Using MySQL instead? Set `DB_*` in `.env` and run `php artisan migrate --seed` (reference data + your own admin from
`ADMIN_*`), then optionally `php artisan db:seed --class=DemoSeeder`.

Tests: `php artisan test` (the admin page render test needs `intl` and skips without it).

> The committed database contains known test passwords. It is for local work only, never for deployment.

## Where things live

```
config/brand.php            name, legal entity, colours — single source of truth for branding
config/marketplace.php      locales, guest page limit, image limits, listing lifetime, approval mode
lang/{az,en}/               every visible string (legal pages in legal.php); tests keep both in sync
resources/views/            Blade pages and components (components/glyph = icons, art = illustrations)
resources/css/app.css       the whole design system (tokens at the top)
resources/js/app.js         ~250 lines of vanilla JS: gallery, photo uploader, save, PWA install
app/Services/               ListingTracker (events), Recommender, ImageProcessor
app/Filament/               admin panel
public/service-worker.js    PWA service worker
docs/                       DATABASE.md (schema design) and LAUNCH_CHECKLIST.md
```

## Changing the name

1. Set `BRAND_NAME` (and `BRAND_LEGAL_NAME`, `BRAND_EMAIL`, …) in `.env`.
2. Replace the mark in `resources/views/components/logo.blade.php` and `public/favicon.svg`, then regenerate the app
   icons with `python3 scripts/make-icons.py --bg "#B5173B" --fg "#F5EEE2"`.
3. Optionally recolour the palette in the `:root` block of `resources/css/app.css` and `config/brand.php`.

Landing page screenshots in `public/images/landing/` are real captures of the demo data; recapture them after a redesign.

## Before launch

See [docs/LAUNCH_CHECKLIST.md](docs/LAUNCH_CHECKLIST.md). The legal pages are sound drafts, **not legal advice** — have an
Azerbaijani lawyer review them and fill in the real company details.
