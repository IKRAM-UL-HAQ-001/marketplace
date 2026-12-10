<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Support\MarketplaceImage;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isOwner = $this->seller_id === $request->user()?->id;
        $imagePaths = $isOwner
            ? collect($this->images ?? [])
                ->filter(fn ($image) => MarketplaceImage::isOwnedUpload($image, (int) $this->seller_id, 'products'))
                ->values()
            : null;

        return [
            'id' => (string) $this->id,
            'sellerId' => (string) $this->seller_id,
            'categoryId' => (string) $this->category_id,
            'subcategoryId' => $this->subcategory_id === null
                ? null
                : (string) $this->subcategory_id,
            'title' => $this->title,
            'description' => $this->description,
            'price' => $this->price,
            'originalPrice' => $this->original_price,
            'isNegotiable' => $this->is_negotiable,
            'condition' => $this->condition,
            'images' => collect($this->images ?? [])
                ->map(fn ($image) => MarketplaceImage::url($image))
                ->filter()
                ->values(),
            'imagePaths' => $imagePaths,
            'city' => $this->city,
            'area' => $this->area,
            'latitude' => $isOwner ? $this->latitude : null,
            'longitude' => $isOwner ? $this->longitude : null,
            'createdAt' => $this->created_at?->toISOString(),
            'status' => $this->status,
            'views' => $this->views,
            'seller' => $this->whenLoaded('seller', fn () => [
                'id' => (string) $this->seller->id,
                'name' => $this->seller->name,
                'avatar' => MarketplaceImage::url($this->seller->avatar),
                'city' => $this->seller->city,
                'area' => $this->seller->area,
                'rating' => $this->seller->rating,
                'totalReviews' => $this->seller->total_reviews,
                'memberSince' => $this->seller->created_at?->toISOString(),
                'isVerified' => $this->seller->is_verified,
            ]),
        ];
    }
}
