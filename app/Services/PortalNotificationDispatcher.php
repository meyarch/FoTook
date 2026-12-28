<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Support\Facades\Log;
use Throwable;

class PortalNotificationDispatcher
{
    public function sendAfterResponse(User $user, PortalNotification $notification): void
    {
        dispatch(function () use ($user, $notification): void {
            try {
                $user->notify($notification);
            } catch (Throwable $exception) {
                Log::error('Portal notification delivery failed.', [
                    'user_id' => $user->getKey(),
                    'notification' => $notification->title,
                    'exception' => $exception->getMessage(),
                ]);
            }
        })->afterResponse();
    }
}
