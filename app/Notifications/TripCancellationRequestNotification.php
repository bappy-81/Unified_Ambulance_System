<?php

namespace App\Notifications;

use App\Models\TripCancellationRequest;
use Illuminate\Notifications\Notification;

class TripCancellationRequestNotification extends Notification
{
    public function __construct(
        private readonly TripCancellationRequest $cancellationRequest,
        private readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $url = match ($notifiable->role) {
            'admin' => route('admin.cancellation-requests.show', $this->cancellationRequest),
            'driver' => $this->cancellationRequest->ambulance_booking_id
                ? route('driver.bookings.show', $this->cancellationRequest->ambulance_booking_id)
                : route('driver.dashboard'),
            default => $this->cancellationRequest->ambulance_booking_id
                ? route('bookings.show', $this->cancellationRequest->ambulance_booking_id)
                : route('emergency-requests.show', $this->cancellationRequest->emergency_request_id),
        };

        return [
            'trip_cancellation_request_id' => $this->cancellationRequest->id,
            'status' => $this->cancellationRequest->status,
            'message' => $this->message,
            'url' => $url,
        ];
    }
}
