<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TravelRequest extends Model
{
    protected $fillable = [
        'employee_id',
        'purpose',
        'source',
        'destination',
        'departure_date',
        'return_date',
        'estimated_budget',
        'travel_mode',
        'project_reference',
        'additional_notes',
        'status',
        'admin_remark'
    ];
    protected function casts(): array
    {
        return ['departure_date' => 'date', 'return_date' => 'date'];
    }
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
    public function expenseClaims()
    {
        return $this->hasMany(ExpenseClaim::class);
    }
}
