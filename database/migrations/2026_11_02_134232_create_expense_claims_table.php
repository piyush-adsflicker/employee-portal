<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('travel_request_id')->nullable()->constrained('travel_requests')->nullOnDelete();
            $table->date('expense_date');
            $table->string('category'); // Meals, Transport, Accommodation, etc.
            $table->decimal('amount', 10, 2);
            $table->string('currency')->default('INR');
            $table->text('description');
            $table->string('receipt_path')->nullable(); // Uploaded invoice/receipt
            $table->enum('status', ['Pending', 'Approved', 'Reimbursed', 'Rejected', 'Needs Correction'])->default('Pending');
            $table->text('admin_remark')->nullable();
            $table->string('payment_reference')->nullable();
            $table->date('reimbursed_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_claims');
    }
};