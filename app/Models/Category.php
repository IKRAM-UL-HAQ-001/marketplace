<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['parent_id', 'slug', 'name_az', 'name_en', 'icon', 'sort_order', 'is_active', 'listings_count'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Catalog::forget());
        static::deleted(fn () => Catalog::forget());
    }

    /** Name in the visitor's language. */
    public function getNameAttribute(): string
    {
        return $this->{'name_'.app()->getLocale()} ?? $this->name_en;
    }

    public function nameIn(string $locale): string
    {
        return $this->{'name_'.$locale} ?? $this->name_en;
    }
}
