<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE approval_requests
            MODIFY status ENUM(
                'Pending',
                'Approved',
                'Rejected',
                'Returned for Correction'
            ) NOT NULL DEFAULT 'Pending'
        ");
    }

    public function down(): void
    {
        DB::statement("
            UPDATE approval_requests
            SET status = 'Rejected'
            WHERE status = 'Returned for Correction'
        ");

        DB::statement("
            ALTER TABLE approval_requests
            MODIFY status ENUM(
                'Pending',
                'Approved',
                'Rejected'
            ) NOT NULL DEFAULT 'Pending'
        ");
    }
};