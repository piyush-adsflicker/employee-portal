<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Employee;
use App\Models\LeaveAdjustment;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Payslip;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveReportController extends Controller
{
    public function dailyStatus(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $targetDate = $request->input('date', Carbon::today()->format('Y-m-d'));

        $leavesQuery = LeaveRequest::with(['employee.department', 'leaveType'])
            ->where('status', 'Approved')
            ->where('start_date', '<=', $targetDate)
            ->where('end_date', '>=', $targetDate);

        $admin->applyEmployeeScope($leavesQuery, 'employee_id');
        $leaves = $leavesQuery->get();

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
            $empQuery = Employee::with(['department', 'leaveBalances' => function ($q) use ($selectedTypeId) {
                $q->where('leave_type_id', $selectedTypeId);
            }])
                ->where('is_active', true)
                ->orderBy('emp_name');

            $admin->applyEmployeeScope($empQuery, 'id');
            $employees = $empQuery->get();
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
        }

        return view('admin.reports.leaves.employee-ledger', compact('employees', 'selectedEmpId', 'selectedEmployee', 'ledger'));
    }

    public function lopDetails(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $month = $request->input('month', Carbon::now()->subMonth()->month);
        $year = $request->input('year', Carbon::now()->subMonth()->year);

        $lopQuery = Payslip::with(['employee.department', 'employee.designation'])
            ->where('month', $month)
            ->where('year', $year)
            ->where('lop_days', '>', 0)
            ->orderBy('lop_days', 'desc');

        $admin->applyEmployeeScope($lopQuery, 'employee_id');
        $lopRecords = $lopQuery->get();

        $periodsQuery = Payslip::select('month', 'year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc');

        $admin->applyEmployeeScope($periodsQuery, 'employee_id');
        $generatedPeriods = $periodsQuery->get();

        return view('admin.reports.leaves.loss-of-pay', compact('lopRecords', 'month', 'year', 'generatedPeriods'));
    }
}