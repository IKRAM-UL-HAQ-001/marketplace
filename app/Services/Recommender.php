<?php

namespace App\Services;

use App\Models\Listing;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "Picked for you": ranks live listings using what this person (member, or
 * visitor who accepted cookies) has viewed, saved, contacted and searched for.
 * Falls back to what is trending, so the strip is never empty.
 */
class Recommender
{
    public function __construct(private ListingTracker $tracker) {}

    /**
     * @return array{items: Collection<int, Listing>, reason: string, label: ?string}
     */
    public function forRequest(Request $request, int $limit = 12): array
    {
        $subject = $this->tracker->subject($request);

        if ($subject) {
            $personal = $this->personal($request, $subject, $limit);
            if ($personal['items']->count() >= 4) {
                return $personal;
            }
        }

        return ['items' => $this->trending($limit), 'reason' => 'trending', 'label' => null];
    }

    /** @return array{items: Collection<int, Listing>, reason: string, label: ?string} */
    private function personal(Request $request, string $subject, int $limit): array
    {
        $interests = DB::table('interest_scores')
            ->where('subject', $subject)
            ->orderByDesc('score')
            ->limit(4)
            ->get(['category_id', 'score']);

        $terms = DB::table('search_events')
            ->where($this->ownerWhere($request, $subject))
            ->whereNotNull('query_norm')
            ->where('created_at', '>=', now()->subDays(30))
            ->orderByDesc('id')
            ->limit(5)
            ->pluck('query_norm')
            ->unique()
            ->values();

        if ($interests->isEmpty() && $terms->isEmpty()) {
            return ['items' => collect(), 'reason' => 'none', 'label' => null];
        }

        $seen = DB::table('listing_views')
            ->where($this->ownerWhere($request, $subject))
            ->orderByDesc('id')
            ->limit(30)
            ->pluck('listing_id');

        $weights = $interests->pluck('score', 'category_id');

        $candidates = Listing::query()
            ->live()
            ->with('city')
            ->where(function ($q) use ($weights, $terms) {
                $q->whereIn('category_id', $weights->keys());
                foreach ($terms as $term) {
                    $q->orWhere('search_text', 'like', '%'.addcslashes($term, '%_\\').'%');
                }
            })
            ->when($seen->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $seen))
            ->when($request->user(), fn ($q, $user) => $q->where('seller_id', '!=', $user->id))
            ->orderByDesc('published_at')
            ->limit(80)
            ->get();

        $ranked = $candidates
            ->map(function (Listing $listing) use ($weights, $terms) {
                $ageDays = max(0, $listing->published_at?->diffInDays(now()) ?? 30);
                $score = ($weights[$listing->category_id] ?? 0)
                    + 2 / (1 + $ageDays / 7)
                    + 0.3 * log(1 + $listing->view_count)
                    + ($terms->contains(fn ($t) => str_contains((string) $listing->search_text, $t)) ? 2.5 : 0);

                return [$listing, $score];
            })
            ->sortByDesc(1)
            ->pluck(0);

        // Do not let one category swallow the strip.
        $perCategory = [];
        $items = $ranked->filter(function (Listing $listing) use (&$perCategory) {
            $perCategory[$listing->category_id] = ($perCategory[$listing->category_id] ?? 0) + 1;

            return $perCategory[$listing->category_id] <= 6;
        })->take($limit)->values();

        $topCategory = Catalog::categories()->get($interests->first()?->category_id);

        return [
            'items' => $items,
            'reason' => $terms->isNotEmpty() && $interests->isEmpty() ? 'searched' : 'viewed',
            'label' => $topCategory?->name,
        ];
    }

    /** Recent listings, most viewed first. */
    public function trending(int $limit = 12): Collection
    {
        return Listing::query()
            ->live()
            ->where('published_at', '>=', now()->subDays(30))
            ->orderByDesc('view_count')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->with('city')
            ->get()
            ->whenEmpty(fn () => Listing::query()->live()->latest('published_at')->limit($limit)->with('city')->get());
    }

    private function ownerWhere(Request $request, string $subject): \Closure
    {
        return fn ($q) => str_starts_with($subject, 'u:')
            ? $q->where('user_id', (int) substr($subject, 2))
            : $q->where('visitor_hash', substr($subject, 2));
    }
}
