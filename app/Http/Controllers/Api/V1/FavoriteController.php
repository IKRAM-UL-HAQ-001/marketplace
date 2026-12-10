<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Favorite;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $favorites = Favorite::query()
            ->with(['product.seller', 'product.category'])
            ->where('user_id', $request->user()->id)
            ->whereHas('product', fn ($query) => $query->where('status', 'active'))
            ->latest()
            ->limit(100)
            ->get();

        return response()->json([
            'data' => $favorites->map(fn (Favorite $favorite) => [
                'id' => (string) $favorite->id,
                'userId' => (string) $favorite->user_id,
                'productId' => (string) $favorite->product_id,
                'createdAt' => $favorite->created_at->toISOString(),
                'product' => (new ProductResource($favorite->product))->resolve(),
            ]),
        ]);
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->status === 'active', 404);
        $favorite = Favorite::query()->firstOrCreate([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);

        return response()->json([
            'id' => (string) $favorite->id,
            'userId' => (string) $favorite->user_id,
            'productId' => (string) $favorite->product_id,
            'createdAt' => $favorite->created_at->toISOString(),
            'isFavorite' => true,
        ], $favorite->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        Favorite::query()
            ->where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->delete();

        return response()->json(['productId' => (string) $product->id, 'isFavorite' => false]);
    }
}
