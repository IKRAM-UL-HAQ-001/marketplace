<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const DAYS = 14;

    public function index(Request $request)
    {
        $seller = $request->user();

        $listings = Listing::query()
            ->where('seller_id', $seller->id)
            ->with('city')
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'pending' THEN 1 WHEN 'rejected' THEN 2 WHEN 'expired' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();

        // One narrow query over the per-day roll-up (listings x 14 rows at most).
        $since = now()->subDays(self::DAYS - 1)->toDateString();
        $daily = DB::table('listing_daily_stats')
            ->where('seller_id', $seller->id)
            ->where('stat_date', '>=', $since)
            ->get(['listing_id', 'stat_date', 'views', 'contacts', 'saves']);

        $days = collect(CarbonPeriod::create($since, now()->toDateString()))->map(fn ($d) => $d->toDateString());
        $byDay = $daily->groupBy('stat_date');
        $series = $days->map(fn ($d) => (int) ($byDay[$d] ?? collect())->sum('views'))->values()->all();

        $weekViews = $daily->where('stat_date', '>=', now()->subDays(6)->toDateString())->groupBy('listing_id')
            ->map(fn ($rows) => (int) $rows->sum('views'));

        $live = $listings->filter(fn (Listing $l) => $l->isLive());

        return view('dashboard.index', [
            'listings' => $listings,
            'series' => $series,
            'weekViews' => $weekViews,
            'totals' => [
                'live' => $live->count(),
                'views' => (int) $listings->sum('view_count'),
                'views_14d' => array_sum($series),
                'contacts' => (int) $listings->sum('contact_count'),
                'saves' => (int) $listings->sum('save_count'),
            ],
        ]);
    }
}
