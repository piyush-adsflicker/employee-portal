<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $table = 'admins';

    protected $fillable = [
        'employee_id',
        'name',
        'email',
        'password',
        'role_type',
        'access_scope',
        'company_name',
        'company_logo',
        'custom_role_name',
        'permissions',
        'department_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role_type === 'Super Admin';
    }

    public function hasPermission(string $moduleKey): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return is_array($this->permissions) && in_array($moduleKey, $this->permissions);
    }

    /**
     * Employee Id linked to this admin
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Super Admin will have access_scope = 'full'
     * Team Manager will have access_scope = 'team_only'
     */
    public function isTeamScoped(): bool
    {
        if ($this->role_type === 'Super Admin') {
            return false;
        }

        return $this->access_scope === 'team_only';
    }

    /**
     * Single-Level Team IDs:
     * - null  => Full company access (Super Admin / HR)
     * - array => Id of the employees under this manager
     */
    public function getAccessibleEmployeeIds(): ?array
    {
        if (!$this->isTeamScoped()) {
            return null;
        }

        if (!$this->employee_id) {
            return [];
        }

        return Employee::where('reporting_manager_id', $this->employee_id)
            ->pluck('id')
            ->toArray();
    }

    /**
     * To apply employee scope to a query.
     * Example: $admin->applyEmployeeScope($query);
     */
    public function applyEmployeeScope($query, string $column = 'employee_id')
    {
        $accessibleIds = $this->getAccessibleEmployeeIds();

        if ($accessibleIds !== null) {
            $query->whereIn($column, $accessibleIds);
        }

        return $query;
    }

    /**
     * Single employee record.
     */
    public function canAccessEmployee(int $employeeId): bool
    {
        $accessibleIds = $this->getAccessibleEmployeeIds();

        if ($accessibleIds === null) {
            return true;
        }

        return in_array($employeeId, $accessibleIds, true);
    }

    /**
     * Self-Approval Guard:
     * HR/Manager can't approve their own request.
     */
    public function isSelfEmployee(int $employeeId): bool
    {
        if ($this->role_type === 'Super Admin') {
            return false;
        }

        return !is_null($this->employee_id) && (int) $this->employee_id === $employeeId;
    }
}
