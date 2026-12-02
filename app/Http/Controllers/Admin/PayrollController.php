<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Employee;
use App\Models\SalaryStructure;
use App\Models\Payslip;
use App\Models\EmployeeTimeline;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PayrollController extends Controller
{
    public function structures()
    {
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

    public function payslips(Request $request)
    {
        $generatedPeriods = Payslip::select('month', 'year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        $lastMonthDate = Carbon::now()->subMonth();

        if ($request->filled('month') && $request->filled('year')) {
            $month = (int) $request->input('month');
            $year  = (int) $request->input('year');
        } else {
            $hasLastMonth = $generatedPeriods->contains(function ($p) use ($lastMonthDate) {
                return (int) $p->month === (int) $lastMonthDate->month && (int) $p->year === (int) $lastMonthDate->year;
            });

            if ($hasLastMonth || $generatedPeriods->isEmpty()) {
                $month = (int) $lastMonthDate->month;
                $year  = (int) $lastMonthDate->year;
            } else {
                $latest = $generatedPeriods->first();
                $month  = (int) $latest->month;
                $year   = (int) $latest->year;
            }
        }

        $payslips = Payslip::with(['employee.department', 'employee.designation'])
            ->where('month', $month)
            ->where('year', $year)
            ->get();

        // Check how many active employees have a configured salary structure
        $eligibleEmployeeCount = Employee::where('is_active', true)->whereHas('salaryStructure')->count();

        // Find months in current year where all eligible employees already have payslips generated
        $fullyGeneratedMonths = [];
        if ($eligibleEmployeeCount > 0) {
            $fullyGeneratedMonths = Payslip::select('month', DB::raw('count(*) as total'))
                ->where('year', (int) date('Y'))
                ->groupBy('month')
                ->having('total', '>=', $eligibleEmployeeCount)
                ->pluck('month')
                ->map(fn($m) => (int) $m)
                ->toArray();
        }

        $superAdmin = Admin::where('role_type', 'Super Admin')
            ->where(function ($q) {
                $q->whereNotNull('company_name')->orWhereNotNull('company_logo');
            })->first() ?? Admin::where('role_type', 'Super Admin')->first();

        return view('admin.payroll.payslips', compact(
            'payslips',
            'month',
            'year',
            'generatedPeriods',
            'fullyGeneratedMonths',
            'superAdmin'
        ));
    }

    public function generatePayslips(Request $request, PayrollService $payrollService)
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year'  => 'required|integer|min:2000',
        ]);

        $reqMonth  = (int) $request->month;
        $reqYear   = (int) $request->year;
        $monthName = Carbon::create()->month($reqMonth)->format('F');

        // Security Check: Prevent generating payroll for current or future months
        $currentYear  = (int) date('Y');
        $currentMonth = (int) date('n');

        if ($reqYear > $currentYear || ($reqYear === $currentYear && $reqMonth >= $currentMonth)) {
            return back()->with('error', 'Action Denied: You can only generate payslips for completed past months.');
        }

        $result = $payrollService->generateMonthlyPayroll($reqMonth, $reqYear);

        // Case 1: New payslips were actually generated
        if ($result['count'] > 0) {
            $msg = "Successfully generated {$result['count']} payslip(s) for {$monthName} {$reqYear}.";
            return redirect()->route('admin.payroll.payslips', ['month' => $reqMonth, 'year' => $reqYear])->with('success', $msg);
        }

        // Case 2: Payslips for this month were ALREADY generated -> Show Error Alert!
        if ($result['already_generated'] > 0) {
            return redirect()->route('admin.payroll.payslips', ['month' => $reqMonth, 'year' => $reqYear])
                ->with('error', "Action Denied: Payslips for {$monthName} {$reqYear} have already been generated!");
        }

        // Case 3: No employees have salary structures configured
        return back()->with('error', 'No payslips generated. Please configure employee Salary Structures first.');
    }
}
