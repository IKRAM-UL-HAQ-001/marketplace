<?php

namespace App\Observers;

use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Support\Catalog;
use App\Support\Text;
use Illuminate\Support\Str;

class ListingObserver
{
    public function saving(Listing $listing): void
    {
        if ($listing->isDirty('title') || blank($listing->slug)) {
            $listing->slug = Str::limit(Str::slug(Str::ascii($listing->title)), 80, '') ?: 'listing';
        }

        if ($listing->isDirty(['title', 'description', 'category_id', 'city_id', 'district']) || blank($listing->search_text)) {
            $category = Catalog::categories()->get($listing->category_id);
            $city = Catalog::cities()->get($listing->city_id);

            $listing->search_text = Text::fold(implode(' ', array_filter([
                $listing->title,
                $category?->name_az, $category?->name_en,
                $city?->name_az, $city?->name_en,
                $listing->district,
                Str::limit(strip_tags((string) $listing->description), 400, ''),
            ])));
        }
    }

    public function saved(Listing $listing): void
    {
        if ($listing->wasRecentlyCreated || $listing->wasChanged(['status', 'category_id', 'city_id', 'expires_at'])) {
            $this->refreshCounts(
                [$listing->category_id, $listing->getOriginal('category_id')],
                [$listing->city_id, $listing->getOriginal('city_id')],
            );
        }
    }

    public function deleted(Listing $listing): void
    {
        $this->refreshCounts([$listing->category_id], [$listing->city_id]);
    }

    public function restored(Listing $listing): void
    {
        $this->refreshCounts([$listing->category_id], [$listing->city_id]);
    }

    /** Recount live listings for the touched categories and cities. */
    private function refreshCounts(array $categoryIds, array $cityIds): void
    {
        foreach (array_unique(array_filter($categoryIds)) as $id) {
            Category::query()->whereKey($id)->update([
                'listings_count' => Listing::query()->live()->where('category_id', $id)->count(),
            ]);
        }

        foreach (array_unique(array_filter($cityIds)) as $id) {
            City::query()->whereKey($id)->update([
                'listings_count' => Listing::query()->live()->where('city_id', $id)->count(),
            ]);
        }
    }
}
