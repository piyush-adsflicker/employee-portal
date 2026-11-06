<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseClaim extends Model
{
    protected $fillable = [
        'employee_id',
        'travel_request_id',
        'expense_date',
        'category',
        'amount',
        'currency',
        'description',
        'receipt_path',
        'status',
        'admin_remark',
        'payment_reference',
        'reimbursed_date'
    ];
    protected function casts(): array
    {
        return ['expense_date' => 'date', 'reimbursed_date' => 'date'];
    }
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
    public function travelRequest()
    {
        return $this->belongsTo(TravelRequest::class);
    }
}