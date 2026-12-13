<?php

namespace App\Support;

use App\Models\Category;
use App\Models\City;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Categories and cities are tiny and read on every page, so they are cached
 * as a whole and busted by the models themselves when an admin edits them.
 */
final class Catalog
{
    private const TTL = 3600;

    /** @return Collection<int, Category> keyed by id, active only, ordered */
    public static function categories(): Collection
    {
        return Cache::remember('catalog.categories', self::TTL, fn () => Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->keyBy('id'));
    }

    /** @return Collection<int, City> keyed by id, active only, ordered */
    public static function cities(): Collection
    {
        return Cache::remember('catalog.cities', self::TTL, fn () => City::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->keyBy('id'));
    }

    public static function category(?int $id): ?Category
    {
        return $id ? Category::query()->find($id) : null;
    }

    public static function forget(): void
    {
        Cache::forget('catalog.categories');
        Cache::forget('catalog.cities');
    }
}
