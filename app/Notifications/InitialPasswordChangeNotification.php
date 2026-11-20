<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class InitialPasswordChangeNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'status' => 'warning',
            'message' => 'Please change your initial password for security reasons.',
            'url' => route('profile.edit'),
        ];
    }
}
