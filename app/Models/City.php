<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    protected $fillable = ['slug', 'name_az', 'name_en', 'latitude', 'longitude', 'sort_order', 'is_active', 'listings_count'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Catalog::forget());
        static::deleted(fn () => Catalog::forget());
    }

    public function getNameAttribute(): string
    {
        return $this->{'name_'.app()->getLocale()} ?? $this->name_en;
    }

    public function nameIn(string $locale): string
    {
        return $this->{'name_'.$locale} ?? $this->name_en;
    }
}
