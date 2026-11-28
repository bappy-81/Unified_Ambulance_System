<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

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
        'dispatch_mode',
        'auto_dispatch_status',
        'current_candidate_driver_id',
        'dispatched_candidates',
        'candidate_expires_at',
        'share_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (EmergencyRequest $request): void {
            if (empty($request->share_token)) {
                $request->share_token = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'patient_count' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'dispatched_candidates' => 'array',
            'candidate_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currentCandidateDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_candidate_driver_id');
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

    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(TripCancellationRequest::class);
    }

    public function latestCancellationRequest(): HasOne
    {
        return $this->hasOne(TripCancellationRequest::class)->latestOfMany();
    }
}
