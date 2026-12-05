<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_request_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('approval_request_id')
                ->constrained('approval_requests')
                ->cascadeOnDelete();

            $table->string('action', 100);

            $table->string('previous_status', 100)->nullable();

            $table->string('new_status', 100)->nullable();

            $table->foreignId('acted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            $table->json('changes')->nullable();

            $table->timestamps();

            $table->index(
                ['approval_request_id', 'created_at'],
                'approval_history_request_date_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_request_histories');
    }
};