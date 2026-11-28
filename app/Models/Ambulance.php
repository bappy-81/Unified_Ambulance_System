<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ambulance extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_user_id',
        'vehicle_number',
        'type',
        'primary_district_id',
        'primary_upazila_id',
        'status',
        'hospital_id',
        'latitude',
        'longitude',
        'location_updated_at',
        'is_active',
        'ambulance_photo_path',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'location_updated_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_user_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(AmbulanceBooking::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AmbulanceAssignment::class);
    }

    public function hasActiveTrip(): bool
    {
        if ($this->bookings()->whereIn('status', ['accepted', 'in_transit', 'en_route', 'arrived', 'transporting'])->exists()) {
            return true;
        }

        return $this->assignments()
            ->whereNull('released_at')
            ->whereHas('emergencyRequest', function ($query): void {
                $query->whereIn('status', ['accepted', 'en_route', 'arrived', 'transporting']);
            })
            ->exists();
    }
}
