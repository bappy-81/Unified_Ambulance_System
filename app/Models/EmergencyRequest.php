<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmergencyRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'caller_name',
        'phone',
        'emergency_type',
        'patient_count',
        'pickup_address',
        'latitude',
        'longitude',
        'destination_hospital_id',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'patient_count' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function destinationHospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'destination_hospital_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AmbulanceAssignment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EmergencyRequestStatusHistory::class);
    }
}
