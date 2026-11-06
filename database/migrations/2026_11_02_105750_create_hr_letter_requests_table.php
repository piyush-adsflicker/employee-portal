<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_letter_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('letter_type');
            $table->text('reason');
            $table->text('additional_notes')->nullable();
            $table->enum('status', ['Pending', 'In Progress', 'Completed', 'Rejected', 'Cancelled'])->default('Pending');
            $table->text('admin_remark')->nullable();
            $table->string('document_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_letter_requests');
    }
};
