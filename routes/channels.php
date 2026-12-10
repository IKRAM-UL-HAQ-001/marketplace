<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('conversation.{conversationId}', function (User $user, int $conversationId): bool {
    $conversation = Conversation::query()->find($conversationId);

    if ($conversation === null) {
        return false;
    }

    if ($conversation->buyer_id !== $user->id && $conversation->seller_id !== $user->id) {
        return false;
    }

    $otherUserId = $conversation->buyer_id === $user->id
        ? $conversation->seller_id
        : $conversation->buyer_id;

    return ! DB::table('user_blocks')
        ->where(fn ($query) => $query
            ->where('user_id', $user->id)
            ->where('blocked_user_id', $otherUserId))
        ->orWhere(fn ($query) => $query
            ->where('user_id', $otherUserId)
            ->where('blocked_user_id', $user->id))
        ->exists();
});
