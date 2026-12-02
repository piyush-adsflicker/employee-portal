<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_ips', function (Blueprint $table) {
            $table->id();
            $table->string('office_name'); // e.g., "Head Office - WiFi 1", "Branch 2"
            $table->string('ip_address', 45)->unique();
            $table->string('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_office_ip', function (Blueprint $table) {
            $table->id();
            $table->foreignId('office_ip_id')->constrained('office_ips')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['office_ip_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_office_ip');
        Schema::dropIfExists('office_ips');
    }
};