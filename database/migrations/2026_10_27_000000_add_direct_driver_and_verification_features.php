<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false);
            $table->boolean('initial_verification_completed')->default(true);
        });

        Schema::table('ambulances', function (Blueprint $table) {
            $table->string('ambulance_photo_path')->nullable();
        });

        Schema::table('driver_applications', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->change();
            $table->string('address', 500)->nullable()->change();
            $table->string('profile_photo_path')->nullable()->change();
            $table->string('driving_license_photo_path')->nullable()->change();
            $table->string('nid_photo_path')->nullable()->change();
            $table->string('ambulance_photo_path')->nullable()->change();
            $table->string('ambulance_license_photo_path')->nullable()->change();
        });

        Schema::table('driver_profile_change_requests', function (Blueprint $table) {
            $table->boolean('is_first_time')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('driver_profile_change_requests', function (Blueprint $table) {
            $table->dropColumn('is_first_time');
        });

        Schema::table('ambulances', function (Blueprint $table) {
            $table->dropColumn('ambulance_photo_path');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['must_change_password', 'initial_verification_completed']);
        });
    }
};
