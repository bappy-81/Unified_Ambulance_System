<?php

namespace App\Notifications;

use App\Models\AmbulanceBooking;
use Illuminate\Notifications\Notification;

class AmbulanceBookingNotification extends Notification
{
    public function __construct(
        private readonly AmbulanceBooking $booking,
        private readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $isDriver = $notifiable->role === 'driver';

        return [
            'booking_id' => $this->booking->id,
            'status' => $this->booking->status,
            'message' => $this->message,
            'url' => $isDriver
                ? route('driver.bookings.show', $this->booking)
                : route('bookings.show', $this->booking),
        ];
    }
}
