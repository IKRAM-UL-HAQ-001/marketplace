# Test credentials (local development only)

> **These accounts exist only in the committed demo database (`database/database.sqlite`).**
> Never deploy this database or these passwords. `DemoSeeder` refuses to run when `APP_ENV=production`;
> for a real launch create a fresh database and a real admin (see [docs/LAUNCH_CHECKLIST.md](docs/LAUNCH_CHECKLIST.md)).

## Accounts

| Role | E-mail | Phone | Password | Where to log in |
|---|---|---|---|---|
| **Admin** | `admin@marketplace.test` | +994 50 000 00 01 | `AdminPass123` | <http://localhost:8000/admin> (also works on the public site as a seller) |
| **Seller** (main test account) | `seller1@marketplace.test` | +994 50 123 45 01 | `DemoPass123` | <http://localhost:8000/az/login> |
| Seller | `seller2@marketplace.test` | +994 55 123 45 02 | `DemoPass123` | same |
| Seller | `seller3@marketplace.test` | +994 70 123 45 03 | `DemoPass123` | same |
| Seller | `seller4@marketplace.test` | +994 77 123 45 04 | `DemoPass123` | same |
| Seller | `seller5@marketplace.test` | +994 99 123 45 05 | `DemoPass123` | same |
| **Buyer** (main test account) | `buyer@marketplace.test` | +994 50 123 45 99 | `DemoPass123` | same |
| Buyer | `buyer2@marketplace.test` | +994 55 123 45 98 | `DemoPass123` | same |

The login field accepts the e-mail **or** the phone number.

## What is in the demo data

- 48 listings across all 14 categories and many cities: 44 live, 2 *pending* (moderation queue in the admin),
  1 *sold*, 1 *rejected* (with a reason) so every status can be seen in the seller dashboard and the admin.
- Listings are spread over the five sellers (`seller1` has the most variety to look at in the dashboard).
- Buyers have saved listings; the admin inbox has 3 messages (contact, complaint, listing report).
- 14 days of view/contact/save statistics for the seller dashboard charts.

## Things worth trying

1. **Guest**: browse `/az` and `/en`; contact details are hidden, and the sign-up wall appears after page 3.
2. **Buyer**: sign in, open a listing, see phone/WhatsApp/e-mail, save a listing, open *Saved*.
3. **Seller**: dashboard charts, *New listing* with photos, edit, renew, mark as sold, delete.
4. **Admin**: `/admin` → approve/reject the 2 pending listings, suspend a user, answer the inbox, edit categories/cities.

## Reset the demo data

```bash
php artisan migrate:fresh --seeder=DemoSeeder
```

This rebuilds the database and the demo photos exactly as committed.
