<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryStructure extends Model
{
    protected $fillable = [
        'employee_id',
        'basic_pay',
        'hra',
        'conveyance',
        'medical_allowance',
        'special_allowance',
        'pf_deduction',
        'esi_deduction',
        'tax_deduction'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}