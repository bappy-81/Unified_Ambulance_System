<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ambulance_bookings', function (Blueprint $table) {
            $table->string('contact_phone', 30)->nullable();
            $table->string('pickup_district', 120)->nullable();
            $table->string('pickup_upazila', 120)->nullable();
            $table->string('dropoff_address', 500)->nullable();
            $table->string('dropoff_district', 120)->nullable();
            $table->string('dropoff_upazila', 120)->nullable();
            $table->decimal('dropoff_latitude', 10, 7)->nullable();
            $table->decimal('dropoff_longitude', 10, 7)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ambulance_bookings', function (Blueprint $table) {
            $table->dropColumn([
                'contact_phone',
                'pickup_district',
                'pickup_upazila',
                'dropoff_address',
                'dropoff_district',
                'dropoff_upazila',
                'dropoff_latitude',
                'dropoff_longitude',
            ]);
        });
    }
};
