<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripCancellationRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'ambulance_booking_id',
        'emergency_request_id',
        'driver_user_id',
        'patient_user_id',
        'ambulance_id',
        'reason',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(AmbulanceBooking::class, 'ambulance_booking_id');
    }

    public function emergencyRequest(): BelongsTo
    {
        return $this->belongsTo(EmergencyRequest::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_user_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_user_id');
    }

    public function ambulance(): BelongsTo
    {
        return $this->belongsTo(Ambulance::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isBookingTrip(): bool
    {
        return $this->ambulance_booking_id !== null;
    }

    public function tripReference(): string
    {
        if ($this->ambulance_booking_id !== null) {
            return 'Booking #'.$this->ambulance_booking_id;
        }

        return 'Emergency #'.$this->emergency_request_id;
    }

    public function resolvedPatientPhone(): ?string
    {
        if ($this->booking) {
            return $this->booking->contact_phone ?: $this->patient?->phone;
        }

        if ($this->emergencyRequest) {
            return $this->emergencyRequest->phone ?: $this->patient?->phone;
        }

        return $this->patient?->phone;
    }
}
