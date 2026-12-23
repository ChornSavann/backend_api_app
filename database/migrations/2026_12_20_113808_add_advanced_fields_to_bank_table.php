<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank', function (Blueprint $table) {
            // 1. Account Identity
            $table->string('account_name')->nullable()->after('name');
            $table->enum('currency', ['USD', 'KHR', 'BOTH'])->default('USD')->after('account_number');
            $table->enum('payment_type', ['khqr', 'transfer', 'ewallet', 'card'])
                ->default('khqr')
                ->after('currency');
            $table->string('logo')->nullable()->after('payment_type');

            // 2. KHQR & Bakong Settings
            $table->string('bakong_id')->nullable()->after('logo');
            $table->string('qr_image')->nullable()->after('bakong_id');

            // 3. POS & Receipt Checkout Rules
            $table->unsignedBigInteger('branch_id')->nullable()->after('branch');
            $table->boolean('is_default')->default(false)->after('status');
            $table->boolean('show_on_pos')->default(true)->after('is_default');
            $table->boolean('show_on_receipt')->default(true)->after('show_on_pos');
            $table->unsignedInteger('sort_order')->default(0)->after('show_on_receipt');

            // 4. Finance & Tracking
            $table->boolean('require_reference')->default(false)->after('sort_order');
            $table->softDeletes();

            // Index សម្រាប់ query លឿនពេល Checkout
            $table->index(['status', 'show_on_pos', 'sort_order']);
            $table->index('branch_id');

            // Foreign Key ភ្ជាប់ទៅតារាង stores (បើតារាងអ្នកឈ្មោះផ្សេង ឧ. `store` សូមប្តូរត្រង់ on('stores'))
            $table->foreign('branch_id')
                ->references('id')
                ->on('stores')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bank', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropIndex(['status', 'show_on_pos', 'sort_order']);
            $table->dropIndex(['branch_id']);

            $table->dropColumn([
                'account_name',
                'currency',
                'payment_type',
                'logo',
                'bakong_id',
                'qr_image',
                'branch_id',
                'is_default',
                'show_on_pos',
                'show_on_receipt',
                'sort_order',
                'require_reference',
                'deleted_at',
            ]);
        });
    }
};