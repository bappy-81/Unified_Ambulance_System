<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_applications', function (Blueprint $table) {
            $table->string('district_id', 20)->nullable();
            $table->string('upazila_id', 20)->nullable();
        });

        Schema::table('ambulances', function (Blueprint $table) {
            $table->string('primary_district_id', 20)->nullable();
            $table->string('primary_upazila_id', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ambulances', function (Blueprint $table) {
            $table->dropColumn(['primary_district_id', 'primary_upazila_id']);
        });

        Schema::table('driver_applications', function (Blueprint $table) {
            $table->dropColumn(['district_id', 'upazila_id']);
        });
    }
};
