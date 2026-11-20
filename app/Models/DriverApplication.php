<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'password',
        'phone',
        'address',
        'profile_photo_path',
        'driving_license_photo_path',
        'nid_photo_path',
        'ambulance_photo_path',
        'ambulance_license_photo_path',
        'vehicle_number',
        'vehicle_type',
        'district_id',
        'upazila_id',
        'status',
        'admin_notes',
        'reviewed_at',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
