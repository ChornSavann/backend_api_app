<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE leave_requests MODIFY COLUMN leave_type ENUM('annual', 'sick', 'special', 'maternity', 'paternity', 'marriage', 'bereavement', 'unpaid', 'public_holiday') NOT NULL DEFAULT 'annual'");
        DB::statement("ALTER TABLE leave_balances MODIFY COLUMN leave_type ENUM('annual', 'sick', 'special', 'maternity', 'paternity', 'marriage', 'bereavement', 'unpaid') NOT NULL DEFAULT 'annual'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE leave_requests MODIFY COLUMN leave_type ENUM('annual', 'sick', 'special', 'unpaid') NOT NULL DEFAULT 'annual'");
        DB::statement("ALTER TABLE leave_balances MODIFY COLUMN leave_type ENUM('annual', 'sick', 'special', 'unpaid') NOT NULL DEFAULT 'annual'");
    }
};