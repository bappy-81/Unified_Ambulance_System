<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ambulance_assignments')) {
            Schema::create('ambulance_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('emergency_request_id')->constrained()->restrictOnDelete();
                $table->foreignId('ambulance_id')->constrained()->restrictOnDelete();
                $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
                $table->timestamp('assigned_at');
                $table->timestamp('released_at')->nullable()->index();
                $table->timestamps();

                $table->index(['emergency_request_id', 'released_at']);
                $table->index(['ambulance_id', 'released_at']);
                $table->index(['operator_id', 'assigned_at']);
            });
        }

        if (! Schema::hasTable('emergency_request_status_histories')) {
            Schema::create('emergency_request_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('emergency_request_id');
                $table->foreignId('ambulance_assignment_id')->nullable();
                $table->foreignId('user_id');
                $table->string('from_status', 20)->nullable();
                $table->string('to_status', 20);
                $table->timestamps();

                $table->foreign('emergency_request_id', 'er_status_request_fk')
                    ->references('id')
                    ->on('emergency_requests')
                    ->restrictOnDelete();
                $table->foreign('ambulance_assignment_id', 'er_status_assignment_fk')
                    ->references('id')
                    ->on('ambulance_assignments')
                    ->nullOnDelete();
                $table->foreign('user_id', 'er_status_user_fk')
                    ->references('id')
                    ->on('users')
                    ->restrictOnDelete();
                $table->index(
                    ['emergency_request_id', 'created_at'],
                    'er_status_request_created_idx'
                );
            });
        }

        $foreignKeyColumns = collect(Schema::getForeignKeys('emergency_request_status_histories'))
            ->pluck('columns')
            ->flatten()
            ->all();

        Schema::table('emergency_request_status_histories', function (Blueprint $table) use ($foreignKeyColumns): void {
            if (! in_array('emergency_request_id', $foreignKeyColumns, true)) {
                $table->foreign('emergency_request_id', 'er_status_request_fk')
                    ->references('id')
                    ->on('emergency_requests')
                    ->restrictOnDelete();
            }

            if (! in_array('ambulance_assignment_id', $foreignKeyColumns, true)) {
                $table->foreign('ambulance_assignment_id', 'er_status_assignment_fk')
                    ->references('id')
                    ->on('ambulance_assignments')
                    ->nullOnDelete();
            }

            if (! in_array('user_id', $foreignKeyColumns, true)) {
                $table->foreign('user_id', 'er_status_user_fk')
                    ->references('id')
                    ->on('users')
                    ->restrictOnDelete();
            }
        });

        $hasRequestHistoryIndex = collect(Schema::getIndexes('emergency_request_status_histories'))
            ->contains(fn (array $index): bool => $index['name'] === 'er_status_request_created_idx');

        if (! $hasRequestHistoryIndex) {
            Schema::table('emergency_request_status_histories', function (Blueprint $table): void {
                $table->index(
                    ['emergency_request_id', 'created_at'],
                    'er_status_request_created_idx'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_request_status_histories');
        Schema::dropIfExists('ambulance_assignments');
    }
};
