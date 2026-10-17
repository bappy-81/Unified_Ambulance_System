<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email')->index();
            $table->string('password');
            $table->string('phone', 30);
            $table->string('address', 500);
            $table->string('profile_photo_path');
            $table->string('driving_license_photo_path');
            $table->string('nid_photo_path');
            $table->string('ambulance_photo_path');
            $table->string('ambulance_license_photo_path');
            $table->string('vehicle_number', 50);
            $table->string('vehicle_type', 50);
            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_applications');
    }
};
