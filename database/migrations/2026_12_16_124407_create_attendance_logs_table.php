<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id('log_id');
            $table->unsignedBigInteger('emp_id');
            $table->date('work_date');
            $table->dateTime('check_in')->nullable();
            $table->dateTime('check_out')->nullable();
            $table->decimal('work_hours', 5, 2)->default(0);
            $table->integer('late_minutes')->default(0);
            $table->integer('early_leave_minutes')->default(0);
            $table->enum('status', ['present', 'late', 'absent', 'leave', 'half_day'])->default('present');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            // Foreign Key ភ្ជាប់ទៅ table employees
            $table->foreign('emp_id')->references('emp_id')->on('employees')->onDelete('cascade');

            // ការពារកុំឱ្យបុគ្គលិកម្នាក់មាន Record ស្ទួនក្នុងថ្ងៃតែមួយ
            $table->unique(['emp_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_logs');
    }
};