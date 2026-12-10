<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\User;
use App\Support\MarketplaceImage;
use Illuminate\Http\JsonResponse;

class PublicUserController extends Controller
{
    public function show(User $user): JsonResponse
    {
        $products = Product::query()
            ->with('seller')
            ->where('seller_id', $user->id)
            ->where('status', 'active')
            ->latest()
            ->paginate(20);

        return response()->json([
            'user' => [
                'id' => (string) $user->id,
                'name' => $user->name,
                'avatar' => MarketplaceImage::url($user->avatar),
                'city' => $user->city,
                'area' => $user->area,
                'rating' => $user->rating,
                'totalReviews' => $user->total_reviews,
                'memberSince' => $user->created_at?->toISOString(),
                'isVerified' => $user->is_verified,
            ],
            'products' => ProductResource::collection($products),
        ]);
    }
}
