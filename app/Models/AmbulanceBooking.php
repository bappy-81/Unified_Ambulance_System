<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class AmbulanceBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_user_id',
        'ambulance_id',
        'share_token',
        'contact_phone',
        'pickup_address',
        'pickup_district',
        'pickup_upazila',
        'pickup_latitude',
        'pickup_longitude',
        'dropoff_address',
        'dropoff_district',
        'dropoff_upazila',
        'dropoff_latitude',
        'dropoff_longitude',
        'emergency_type',
        'notes',
        'status',
        'responded_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (AmbulanceBooking $booking): void {
            if (empty($booking->share_token)) {
                $booking->share_token = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'pickup_latitude' => 'decimal:7',
            'pickup_longitude' => 'decimal:7',
            'dropoff_latitude' => 'decimal:7',
            'dropoff_longitude' => 'decimal:7',
            'responded_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_user_id');
    }

    public function ambulance(): BelongsTo
    {
        return $this->belongsTo(Ambulance::class);
    }

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(TripCancellationRequest::class);
    }

    public function latestCancellationRequest(): HasOne
    {
        return $this->hasOne(TripCancellationRequest::class)->latestOfMany();
    }
}
