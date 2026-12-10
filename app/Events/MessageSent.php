<?php

namespace App\Events;

use App\Models\Message;
use App\Support\MarketplaceImage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Message $message) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversation.'.$this->message->conversation_id)];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'message' => [
                'id' => (string) $this->message->id,
                'conversationId' => (string) $this->message->conversation_id,
                'senderId' => (string) $this->message->sender_id,
                'content' => $this->message->content ?? '',
                'messageType' => $this->message->message_type,
                'imageUrl' => MarketplaceImage::url($this->message->image_url),
                'createdAt' => $this->message->created_at->toISOString(),
                'deliveredAt' => $this->message->delivered_at?->toISOString(),
                'readAt' => $this->message->read_at?->toISOString(),
            ],
        ];
    }
}
