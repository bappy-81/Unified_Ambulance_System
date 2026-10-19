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
        'profile_photo_path',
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
}
