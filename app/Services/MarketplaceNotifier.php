<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\MarketplaceNotification;

class MarketplaceNotifier
{
    public function __construct(private readonly FcmPushService $pushService) {}

    public function notify(
        User $user,
        string $title,
        string $description,
        string $type,
        array $metadata = [],
    ): void {
        $user->notify(new MarketplaceNotification($title, $description, $type, $metadata));
        $this->pushService->send($user, $title, $description, [
            'type' => $type,
            ...$metadata,
        ]);
    }
}
