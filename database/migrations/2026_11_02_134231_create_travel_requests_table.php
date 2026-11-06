<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('travel_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('purpose');
            $table->string('source');
            $table->string('destination');
            $table->date('departure_date');
            $table->date('return_date')->nullable();
            $table->decimal('estimated_budget', 10, 2)->nullable();
            $table->string('travel_mode');
            $table->string('project_reference')->nullable();
            $table->text('additional_notes')->nullable();
            $table->enum('status', ['Pending', 'Approved', 'Rejected', 'Changes Requested'])->default('Pending');
            $table->text('admin_remark')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travel_requests');
    }
};
