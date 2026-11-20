<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ambulance_bookings', function (Blueprint $table) {
            $table->string('share_token', 64)->nullable()->unique();
        });

        Schema::table('emergency_requests', function (Blueprint $table) {
            $table->string('share_token', 64)->nullable()->unique();
        });

        // Backfill existing records with unique tokens
        foreach (DB::table('ambulance_bookings')->whereNull('share_token')->cursor() as $booking) {
            DB::table('ambulance_bookings')->where('id', $booking->id)->update([
                'share_token' => (string) Str::uuid(),
            ]);
        }

        foreach (DB::table('emergency_requests')->whereNull('share_token')->cursor() as $request) {
            DB::table('emergency_requests')->where('id', $request->id)->update([
                'share_token' => (string) Str::uuid(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('ambulance_bookings', function (Blueprint $table) {
            $table->dropColumn('share_token');
        });

        Schema::table('emergency_requests', function (Blueprint $table) {
            $table->dropColumn('share_token');
        });
    }
};
