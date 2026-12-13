<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Listing;
use App\Services\ListingTracker;
use Illuminate\Http\Request;

class SavedController extends Controller
{
    public function index(Request $request)
    {
        $ids = Favorite::query()->where('user_id', $request->user()->id)->orderByDesc('id')->limit(200)->pluck('listing_id');

        $listings = Listing::query()
            ->with('city')
            ->whereIn('id', $ids)
            ->whereIn('status', ['active', 'sold'])
            ->get()
            ->sortBy(fn (Listing $l) => $ids->search($l->id))
            ->values();

        return view('account.saved', ['listings' => $listings]);
    }

    public function toggle(Request $request, Listing $listing, ListingTracker $tracker)
    {
        abort_unless($listing->isLive(), 404);

        $user = $request->user();
        $existing = Favorite::query()->where(['user_id' => $user->id, 'listing_id' => $listing->id])->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            Favorite::query()->create(['user_id' => $user->id, 'listing_id' => $listing->id]);
            $saved = true;
        }

        $tracker->recordSave($listing, $user, $saved);

        return $request->expectsJson() ? response()->json(['saved' => $saved]) : back();
    }
}
