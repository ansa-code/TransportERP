<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    /**
     * Allow Planned Assignments and Trips without
     * an initially assigned driver or vehicle.
     */
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->change();
            $table->foreignId('driver_id')->nullable()->change();
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->change();
            $table->foreignId('driver_id')->nullable()->change();
        });
    }

    /**
     * Restore NOT NULL constraints safely.
     */
    public function down(): void
    {
        if (
            DB::table('assignments')
                ->whereNull('vehicle_id')
                ->orWhereNull('driver_id')
                ->exists()
        ) {
            throw new RuntimeException(
                'Cannot rollback: Assignments contain NULL driver_id or vehicle_id values.'
            );
        }

        if (
            DB::table('trips')
                ->whereNull('vehicle_id')
                ->orWhereNull('driver_id')
                ->exists()
        ) {
            throw new RuntimeException(
                'Cannot rollback: Trips contain NULL driver_id or vehicle_id values.'
            );
        }

        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable(false)->change();
            $table->foreignId('driver_id')->nullable(false)->change();
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable(false)->change();
            $table->foreignId('driver_id')->nullable(false)->change();
        });
    }
};