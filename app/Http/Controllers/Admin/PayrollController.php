<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\SalaryStructure;
use App\Models\EmployeeTimeline;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function structures()
    {
        // Fetch all active employees with their department, designation, and salary structure
        $employees = Employee::with(['department', 'designation', 'salaryStructure'])
            ->where('is_active', true)
            ->orderBy('emp_name')
            ->get();

        return view('admin.payroll.structures', compact('employees'));
    }

    public function updateStructure(Request $request, Employee $employee)
    {
        $request->validate([
            'basic_pay'         => 'required|numeric|min:0',
            'hra'               => 'required|numeric|min:0',
            'conveyance'        => 'required|numeric|min:0',
            'medical_allowance' => 'required|numeric|min:0',
            'special_allowance' => 'required|numeric|min:0',
            'pf_deduction'      => 'required|numeric|min:0',
            'esi_deduction'     => 'required|numeric|min:0',
            'tax_deduction'     => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $employee) {
            SalaryStructure::updateOrCreate(
                ['employee_id' => $employee->id],
                $request->only([
                    'basic_pay',
                    'hra',
                    'conveyance',
                    'medical_allowance',
                    'special_allowance',
                    'pf_deduction',
                    'esi_deduction',
                    'tax_deduction'
                ])
            );

            EmployeeTimeline::create([
                'employee_id' => $employee->id,
                'event_type'  => 'Appraisal',
                'title'       => 'Salary Structure Updated',
                'description' => 'Monthly compensation components and deductions were configured.',
                'event_date'  => now(),
            ]);
        });

        return back()->with('success', "Salary structure updated for {$employee->emp_name}.");
    }
}