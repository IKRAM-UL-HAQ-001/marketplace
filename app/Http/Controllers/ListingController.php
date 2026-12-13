<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Favorite;
use App\Models\Listing;
use App\Services\ListingTracker;
use App\Support\Catalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ListingController extends Controller
{
    public function index(Request $request, ListingTracker $tracker, ?Category $category = null)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'min' => ['nullable', 'numeric', 'min:0'],
            'max' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['nullable', Rule::in(config('marketplace.conditions'))],
            'sort' => ['nullable', Rule::in(['new', 'price_asc', 'price_desc', 'popular'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ]);

        $categories = Catalog::categories();
        $cities = Catalog::cities();

        $category ??= isset($filters['category']) ? $categories->firstWhere('slug', $filters['category']) : null;
        $city = isset($filters['city']) ? $cities->firstWhere('slug', $filters['city']) : null;
        $sort = $filters['sort'] ?? 'new';
        $page = (int) ($filters['page'] ?? 1);
        $perPage = config('marketplace.per_page');

        // Guests get a generous but limited preview; contact details and the
        // rest of the catalogue sit behind a free account.
        $guestLimit = (int) config('marketplace.guest_page_limit');
        $wall = ! $request->user() && $page > $guestLimit;

        $query = Listing::query()->live()->with('city');
        $this->applyFilters($query, $filters, $category, $city, $sort);

        $listings = $wall
            ? Listing::query()->whereRaw('1 = 0')->simplePaginate($perPage)
            : $query->simplePaginate($perPage)->withQueryString();

        $atGuestEnd = ! $request->user() && $page >= $guestLimit && ! $wall && $listings->hasMorePages();

        if ($page === 1) {
            $tracker->recordSearch($request, [
                'q' => $filters['q'] ?? null,
                'category' => $category?->id,
                'city' => $city?->id,
            ], $listings->count());
        }

        return view('listings.index', [
            'listings' => $listings,
            'savedIds' => $this->savedIds($request, $listings->pluck('id')),
            'categories' => $categories,
            'cities' => $cities,
            'activeCategory' => $category,
            'activeCity' => $city,
            'filters' => $filters,
            'sort' => $sort,
            'wall' => $wall,
            'atGuestEnd' => $atGuestEnd,
            'page' => $page,
        ]);
    }

    public function show(Request $request, Listing $listing, ListingTracker $tracker)
    {
        $user = $request->user();
        $isOwner = $listing->isOwnedBy($user);
        $isStaff = (bool) $user?->is_admin;

        // Public: live listings, plus "sold" ones for a while (useful to the
        // buyer who followed an old link, and it keeps the URL alive for search engines).
        $visible = $listing->isLive() || ($listing->status === 'sold' && $listing->sold_at?->gt(now()->subDays(30)));
        abort_unless($visible || $isOwner || $isStaff, 404);

        // /az/listings/123-old-title -> 301 to the current canonical slug.
        if ($request->segment(3) !== $listing->id.'-'.$listing->slug) {
            return redirect()->to($listing->url().($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }

        if ($listing->isLive()) {
            $tracker->recordView($listing, $request);
        }

        $category = Catalog::categories()->get($listing->category_id) ?? Category::query()->find($listing->category_id);

        $similar = Listing::query()->live()
            ->with('city')
            ->where('category_id', $listing->category_id)
            ->whereKeyNot($listing->id)
            ->latest('published_at')
            ->limit(8)
            ->get();

        $sellerActive = Listing::query()->live()->where('seller_id', $listing->seller_id)->count();
        $saved = $user ? Favorite::query()->where(['user_id' => $user->id, 'listing_id' => $listing->id])->exists() : false;

        return view('listings.show', [
            'listing' => $listing,
            'category' => $category,
            'city' => Catalog::cities()->get($listing->city_id),
            'similar' => $similar,
            'sellerActive' => $sellerActive,
            'savedIds' => $this->savedIds($request, $similar->pluck('id')),
            'saved' => $saved,
            // Contact details are only rendered for signed-in members.
            'showContact' => $user !== null && $listing->isLive(),
            'isOwner' => $isOwner,
        ]);
    }

    /** Beacon fired when a member taps call / WhatsApp / e-mail. */
    public function contact(Request $request, Listing $listing, ListingTracker $tracker)
    {
        $channel = $request->input('channel');
        abort_unless(in_array($channel, ['call', 'whatsapp', 'email'], true) && $listing->isLive(), 422);

        $tracker->recordContact($listing, $request->user(), $channel);

        return response()->noContent();
    }

    /** Which of these listings has the signed-in member already saved? */
    private function savedIds(Request $request, $ids): array
    {
        if (! $request->user() || $ids->isEmpty()) {
            return [];
        }

        return Favorite::query()->where('user_id', $request->user()->id)->whereIn('listing_id', $ids)->pluck('listing_id')->all();
    }

    private function applyFilters(Builder $query, array $filters, ?Category $category, $city, string $sort): void
    {
        if (! empty($filters['q'])) {
            // Every word must appear (accent-insensitive): "gence iphone" finds "iPhone 12, Gəncə".
            foreach (preg_split('/\s+/', fold($filters['q']), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $query->where('search_text', 'like', '%'.addcslashes($word, '%_\\').'%');
            }
        }

        if ($category) {
            $query->where('category_id', $category->id);
        }
        if ($city) {
            $query->where('city_id', $city->id);
        }
        if (isset($filters['min']) && $filters['min'] !== null) {
            $query->where('price', '>=', $filters['min']);
        }
        if (isset($filters['max']) && $filters['max'] !== null) {
            $query->where('price', '<=', $filters['max']);
        }
        if (! empty($filters['condition'])) {
            $query->where('condition', $filters['condition']);
        }

        match ($sort) {
            'price_asc' => $query->orderBy('price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'popular' => $query->orderByDesc('view_count')->orderByDesc('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };
    }
}
