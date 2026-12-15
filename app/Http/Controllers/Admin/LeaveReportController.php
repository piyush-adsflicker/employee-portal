<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Employee;
use App\Models\LeaveAdjustment;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Payslip;
use App\Services\CsvExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveReportController extends Controller
{
    public function __construct(private CsvExportService $csvExport) {}

    public function dailyStatus(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $targetDate = $request->input('date', Carbon::today()->format('Y-m-d'));

        $leavesQuery = LeaveRequest::with(['employee.department', 'employee.designation', 'leaveType'])
            ->where('status', 'Approved')
            ->where('start_date', '<=', $targetDate)
            ->where('end_date', '>=', $targetDate);

        $admin->applyEmployeeScope($leavesQuery, 'employee_id');
        $leaves = $leavesQuery->get();

        if ($request->query('export') === 'csv') {
            return $this->csvExport->download(
                "daily_leave_status_{$targetDate}.csv",
                ['Date', 'Employee ID', 'Employee Name', 'Department', 'Designation', 'Leave Type', 'Duration Type', 'Start Date', 'End Date', 'Total Days', 'Reason'],
                $leaves->map(fn($leave) => [
                    $targetDate,
                    $leave->employee->emp_id ?? 'N/A',
                    $leave->employee->emp_name ?? 'N/A',
                    $leave->employee->department->dept_name ?? 'N/A',
                    $leave->employee->designation->designation_name ?? 'N/A',
                    $leave->leaveType->name ?? 'N/A',
                    $leave->duration_type ?? 'Full Day',
                    $leave->start_date->format('Y-m-d'),
                    $leave->end_date->format('Y-m-d'),
                    (float) $leave->days,
                    $leave->reason ?? '',
                ])
            );
        }

        return view('admin.reports.leaves.daily-status', compact('leaves', 'targetDate'));
    }

    public function typeSummary(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $leaveTypes = LeaveType::where('is_active', true)->get();
        $selectedTypeId = $request->input('leave_type_id', $leaveTypes->first()->id ?? null);

        $employees = collect();
        if ($selectedTypeId) {
            $empQuery = Employee::with(['department', 'designation', 'leaveBalances' => function ($q) use ($selectedTypeId) {
                $q->where('leave_type_id', $selectedTypeId);
            }])
                ->where('is_active', true)
                ->orderBy('emp_name');

            $admin->applyEmployeeScope($empQuery, 'id');
            $employees = $empQuery->get();
        }

        if ($request->query('export') === 'csv') {
            $selectedType = $leaveTypes->firstWhere('id', (int) $selectedTypeId);
            $typeName     = $selectedType->name ?? 'Leave';
            $defaultQuota = (float) ($selectedType->default_days ?? 0);

            return $this->csvExport->download(
                'leave_type_summary_' . strtolower(str_replace(' ', '_', $typeName)) . '_' . now()->format('Y-m-d') . '.csv',
                ['Employee ID', 'Employee Name', 'Department', 'Designation', 'Leave Type', 'Policy Annual Quota', 'Current Available Balance'],
                $employees->map(function ($emp) use ($typeName, $defaultQuota) {
                    $bal = $emp->leaveBalances->first();
                    return [
                        $emp->emp_id,
                        $emp->emp_name,
                        $emp->department->dept_name ?? 'N/A',
                        $emp->designation->designation_name ?? 'N/A',
                        $typeName,
                        $defaultQuota,
                        $bal ? (float) $bal->balance : 0,
                    ];
                })
            );
        }

        return view('admin.reports.leaves.type-summary', compact('leaveTypes', 'selectedTypeId', 'employees'));
    }

    public function employeeLedger(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $empQuery = Employee::where('is_active', true)->orderBy('emp_name');
        $admin->applyEmployeeScope($empQuery, 'id');
        $employees = $empQuery->get();

        $selectedEmpId = $request->input('employee_id');
        $ledger = collect();
        $selectedEmployee = null;

        if ($selectedEmpId) {
            if (!$admin->canAccessEmployee((int) $selectedEmpId)) {
                return redirect()
                    ->route('admin.reports.leaves.ledger')
                    ->with('error', 'Access Denied: This employee is not part of your reporting team.');
            }

            $selectedEmployee = Employee::find($selectedEmpId);

            $adjustments = LeaveAdjustment::with(['leaveType', 'admin'])
                ->where('employee_id', $selectedEmpId)
                ->get()
                ->map(function ($adj) {
                    return [
                        'date'        => $adj->created_at,
                        'type'        => 'Adjustment',
                        'leave_name'  => $adj->leaveType->name ?? 'N/A',
                        'action'      => $adj->adjustment_type,
                        'days'        => $adj->days,
                        'description' => $adj->reason,
                        'by'          => $adj->admin->name ?? 'System',
                    ];
                });

            $leaves = LeaveRequest::with('leaveType')
                ->where('employee_id', $selectedEmpId)
                ->where('status', 'Approved')
                ->get()
                ->map(function ($leave) {
                    return [
                        'date'        => $leave->updated_at,
                        'type'        => 'Leave Booking',
                        'leave_name'  => $leave->leaveType->name ?? 'N/A',
                        'action'      => 'Debit (Used)',
                        'days'        => $leave->days,
                        'description' => "From {$leave->start_date->format('M d')} to {$leave->end_date->format('M d')}. Reason: {$leave->reason}",
                        'by'          => 'Employee / System',
                    ];
                });

            $ledger = $adjustments->concat($leaves)->sortByDesc('date');

            if ($request->query('export') === 'csv' && $selectedEmployee) {
                return $this->csvExport->download(
                    "leave_ledger_{$selectedEmployee->emp_id}_" . now()->format('Y-m-d') . '.csv',
                    ['Date & Time', 'Employee ID', 'Employee Name', 'Entry Type', 'Leave Category', 'Action', 'Days', 'Description / Reason', 'Processed By'],
                    $ledger->map(fn($entry) => [
                        $entry['date'] ? Carbon::parse($entry['date'])->format('Y-m-d H:i') : '',
                        $selectedEmployee->emp_id,
                        $selectedEmployee->emp_name,
                        $entry['type'],
                        $entry['leave_name'],
                        $entry['action'],
                        (float) $entry['days'],
                        $entry['description'],
                        $entry['by'],
                    ])
                );
            }
        }

        return view('admin.reports.leaves.employee-ledger', compact('employees', 'selectedEmpId', 'selectedEmployee', 'ledger'));
    }

    public function lopDetails(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $month = (int) $request->input('month', Carbon::now()->subMonth()->month);
        $year  = (int) $request->input('year', Carbon::now()->subMonth()->year);

        $lopQuery = Payslip::with(['employee.department', 'employee.designation'])
            ->where('month', $month)
            ->where('year', $year)
            ->where('lop_days', '>', 0)
            ->orderBy('lop_days', 'desc');

        $admin->applyEmployeeScope($lopQuery, 'employee_id');
        $lopRecords = $lopQuery->get();

        if ($request->query('export') === 'csv') {
            $periodDate  = Carbon::createFromDate($year, $month, 1);
            $periodLabel = $periodDate->format('F Y');
            $periodSlug  = $periodDate->format('Y_m');

            return $this->csvExport->download(
                "loss_of_pay_{$periodSlug}.csv",
                ['Period', 'Employee ID', 'Employee Name', 'Department', 'Designation', 'Paid Days', 'LOP Days', 'Gross Earnings', 'Total Deductions', 'Net Pay'],
                $lopRecords->map(fn($rec) => [
                    $periodLabel,
                    $rec->employee->emp_id ?? 'N/A',
                    $rec->employee->emp_name ?? 'N/A',
                    $rec->employee->department->dept_name ?? 'N/A',
                    $rec->employee->designation->designation_name ?? 'N/A',
                    (float) $rec->paid_days,
                    (float) $rec->lop_days,
                    number_format((float) $rec->gross_earnings, 2, '.', ''),
                    number_format((float) $rec->total_deductions, 2, '.', ''),
                    number_format((float) $rec->net_pay, 2, '.', ''),
                ])
            );
        }

        $periodsQuery = Payslip::select('month', 'year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc');

        $admin->applyEmployeeScope($periodsQuery, 'employee_id');
        $generatedPeriods = $periodsQuery->get();

        return view('admin.reports.leaves.loss-of-pay', compact('lopRecords', 'month', 'year', 'generatedPeriods'));
    }
}