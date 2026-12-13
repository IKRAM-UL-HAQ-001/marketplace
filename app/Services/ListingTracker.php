<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use App\Support\Consent;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Writes the analytics events behind seller dashboards and recommendations.
 *
 * Design notes:
 *  - Events are append-only rows with the seller id copied in (no joins).
 *  - Counters on listings and the per-day roll-up are bumped in the same
 *    request, so reads stay cheap at any volume.
 *  - A visitor who has not accepted cookies is deduplicated through a cache
 *    key derived from IP + user agent + date; nothing identifying is stored.
 */
class ListingTracker
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget|python-requests|headless/i';

    /** "u:12" for members, "v:abcd…" for consenting visitors, otherwise null. */
    public function subject(Request $request): ?string
    {
        if ($user = $request->user()) {
            return 'u:'.$user->id;
        }

        $visitor = Consent::visitorId($request);

        return $visitor ? 'v:'.$visitor : null;
    }

    public function isBot(Request $request): bool
    {
        return (bool) preg_match(self::BOT_PATTERN, (string) $request->userAgent());
    }

    public function recordView(Listing $listing, Request $request): bool
    {
        if ($this->isBot($request) || $listing->isOwnedBy($request->user())) {
            return false;
        }

        $identity = $this->subject($request)
            ?? 'a:'.sha1($request->ip().'|'.$request->userAgent().'|'.now()->toDateString());
        $window = now()->addMinutes((int) config('marketplace.view_dedupe_minutes'));

        if (! Cache::add("lv:{$listing->id}:{$identity}", 1, $window)) {
            return false;
        }

        $user = $request->user();
        $visitor = Consent::visitorId($request);
        $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        $ownHost = $request->getHost();

        DB::table('listing_views')->insert([
            'listing_id' => $listing->id,
            'seller_id' => $listing->seller_id,
            'user_id' => $user?->id,
            'visitor_hash' => $user ? null : $visitor,
            'locale' => app()->getLocale(),
            'device' => preg_match('/mobile|android|iphone/i', (string) $request->userAgent()) ? 'mobile' : 'desktop',
            'source' => $request->query('source') === 'pwa' ? 'pwa' : 'web',
            'referrer_host' => $referrer && $referrer !== $ownHost ? mb_substr($referrer, 0, 120) : null,
            'created_at' => now(),
        ]);

        Listing::query()->whereKey($listing->id)->increment('view_count');
        $this->bumpDaily($listing, 'views');
        $this->bumpInterest($request, $listing->category_id, 1.0);

        return true;
    }

    public function recordContact(Listing $listing, User $user, string $channel): bool
    {
        if ($listing->isOwnedBy($user) || ! Cache::add("lc:{$listing->id}:{$user->id}:{$channel}", 1, now()->addMinutes(10))) {
            return false;
        }

        DB::table('listing_contacts')->insert([
            'listing_id' => $listing->id,
            'seller_id' => $listing->seller_id,
            'user_id' => $user->id,
            'channel' => $channel,
            'created_at' => now(),
        ]);

        Listing::query()->whereKey($listing->id)->increment('contact_count');
        $this->bumpDaily($listing, 'contacts');
        $this->bumpInterestFor('u:'.$user->id, $listing->category_id, 4.0);

        return true;
    }

    public function recordSave(Listing $listing, User $user, bool $saved): void
    {
        Listing::query()->whereKey($listing->id)->update([
            'save_count' => DB::raw($saved ? 'save_count + 1' : 'CASE WHEN save_count > 0 THEN save_count - 1 ELSE 0 END'),
        ]);

        if ($saved) {
            $this->bumpDaily($listing, 'saves');
            $this->bumpInterestFor('u:'.$user->id, $listing->category_id, 3.0);
        }
    }

    /** @param array{q?: ?string, category?: ?int, city?: ?int} $filters */
    public function recordSearch(Request $request, array $filters, int $resultsCount): void
    {
        $query = trim((string) ($filters['q'] ?? ''));
        if ($query === '' && empty($filters['category'])) {
            return; // plain browsing is not a search
        }

        $user = $request->user();

        DB::table('search_events')->insert([
            'user_id' => $user?->id,
            'visitor_hash' => $user ? null : Consent::visitorId($request),
            'query' => $query !== '' ? mb_substr($query, 0, 120) : null,
            'query_norm' => $query !== '' ? mb_substr(Text::fold($query), 0, 120) : null,
            'category_id' => $filters['category'] ?? null,
            'city_id' => $filters['city'] ?? null,
            'results_count' => $resultsCount,
            'locale' => app()->getLocale(),
            'created_at' => now(),
        ]);

        if (! empty($filters['category'])) {
            $this->bumpInterest($request, (int) $filters['category'], 1.5);
        }
    }

    public function bumpInterest(Request $request, int $categoryId, float $weight): void
    {
        if ($subject = $this->subject($request)) {
            $this->bumpInterestFor($subject, $categoryId, $weight);
        }
    }

    /** Decay the old score by its age, then add the new signal. */
    public function bumpInterestFor(string $subject, int $categoryId, float $weight): void
    {
        $row = DB::table('interest_scores')->where(['subject' => $subject, 'category_id' => $categoryId])->first();
        $now = now();

        if (! $row) {
            DB::table('interest_scores')->insert([
                'subject' => $subject, 'category_id' => $categoryId, 'score' => $weight, 'last_event_at' => $now,
            ]);

            return;
        }

        $days = max(0, $now->diffInSeconds($row->last_event_at, true) / 86400);
        $decayed = $row->score * (0.5 ** ($days / (int) config('marketplace.interest_half_life_days')));

        DB::table('interest_scores')->where('id', $row->id)->update([
            'score' => $decayed + $weight, 'last_event_at' => $now,
        ]);
    }

    private function bumpDaily(Listing $listing, string $column): void
    {
        DB::table('listing_daily_stats')->upsert(
            [[
                'listing_id' => $listing->id,
                'stat_date' => now()->toDateString(),
                'seller_id' => $listing->seller_id,
                'views' => $column === 'views' ? 1 : 0,
                'contacts' => $column === 'contacts' ? 1 : 0,
                'saves' => $column === 'saves' ? 1 : 0,
            ]],
            ['listing_id', 'stat_date'],
            [$column => DB::raw("{$column} + 1")],
        );
    }
}
