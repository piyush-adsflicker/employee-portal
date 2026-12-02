<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('admin_name');
            $table->string('admin_role');
            $table->string('action');      // e.g., Created, Updated, Deleted, Status Toggled
            $table->string('module');      // e.g., Employees, Payroll, Leave Management
            $table->text('description');   // Human-readable summary of what was done
            $table->json('payload')->nullable(); // Snapshot of submitted fields (passwords excluded)
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};