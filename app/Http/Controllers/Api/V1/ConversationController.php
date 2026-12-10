<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\MessagesDelivered;
use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\User;
use App\Services\MarketplaceNotifier;
use App\Support\MarketplaceImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $conversations = Conversation::query()
            ->with(['product', 'buyer', 'seller'])
            ->withCount([
                'messages as unread_count' => fn (Builder $query) => $query
                    ->whereNull('read_at')
                    ->where('sender_id', '!=', $user->id),
            ])
            ->where(fn (Builder $query) => $query
                ->where('buyer_id', $user->id)
                ->orWhere('seller_id', $user->id))
            ->orderByDesc('last_message_at')
            ->paginate(30);

        return response()->json([
            'data' => $conversations->getCollection()->map(
                fn (Conversation $conversation) => $this->conversationPayload($conversation, $user),
            ),
            'meta' => [
                'currentPage' => $conversations->currentPage(),
                'lastPage' => $conversations->lastPage(),
                'total' => $conversations->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'productId' => ['required', 'integer', 'exists:products,id'],
        ]);
        $product = Product::query()->findOrFail($validated['productId']);
        abort_unless($product->status === 'active', 404);
        abort_if($product->seller_id === $request->user()->id, 422, 'You cannot chat about your own listing.');

        $buyerId = $request->user()->id;
        $sellerId = $product->seller_id;
        abort_if($this->usersHaveBlockedEachOther($buyerId, $sellerId), 403, 'Messaging is unavailable.');

        $conversation = Conversation::query()->firstOrCreate([
            'buyer_id' => $buyerId,
            'seller_id' => $sellerId,
            'product_id' => $product->id,
        ]);

        return response()->json(
            $this->conversationPayload($conversation->load(['product', 'buyer', 'seller']), $request->user()),
            201,
        );
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request->user(), $conversation);
        $messages = $conversation->messages()
            ->with('sender')
            ->oldest()
            ->paginate(50);

        return response()->json([
            'data' => $messages->getCollection()->map(fn (Message $message) => $this->messagePayload($message)),
            'meta' => [
                'currentPage' => $messages->currentPage(),
                'lastPage' => $messages->lastPage(),
                'total' => $messages->total(),
            ],
        ]);
    }

    public function send(
        Request $request,
        Conversation $conversation,
        MarketplaceNotifier $notifier,
    ): JsonResponse {
        $user = $request->user();
        $this->authorizeParticipant($user, $conversation);
        $blockedUserId = $conversation->buyer_id === $user->id
            ? $conversation->seller_id
            : $conversation->buyer_id;
        abort_if($this->usersHaveBlockedEachOther($user->id, $blockedUserId), 403, 'Messaging is unavailable.');

        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:4000', 'required_without:imageUrl'],
            'messageType' => ['required', Rule::in(['text', 'image'])],
            'imageUrl' => ['nullable', 'string', 'max:255', 'required_if:messageType,image'],
        ]);

        if (($validated['messageType'] ?? null) === 'image' &&
            ! MarketplaceImage::isOwnedUpload($validated['imageUrl'] ?? null, (int) $user->id, 'products')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'imageUrl' => 'Choose an image uploaded through this account.',
            ]);
        }

        if ($validated['messageType'] === 'text' && blank($validated['content'] ?? null)) {
            return response()->json(['message' => 'Text messages cannot be empty.'], 422);
        }

        $message = DB::transaction(function () use ($validated, $user, $conversation): Message {
            $message = $conversation->messages()->create([
                'sender_id' => $user->id,
                'content' => $validated['content'] ?? null,
                'message_type' => $validated['messageType'],
                'image_url' => $validated['messageType'] === 'image'
                    ? ($validated['imageUrl'] ?? null)
                    : null,
            ]);

            $conversation->update([
                'last_message' => $message->message_type === 'image'
                    ? ($message->content ?: 'Sent a photo')
                    : $message->content,
                'last_message_at' => $message->created_at,
            ]);

            return $message;
        });

        $recipient = User::query()->findOrFail($blockedUserId);
        $notifier->notify(
            $recipient,
            'New message',
            $message->message_type === 'image' ? 'Sent a photo' : (string) $message->content,
            'message',
            ['conversationId' => (string) $conversation->id],
        );
        broadcast(new MessageSent($message));

        return response()->json(['message' => $this->messagePayload($message)], 201);
    }

    public function markRead(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        $this->authorizeParticipant($user, $conversation);
        $readAt = now();
        $messageIds = $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->pluck('id')
            ->all();

        if ($messageIds !== []) {
            $conversation->messages()
                ->whereIn('id', $messageIds)
                ->whereNull('delivered_at')
                ->update(['delivered_at' => $readAt]);
            $conversation->messages()
                ->whereIn('id', $messageIds)
                ->update(['read_at' => $readAt]);
            broadcast(new MessagesRead(
                $conversation->id,
                $user->id,
                $messageIds,
                $readAt->toISOString(),
            ));
        }

        return response()->json(['conversationId' => (string) $conversation->id, 'unreadCount' => 0]);
    }

    public function markDelivered(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        $this->authorizeParticipant($user, $conversation);
        $validated = $request->validate([
            'messageIds' => ['required', 'array', 'min:1', 'max:50'],
            'messageIds.*' => ['required', 'integer', 'distinct'],
        ]);
        $messages = $conversation->messages()
            ->whereIn('id', $validated['messageIds'])
            ->where('sender_id', '!=', $user->id)
            ->get(['id', 'delivered_at']);
        $undeliveredIds = $messages
            ->whereNull('delivered_at')
            ->pluck('id')
            ->all();
        $deliveredAt = now();

        if ($undeliveredIds !== []) {
            $conversation->messages()
                ->whereIn('id', $undeliveredIds)
                ->update(['delivered_at' => $deliveredAt]);
            broadcast(new MessagesDelivered(
                $conversation->id,
                $user->id,
                array_map(
                    fn ($id): array => [
                        'id' => (string) $id,
                        'deliveredAt' => $deliveredAt->toISOString(),
                    ],
                    $undeliveredIds,
                ),
            ));
        }

        return response()->json([
            'conversationId' => (string) $conversation->id,
            'messages' => $messages->map(fn ($message) => [
                'id' => (string) $message->id,
                'deliveredAt' => ($message->delivered_at ?? $deliveredAt)->toISOString(),
            ])->values(),
        ]);
    }

    private function conversationPayload(Conversation $conversation, User $user): array
    {
        return [
            'id' => (string) $conversation->id,
            'buyerId' => (string) $conversation->buyer_id,
            'sellerId' => (string) $conversation->seller_id,
            'productId' => (string) $conversation->product_id,
            'lastMessage' => $conversation->last_message ?? '',
            'lastMessageAt' => ($conversation->last_message_at ?? $conversation->created_at)->toISOString(),
            'unreadCount' => $conversation->unread_count
                ?? $conversation->messages()
                    ->whereNull('read_at')
                    ->where('sender_id', '!=', $user->id)
                    ->count(),
            'product' => $conversation->product ? [
                'id' => (string) $conversation->product->id,
                'title' => $conversation->product->title,
                'image' => MarketplaceImage::url($conversation->product->images[0] ?? null),
            ] : null,
            'otherUser' => $conversation->buyer_id === $user->id
                ? $this->userSummary($conversation->seller)
                : $this->userSummary($conversation->buyer),
        ];
    }

    private function messagePayload(Message $message): array
    {
        return [
            'id' => (string) $message->id,
            'conversationId' => (string) $message->conversation_id,
            'senderId' => (string) $message->sender_id,
            'content' => $message->content ?? '',
            'messageType' => $message->message_type,
            'imageUrl' => MarketplaceImage::url($message->image_url),
            'createdAt' => $message->created_at->toISOString(),
            'deliveredAt' => $message->delivered_at?->toISOString(),
            'readAt' => $message->read_at?->toISOString(),
        ];
    }

    private function userSummary(User $user): array
    {
        return [
            'id' => (string) $user->id,
            'name' => $user->name,
            'avatar' => MarketplaceImage::url($user->avatar),
            'city' => $user->city,
            'area' => $user->area,
            'rating' => $user->rating,
            'totalReviews' => $user->total_reviews,
        ];
    }

    private function authorizeParticipant(User $user, Conversation $conversation): void
    {
        abort_unless(
            $conversation->buyer_id === $user->id || $conversation->seller_id === $user->id,
            403,
        );
    }

    private function usersHaveBlockedEachOther(int $firstUserId, int $secondUserId): bool
    {
        return DB::table('user_blocks')
            ->where(fn ($query) => $query
                ->where('user_id', $firstUserId)
                ->where('blocked_user_id', $secondUserId))
            ->orWhere(fn ($query) => $query
                ->where('user_id', $secondUserId)
                ->where('blocked_user_id', $firstUserId))
            ->exists();
    }
}
