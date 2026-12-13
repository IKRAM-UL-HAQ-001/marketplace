<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Listing;
use App\Services\Recommender;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /** "/" -> the visitor's language: saved choice, then browser, then Azerbaijani. */
    public function root(Request $request)
    {
        $locales = config('marketplace.locales');
        $locale = $request->cookie('mp_locale');

        if (! in_array($locale, $locales, true)) {
            $locale = $request->getPreferredLanguage($locales) ?: config('marketplace.default_locale');
        }

        $query = $request->query('source') === 'pwa' ? '?source=pwa' : '';

        return redirect('/'.$locale.$query);
    }

    public function index(Request $request, Recommender $recommender)
    {
        $recommended = $recommender->forRequest($request, 12);

        $latest = Listing::query()->live()
            ->with('city')
            ->latest('published_at')
            ->limit($request->user() ? 16 : 14)
            ->get();

        if ($request->user()) {
            $ids = $latest->pluck('id')->merge($recommended['items']->pluck('id'))->unique();

            return view('home.feed', [
                'savedIds' => Favorite::query()->where('user_id', $request->user()->id)->whereIn('listing_id', $ids)->pluck('listing_id')->all(),
                'categories' => Catalog::categories(),
                'recommended' => $recommended,
                'latest' => $latest,
            ]);
        }

        $stats = Cache::remember('home.stats', 300, fn () => [
            'listings' => Listing::query()->live()->count(),
            'cities' => Catalog::cities()->where('listings_count', '>', 0)->count(),
        ]);

        return view('home.landing', [
            'categories' => Catalog::categories(),
            'cities' => Catalog::cities(),
            'latest' => $latest,
            'recommended' => $recommended,
            'stats' => $stats,
        ]);
    }
}
