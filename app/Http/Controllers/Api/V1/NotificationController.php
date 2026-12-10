<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(30);

        return response()->json([
            'data' => $notifications->getCollection()->map(fn ($notification) => [
                'id' => (string) $notification->id,
                'userId' => (string) $request->user()->id,
                'title' => $notification->data['title'] ?? '',
                'description' => $notification->data['description'] ?? '',
                'type' => $notification->data['type'] ?? 'system',
                'createdAt' => $notification->created_at->toISOString(),
                'isRead' => $notification->read_at !== null,
                'metadata' => $notification->data['metadata'] ?? [],
            ]),
            'links' => $notifications->linkCollection(),
            'meta' => [
                'currentPage' => $notifications->currentPage(),
                'lastPage' => $notifications->lastPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    public function markRead(Request $request, string $notification): JsonResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return response()->json(['id' => (string) $item->id, 'isRead' => true]);
    }
}
