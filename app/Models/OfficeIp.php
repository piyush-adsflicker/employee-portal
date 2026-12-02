<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfficeIp extends Model
{
    protected $fillable = [
        'office_name',
        'ip_address',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'employee_office_ip', 'office_ip_id', 'employee_id')
            ->withTimestamps();
    }
}