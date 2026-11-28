<?php

namespace App\Services;

use App\Models\TripCancellationRequest;
use App\Models\User;
use App\Notifications\TripCancellationRequestNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class TripCancellationNotifier
{
    public function send(User|Collection $recipients, TripCancellationRequest $cancellationRequest, string $message): void
    {
        $recipientCollection = $recipients instanceof User ? collect([$recipients]) : $recipients;
        if ($recipientCollection->isEmpty()) {
            return;
        }

        try {
            Notification::send(
                $recipientCollection,
                new TripCancellationRequestNotification($cancellationRequest, $message)
            );
        } catch (Throwable $exception) {
            Log::error('Trip cancellation notification could not be stored.', [
                'cancellation_request_id' => $cancellationRequest->id,
                'status' => $cancellationRequest->status,
                'exception' => $exception,
            ]);
        }
    }
}
