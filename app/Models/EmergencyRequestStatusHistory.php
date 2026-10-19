<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmergencyRequestStatusHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'emergency_request_id',
        'ambulance_assignment_id',
        'user_id',
        'from_status',
        'to_status',
    ];

    public function emergencyRequest(): BelongsTo
    {
        return $this->belongsTo(EmergencyRequest::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(AmbulanceAssignment::class, 'ambulance_assignment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
