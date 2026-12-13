<?php

namespace App\Models;

use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory, SoftDeletes;

    public const STATUSES = ['draft', 'pending', 'active', 'sold', 'rejected', 'expired', 'removed'];

    protected $fillable = [
        'seller_id', 'category_id', 'city_id', 'title', 'slug', 'description',
        'price', 'currency', 'is_negotiable', 'condition', 'district',
        'contact_name', 'contact_phone', 'contact_email', 'has_whatsapp', 'address',
        'cover_path', 'cover_thumb_path', 'cover_width', 'cover_height', 'images_count',
        'status', 'rejection_reason', 'search_text',
        'view_count', 'contact_count', 'save_count', 'renew_count',
        'published_at', 'expires_at', 'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'is_negotiable' => 'boolean',
            'has_whatsapp' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'sold_at' => 'datetime',
        ];
    }

    // -- Relations (no DB-level foreign keys; see the migrations) -----------

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id')->withTrashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('sort_order');
    }

    // -- Scopes ------------------------------------------------------------

    /** Publicly visible: active and not past its expiry date. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    // -- Presentation ------------------------------------------------------

    public function url(): string
    {
        return route('listings.show', ['listing' => $this->id.'-'.$this->slug]);
    }

    public function coverUrl(): ?string
    {
        return upload_url($this->cover_path);
    }

    public function thumbUrl(): ?string
    {
        return upload_url($this->cover_thumb_path ?: $this->cover_path);
    }

    /** width / height of the cover, clamped so tiles never get absurd. */
    public function coverRatio(): float
    {
        if (! $this->cover_width || ! $this->cover_height) {
            return 1.0;
        }

        return max(0.75, min(1.4, $this->cover_width / $this->cover_height));
    }

    public function isLive(): bool
    {
        return $this->status === 'active' && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && (int) $user->id === (int) $this->seller_id;
    }

    public function daysLeft(): ?int
    {
        return $this->expires_at ? max(0, (int) now()->diffInDays($this->expires_at, false)) : null;
    }
}
