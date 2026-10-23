<?php

namespace App\Services;

use App\Models\AmbulanceBooking;
use App\Models\User;
use App\Notifications\AmbulanceBookingNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AmbulanceBookingNotifier
{
    public function send(User $recipient, AmbulanceBooking $booking, string $message): void
    {
        try {
            Notification::send($recipient, new AmbulanceBookingNotification($booking, $message));
        } catch (Throwable $exception) {
            Log::error('Ambulance booking notification could not be stored.', [
                'user_id' => $recipient->id,
                'booking_id' => $booking->id,
                'status' => $booking->status,
                'exception' => $exception,
            ]);
        }
    }
}
