<?php

namespace App\Notifications;

use App\Models\EmergencyRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EmergencyStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly EmergencyRequest $emergencyRequest,
        private readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'emergency_request_id' => $this->emergencyRequest->id,
            'status' => $this->emergencyRequest->status,
            'message' => $this->message,
            'url' => route('emergency-requests.show', $this->emergencyRequest),
        ];
    }
}
