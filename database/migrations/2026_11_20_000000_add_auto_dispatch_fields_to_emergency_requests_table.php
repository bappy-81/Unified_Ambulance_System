<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_requests', function (Blueprint $table) {
            $table->enum('dispatch_mode', ['manual', 'auto_sos'])->default('manual');
            $table->enum('auto_dispatch_status', ['idle', 'searching', 'matched', 'timed_out'])->default('idle');
            $table->foreignId('current_candidate_driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('dispatched_candidates')->nullable();
            $table->timestamp('candidate_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('emergency_requests', function (Blueprint $table) {
            $table->dropForeign(['current_candidate_driver_id']);
            $table->dropColumn([
                'dispatch_mode',
                'auto_dispatch_status',
                'current_candidate_driver_id',
                'dispatched_candidates',
                'candidate_expires_at',
            ]);
        });
    }
};
