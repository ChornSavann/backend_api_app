<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->text('currend_address')->nullable()->after('address');
            $table->enum('marital_status', ['single', 'married', 'divorced', 'widowed'])
                ->default('single')
                ->nullable()
                ->after('gender');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['currend_address', 'marital_status']);
        });
    }
};