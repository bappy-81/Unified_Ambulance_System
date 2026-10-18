<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_profile_change_requests', function (Blueprint $table) {
            $table->string('previous_ambulance_status', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('driver_profile_change_requests', function (Blueprint $table) {
            $table->dropColumn('previous_ambulance_status');
        });
    }
};
