<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveAdjustment extends Model
{
    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'admin_id',
        'adjustment_type',
        'days',
        'previous_balance',
        'new_balance',
        'reason',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
