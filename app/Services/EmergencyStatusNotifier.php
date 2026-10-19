<?php

namespace App\Services;

use App\Models\EmergencyRequest;
use App\Models\User;
use App\Notifications\EmergencyStatusNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class EmergencyStatusNotifier
{
    public function send(User $recipient, EmergencyRequest $emergencyRequest, string $message): void
    {
        try {
            Notification::send(
                $recipient,
                new EmergencyStatusNotification($emergencyRequest, $message),
            );
        } catch (Throwable $exception) {
            Log::error('Emergency status notification could not be stored.', [
                'user_id' => $recipient->id,
                'emergency_request_id' => $emergencyRequest->id,
                'status' => $emergencyRequest->status,
                'exception' => $exception,
            ]);
        }
    }
}
