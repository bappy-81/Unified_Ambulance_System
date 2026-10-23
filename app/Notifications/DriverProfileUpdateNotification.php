<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class DriverProfileUpdateNotification extends Notification
{
    public function __construct(
        private readonly string $status,
        private readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'status' => $this->status,
            'message' => $this->message,
            'url' => route('profile.show'),
        ];
    }
}
