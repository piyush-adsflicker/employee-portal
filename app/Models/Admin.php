<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $table = 'admins';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_type',
        'custom_role_name',
        'permissions',
        'department_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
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
}
