<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_profile_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('profile_photo_path')->nullable();
            $table->string('driving_license_photo_path')->nullable();
            $table->string('nid_photo_path')->nullable();
            $table->string('ambulance_photo_path')->nullable();
            $table->string('ambulance_license_photo_path')->nullable();
            $table->string('vehicle_number', 50)->nullable();
            $table->string('vehicle_type', 50)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_profile_change_requests');
    }
};
