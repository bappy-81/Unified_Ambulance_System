<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLES = [
        'ambulances' => 'type',
        'driver_applications' => 'vehicle_type',
        'driver_profile_change_requests' => 'vehicle_type',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table => $column) {
            DB::table($table)->whereIn($column, ['Basic', 'Basic Life Support'])
                ->update([$column => 'Basic Life Support (BLS)']);
            DB::table($table)->whereIn($column, ['Advanced', 'Advanced Life Support'])
                ->update([$column => 'Advanced Life Support (ALS)']);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table => $column) {
            DB::table($table)->where($column, 'Basic Life Support (BLS)')
                ->update([$column => 'Basic']);
            DB::table($table)->where($column, 'Advanced Life Support (ALS)')
                ->update([$column => 'Advanced']);
        }
    }
};
