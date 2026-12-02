<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->integer('month');
            $table->integer('year');

            // Attendance Summary
            $table->decimal('total_days', 5, 1);
            $table->decimal('paid_days', 5, 1);
            $table->decimal('lop_days', 5, 1); // Loss of Pay days

            // Financial Snapshots (Stored as JSON so past payslips don't change if CTC changes)
            $table->json('earnings');
            $table->json('deductions');

            // Totals
            $table->decimal('gross_earnings', 10, 2);
            $table->decimal('total_deductions', 10, 2);
            $table->decimal('net_pay', 10, 2);

            $table->enum('status', ['Generated', 'Paid'])->default('Generated');
            $table->timestamps();

            // An employee can only have one payslip per month/year
            $table->unique(['employee_id', 'month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payslips');
    }
};