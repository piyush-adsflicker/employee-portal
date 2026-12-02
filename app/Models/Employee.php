<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Employee extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'emp_id',
        'emp_name',
        'email',
        'phone_number',
        'department_id',
        'designation_id',
        'shift_id',
        'joining_date',
        'employment_type',
        'salary_ctc',
        'skills',
        'previous_experience',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relation',
        'is_active',
        'exit_date',
        'profile_photo',
        'password',
        'pan_number',
        'aadhaar_number',
        'pf_uan',
        'bank_name',
        'bank_account_no',
        'bank_ifsc',
        'reporting_manager_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'exit_date' => 'date',
            'is_active' => 'boolean',
            'salary_ctc' => 'decimal:2',
            'password' => 'hashed',
        ];
    }

    // Master Relationships
    public function department()
    {
        return $this->belongsTo(Department::class);
    }
    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }
    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    // 360° CRM Relationships
    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
    public function documents()
    {
        return $this->hasMany(EmployeeDocument::class)->latest();
    }
    public function timelines()
    {
        return $this->hasMany(EmployeeTimeline::class)->orderBy('event_date', 'desc');
    }
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }
    public function leaveBalances()
    {
        return $this->hasMany(LeaveBalance::class);
    }
    public function educations()
    {
        return $this->hasMany(EmployeeEducation::class)->orderBy('end_year', 'desc');
    }
    public function experiences()
    {
        return $this->hasMany(EmployeeExperience::class)->orderBy('from_date', 'desc');
    }
    public function salaryStructure()
    {
        return $this->hasOne(SalaryStructure::class);
    }
    public function payslips()
    {
        return $this->hasMany(Payslip::class);
    }
    public function officeIps()
    {
        return $this->belongsToMany(OfficeIp::class, 'employee_office_ip', 'employee_id', 'office_ip_id')
            ->withTimestamps();
    }
    public function attendanceRegularizations()
    {
        return $this->hasMany(AttendanceRegularization::class);
    }

    /**
     * Direct Reporting Manager of this employee
     */
    public function reportingManager()
    {
        return $this->belongsTo(Employee::class, 'reporting_manager_id');
    }

    /**
     * Direct Team Members of this employee
     */
    public function teamMembers()
    {
        return $this->hasMany(Employee::class, 'reporting_manager_id');
    }

    /**
     * If this employee is an admin
     */
    public function adminAccount()
    {
        return $this->hasOne(Admin::class, 'employee_id');
    }

    /**
     * Single-level guard for whether this employee can have team members
     */
    public function canHaveTeamMembers(): bool
    {
        return is_null($this->reporting_manager_id);
    }

    /**
     * Single-level guard for whether this employee has team members
     */
    public function hasTeamMembers(): bool
    {
        return $this->teamMembers()->exists();
    }
}
