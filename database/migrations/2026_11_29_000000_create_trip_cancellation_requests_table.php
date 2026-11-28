<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_cancellation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ambulance_booking_id')
                ->nullable()
                ->constrained('ambulance_bookings')
                ->cascadeOnDelete();
            $table->foreignId('emergency_request_id')
                ->nullable()
                ->constrained('emergency_requests')
                ->cascadeOnDelete();
            $table->foreignId('driver_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('patient_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('ambulance_id')
                ->constrained('ambulances')
                ->cascadeOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_cancellation_requests');
    }
};
