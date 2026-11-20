<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'role',
        'profile_photo_path',
        'must_change_password',
        'initial_verification_completed',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'must_change_password' => false,
        'initial_verification_completed' => true,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'initial_verification_completed' => 'boolean',
        ];
    }

    public function emergencyRequests(): HasMany
    {
        return $this->hasMany(EmergencyRequest::class);
    }

    public function driverApplication(): HasOne
    {
        return $this->hasOne(DriverApplication::class);
    }

    public function ambulance(): HasOne
    {
        return $this->hasOne(Ambulance::class, 'driver_user_id');
    }

    public function driverProfileChangeRequests(): HasMany
    {
        return $this->hasMany(DriverProfileChangeRequest::class);
    }

    public function ambulanceBookings(): HasMany
    {
        return $this->hasMany(AmbulanceBooking::class, 'patient_user_id');
    }

    public function operatorAssignments(): HasMany
    {
        return $this->hasMany(AmbulanceAssignment::class, 'operator_id');
    }

    public function hasActiveTrip(): bool
    {
        $ambulance = $this->relationLoaded('ambulance') ? $this->ambulance : $this->ambulance()->first();
        if ($ambulance && $ambulance->hasActiveTrip()) {
            return true;
        }

        return $this->operatorAssignments()
            ->whereNull('released_at')
            ->whereHas('emergencyRequest', function ($query): void {
                $query->whereIn('status', ['accepted', 'en_route', 'arrived', 'transporting']);
            })
            ->exists();
    }
}
