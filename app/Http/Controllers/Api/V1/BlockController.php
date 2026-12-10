<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\ConversationAccessRevoked;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BlockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => DB::table('user_blocks')
                ->where('user_id', $request->user()->id)
                ->orderBy('blocked_user_id')
                ->pluck('blocked_user_id')
                ->map(fn ($userId) => ['userId' => (string) $userId]),
        ]);
    }

    public function store(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 422, 'You cannot block your own account.');

        DB::table('user_blocks')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'blocked_user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Conversation::query()
            ->where(fn ($query) => $query
                ->where('buyer_id', $request->user()->id)
                ->where('seller_id', $user->id))
            ->orWhere(fn ($query) => $query
                ->where('buyer_id', $user->id)
                ->where('seller_id', $request->user()->id))
            ->pluck('id')
            ->each(fn ($conversationId) => broadcast(
                new ConversationAccessRevoked($conversationId),
            ));

        return response()->json(['userId' => (string) $user->id, 'isBlocked' => true]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        DB::table('user_blocks')
            ->where('user_id', $request->user()->id)
            ->where('blocked_user_id', $user->id)
            ->delete();

        return response()->json(['userId' => (string) $user->id, 'isBlocked' => false]);
    }
}
