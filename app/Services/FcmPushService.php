<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;
use Throwable;

class FcmPushService
{
    public function send(User $user, string $title, string $body, array $data = []): void
    {
        $tokens = $user->deviceTokens()->pluck('token');
        if ($tokens->isEmpty()) {
            return;
        }

        if (blank(config('firebase.projects.app.credentials'))) {
            Log::warning('FCM push was not sent because Firebase credentials are not configured.', [
                'user_id' => $user->id,
            ]);

            return;
        }

        $messaging = app(Messaging::class);
        foreach ($tokens as $token) {
            $message = CloudMessage::withTarget('token', $token)
                ->withNotification(FcmNotification::create($title, $body))
                ->withData(collect($data)->map(fn ($value) => (string) $value)->all());

            try {
                $messaging->send($message);
            } catch (Throwable $exception) {
                Log::error('FCM push delivery failed.', [
                    'user_id' => $user->id,
                    'exception_class' => $exception::class,
                ]);
            }
        }
    }
}
