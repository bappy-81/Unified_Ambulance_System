<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverProfileChangeRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'profile_photo_path',
        'driving_license_photo_path',
        'nid_photo_path',
        'ambulance_photo_path',
        'ambulance_license_photo_path',
        'vehicle_number',
        'vehicle_type',
        'previous_ambulance_status',
        'is_first_time',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'is_first_time' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
