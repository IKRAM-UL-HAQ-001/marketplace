# Database design

Goals: handle a large catalogue and a large event stream, stay easy to analyse, and never lose history when a
user, category or listing is edited or deleted.

## Rule 1 — no foreign key constraints

Tables reference each other through plain indexed integer columns (`seller_id`, `category_id`, `city_id`,
`listing_id`, `user_id`). Nothing is `ON DELETE CASCADE`, so deleting or changing a parent row can never rewrite or
destroy child rows. The application is the only gatekeeper:

* deletes are **soft** (`deleted_at`) and listings keep their `status` (`removed`, `expired`, `sold`);
* a test (`test_database_has_no_foreign_key_constraints`) fails the build if someone adds a constraint;
* integrity is checked where it matters (validation uses `Rule::in(...)` for category/city ids).

Benefits: cheaper writes, online schema changes, sharding / partitioning later, simple bulk imports and archives.

## Rule 2 — snapshots instead of joins for history

`listings` stores a snapshot of the contact details at publish time (`contact_name`, `contact_phone`,
`contact_email`, `address`) and a denormalised cover image (`cover_path`, `cover_thumb_path`, `cover_width/height`,
`images_count`). Editing a profile later does not change old listings; list pages never touch `listing_images`.
Category and city names are looked up from a cached, tiny catalogue (`App\Support\Catalog`) rather than joined.

## Rule 3 — append-only events + a roll-up

| Table | Purpose | Notes |
|---|---|---|
| `listing_views` | one row per counted view | `seller_id` copied in, no join needed for seller analytics; visitor id is NULL unless consent was given |
| `listing_contacts` | call / WhatsApp / e-mail taps by signed-in members | |
| `search_events` | what people search (`query_norm` is accent-folded) | feeds trending / demand analysis |
| `listing_daily_stats` | **per listing per day**: views, contacts, saves | upserted at write time; dashboards read at most `listings × 14` rows |
| `interest_scores` | decaying interest per person and category | powers "Picked for you" |
| `contact_messages` | contact form, complaints and listing reports in one inbox | |

Events are never updated, so they can be partitioned by month, exported to a warehouse, or pruned
(`php artisan analytics:prune`, default keep 400 days) without touching transactional tables. Counters on
`listings` (`view_count`, `contact_count`, `save_count`) and on `categories` / `cities` (`listings_count`) are
denormalised for cheap reads; the events stay the source of truth.

## Indexes (listings)

`(status, published_at)` feed · `(status, category_id, published_at)` category pages · `(status, city_id, published_at)`
city filter · `(status, price)` · `(status, view_count)` popular · `(status, expires_at)` expiry job ·
`(seller_id, status, created_at)` dashboard. Lists use `simplePaginate` (no `COUNT(*)`) so page cost does not grow
with the table. On MySQL a `FULLTEXT` index on `search_text` is created for when `LIKE` search stops being enough
(Meilisearch / Elasticsearch is the next step beyond that).

## Search

`listings.search_text` holds an accent-folded, lower-cased haystack (title, category and city names in both languages,
district, start of the description) so `gence divani` finds `Gəncə divanı`.

## Scaling notes

* Database sessions / cache / queue are fine for launch; move to Redis when traffic grows (`.env` only).
* Photos go through `IMAGE_UPLOAD_DISK` — switch to S3-compatible storage + a CDN without code changes.
* Run `php artisan schedule:work` (or a cron entry for `schedule:run`) for `listings:expire` and `analytics:prune`.
