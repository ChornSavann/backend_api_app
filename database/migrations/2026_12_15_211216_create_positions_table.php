<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('positions', function (Blueprint $table) {
            $table->increments('position_id');
            $table->string('title', 100);
            $table->unsignedInteger('dept_id');
            $table->decimal('min_salary', 10, 2)->default(0.00);
            $table->decimal('max_salary', 10, 2)->default(0.00);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('dept_id')
                ->references('dept_id')
                ->on('departments')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('positions');
    }
};