<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->timestamp('delivered_at')->nullable();
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->timestamp('delivered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('delivered_at');
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn('delivered_at');
        });
    }
};