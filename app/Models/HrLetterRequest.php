<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrLetterRequest extends Model
{
    protected $fillable = [
        'employee_id',
        'letter_type',
        'reason',
        'additional_notes',
        'status',
        'admin_remark',
        'document_path'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}