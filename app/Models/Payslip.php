<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payslip extends Model
{
    protected $fillable = [
        'employee_id',
        'month',
        'year',
        'total_days',
        'paid_days',
        'lop_days',
        'earnings',
        'deductions',
        'gross_earnings',
        'total_deductions',
        'net_pay',
        'status'
    ];

    protected function casts(): array
    {
        return [
            'earnings' => 'array',
            'deductions' => 'array',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}