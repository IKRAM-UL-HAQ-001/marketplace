<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Support\MarketplaceImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function index(User $user): JsonResponse
    {
        $reviews = Review::query()
            ->with('reviewer:id,name,avatar')
            ->where('reviewed_user_id', $user->id)
            ->latest()
            ->paginate(20);

        return response()->json([
            'data' => $reviews->getCollection()->map(fn (Review $review) => [
                'id' => (string) $review->id,
                'reviewerId' => (string) $review->reviewer_id,
                'reviewerName' => $review->reviewer->name,
                'reviewerAvatar' => MarketplaceImage::url($review->reviewer->avatar),
                'productId' => (string) $review->product_id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'createdAt' => $review->created_at->toISOString(),
            ]),
            'meta' => [
                'currentPage' => $reviews->currentPage(),
                'lastPage' => $reviews->lastPage(),
                'total' => $reviews->total(),
            ],
        ]);
    }

    public function store(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 422, 'You cannot review your own account.');
        $validated = $request->validate([
            'productId' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $product = Product::query()->findOrFail($validated['productId']);
        if ($product->seller_id !== $user->id || $product->status !== 'sold') {
            throw ValidationException::withMessages([
                'productId' => 'Reviews are only allowed for a sold listing from this seller.',
            ]);
        }

        $hasConversation = Conversation::query()
            ->where('buyer_id', $request->user()->id)
            ->where('seller_id', $user->id)
            ->where('product_id', $product->id)
            ->exists();
        if (! $hasConversation) {
            throw ValidationException::withMessages([
                'productId' => 'You must have contacted this seller about the listing before reviewing.',
            ]);
        }

        $review = DB::transaction(function () use ($request, $user, $validated): Review {
            $review = Review::query()->create([
                'reviewer_id' => $request->user()->id,
                'reviewed_user_id' => $user->id,
                'product_id' => $validated['productId'],
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]);
            $aggregate = Review::query()
                ->where('reviewed_user_id', $user->id)
                ->selectRaw('AVG(rating) as average, COUNT(*) as total')
                ->first();

            $user->update([
                'rating' => round((float) $aggregate->average, 2),
                'total_reviews' => (int) $aggregate->total,
            ]);

            return $review;
        });

        return response()->json([
            'id' => (string) $review->id,
            'rating' => $review->rating,
            'comment' => $review->comment,
        ], 201);
    }
}
