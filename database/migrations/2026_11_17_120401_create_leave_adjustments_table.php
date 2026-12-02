<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Table for manual & global policy adjustments
        Schema::create('leave_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->enum('adjustment_type', ['Credit', 'Debit', 'Policy Sync', 'Initial Allocation']);
            $table->decimal('days', 5, 1);
            $table->decimal('previous_balance', 5, 1)->default(0);
            $table->decimal('new_balance', 5, 1)->default(0);
            $table->string('reason');
            $table->timestamps();
        });

        // 2. Add Half-Day & Attachment columns to leave_requests
        Schema::table('leave_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('leave_requests', 'duration_type')) {
                $table->string('duration_type', 30)->default('Full Day')->after('end_date'); // Full Day, First Half, Second Half
            }
            if (!Schema::hasColumn('leave_requests', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('reason');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_adjustments');

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn(['duration_type', 'attachment_path']);
        });
    }
};