<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->string('role_type')->default('Super Admin')->after('email');
            $table->string('custom_role_name')->nullable()->after('role_type');
            $table->json('permissions')->nullable()->after('custom_role_name');
            $table->foreignId('department_id')->nullable()->after('permissions')->constrained('departments')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('department_id');
        });
    }


    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn(['role_type', 'custom_role_name', 'permissions', 'department_id', 'is_active']);
        });
    }
};