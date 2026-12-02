<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceRegularization extends Model
{
    protected $table = 'attendance_regularizations';

    protected $fillable = [
        'employee_id',
        'attendance_date',
        'request_type',
        'original_check_in',
        'original_check_out',
        'requested_check_in',
        'requested_check_out',
        'reason',
        'status',
        'reviewed_by',
        'admin_remark',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date'     => 'date',
            'original_check_in'   => 'datetime',
            'original_check_out'  => 'datetime',
            'requested_check_in'  => 'datetime',
            'requested_check_out' => 'datetime',
            'reviewed_at'         => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }
}