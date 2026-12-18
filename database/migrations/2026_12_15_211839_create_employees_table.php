<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->integer('emp_id')->unique();
            $table->unsignedBigInteger('user_id')->nullable()->comment('ភ្ជាប់ជាមួយ users.id បើមានគណនី Login');
            $table->string('emp_code', 30)->unique()->comment('ឧ. EMP-001');
            $table->string('full_name_en', 150);
            $table->string('full_name_kh', 150);
            $table->enum('gender', ['male', 'female', 'other'])->default('male');
            $table->date('dob')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('national_id', 50)->nullable();
            $table->text('address')->nullable();
            $table->string('photo', 255)->nullable();
            $table->unsignedInteger('dept_id')->nullable();
            $table->unsignedInteger('position_id')->nullable();
            $table->unsignedInteger('shift_id')->nullable();
            $table->date('join_date');
            $table->decimal('base_salary', 10, 2)->default(0.00);
            $table->enum('status', ['active', 'probation', 'suspended', 'resigned'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('dept_id')->references('dept_id')->on('departments')->onDelete('set null');
            $table->foreign('position_id')->references('position_id')->on('positions')->onDelete('set null');
            $table->foreign('shift_id')->references('shift_id')->on('shifts')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};