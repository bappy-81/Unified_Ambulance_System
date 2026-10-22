<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmbulanceBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_user_id',
        'ambulance_id',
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
}
