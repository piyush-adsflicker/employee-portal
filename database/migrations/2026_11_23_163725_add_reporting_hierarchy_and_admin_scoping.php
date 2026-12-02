<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add Reporting Manager Hierarchy to employees table
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'reporting_manager_id')) {
                $table->foreignId('reporting_manager_id')
                    ->nullable()
                    ->after('designation_id')
                    ->constrained('employees')
                    ->nullOnDelete();
            }
        });

        // 2. Link admins table to employees table + add Data Access Scope
        Schema::table('admins', function (Blueprint $table) {
            if (!Schema::hasColumn('admins', 'employee_id')) {
                $table->foreignId('employee_id')
                    ->nullable()
                    ->unique()
                    ->after('id')
                    ->constrained('employees')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('admins', 'access_scope')) {
                // 'all' = Organization-Wide (Super Admin, HR, Finance)
                // 'team_only' = Only employees reporting under this admin's employee_id
                $table->enum('access_scope', ['all', 'team_only'])
                    ->default('all')
                    ->after('role_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            if (Schema::hasColumn('admins', 'employee_id')) {
                $table->dropForeign(['employee_id']);
                $table->dropColumn('employee_id');
            }
            if (Schema::hasColumn('admins', 'access_scope')) {
                $table->dropColumn('access_scope');
            }
        });

        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'reporting_manager_id')) {
                $table->dropForeign(['reporting_manager_id']);
                $table->dropColumn('reporting_manager_id');
            }
        });
    }
};