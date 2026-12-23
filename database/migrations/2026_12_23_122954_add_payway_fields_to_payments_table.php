<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('transaction_id')->nullable()->unique()->after('order_id');
            $table->string('bank_ref')->nullable()->after('transaction_id');
            $table->string('currency', 10)->default('USD')->after('amount');
            $table->json('raw_response')->nullable()->after('status');
            $table->timestamp('paid_at')->nullable()->after('raw_response');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'transaction_id',
                'bank_ref',
                'currency',
                'raw_response',
                'paid_at',
            ]);
        });
    }
};