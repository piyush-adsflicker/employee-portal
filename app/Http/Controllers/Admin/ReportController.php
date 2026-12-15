<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeTimeline;
use App\Models\ExpenseClaim;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Payslip;
use App\Services\CsvExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function __construct(private CsvExportService $csvExport) {}

    public function index()
    {
        return view('admin.reports.index');
    }

    // =========================================================================
    // COLUMN 1: EMPLOYEE INFORMATION REPORTS
    // =========================================================================

    public function careerHistory(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $empQuery = Employee::orderBy('emp_name');
        $admin->applyEmployeeScope($empQuery, 'id');
        $employees = $empQuery->get();

        $selectedEmpId = $request->input('employee_id');
        $eventType = $request->input('event_type');

        if ($selectedEmpId && !$admin->canAccessEmployee((int) $selectedEmpId)) {
            return redirect()
                ->route('admin.reports.employees.career')
                ->with('error', 'Access Denied: This employee is not part of your reporting team.');
        }

        $query = EmployeeTimeline::with(['employee.department', 'employee.designation'])
            ->orderBy('event_date', 'desc')
            ->orderBy('created_at', 'desc');

        $admin->applyEmployeeScope($query, 'employee_id');

        if ($selectedEmpId) {
            $query->where('employee_id', $selectedEmpId);
        }
        if ($eventType) {
            $query->where('event_type', $eventType);
        }

        if ($request->query('export') === 'csv') {
            $allTimelines = $query->get();

            return $this->csvExport->download(
                'career_history_' . now()->format('Y-m-d') . '.csv',
                ['Event Date', 'Employee ID', 'Employee Name', 'Department', 'Designation', 'Event Type', 'Title', 'Description'],
                $allTimelines->map(fn($item) => [
                    $item->event_date ? Carbon::parse($item->event_date)->format('Y-m-d') : '',
                    $item->employee->emp_id ?? 'N/A',
                    $item->employee->emp_name ?? 'N/A',
                    $item->employee->department->dept_name ?? 'N/A',
                    $item->employee->designation->designation_name ?? 'N/A',
                    $item->event_type,
                    $item->title,
                    $item->description ?? '',
                ])
            );
        }

        $timelines = $query->paginate(50)->withQueryString();

        return view('admin.reports.employees.career-history', compact('employees', 'timelines', 'selectedEmpId', 'eventType'));
    }

    public function distribution(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $departments = Department::withCount([
            'employees as active_count' => function ($q) use ($admin) {
                $q->where('is_active', true);
                $admin->applyEmployeeScope($q, 'employees.id');
            },
            'employees as inactive_count' => function ($q) use ($admin) {
                $q->where('is_active', false);
                $admin->applyEmployeeScope($q, 'employees.id');
            },
        ])->orderBy('dept_name')->get();

        $designations = Designation::withCount([
            'employees as active_count' => function ($q) use ($admin) {
                $q->where('is_active', true);
                $admin->applyEmployeeScope($q, 'employees.id');
            },
        ])->orderBy('designation_name')->get();

        if ($admin->isTeamScoped()) {
            $departments = $departments->filter(fn($d) => $d->active_count > 0 || $d->inactive_count > 0)->values();
            $designations = $designations->filter(fn($d) => $d->active_count > 0)->values();
        }

        $lifecycleQuery = Employee::where('is_active', true);
        $admin->applyEmployeeScope($lifecycleQuery, 'id');
        $lifecycleBreakdown = $lifecycleQuery
            ->selectRaw('employment_type, count(*) as total')
            ->groupBy('employment_type')
            ->pluck('total', 'employment_type');

        $totalActiveQuery = Employee::where('is_active', true);
        $admin->applyEmployeeScope($totalActiveQuery, 'id');
        $totalActive = $totalActiveQuery->count();

        if ($request->query('export') === 'csv') {
            $rows = [];

            foreach ($departments as $dept) {
                $share = $totalActive > 0 ? round(($dept->active_count / $totalActive) * 100, 1) . '%' : '0%';
                $rows[] = ['Department', $dept->dept_name, $dept->active_count, $dept->inactive_count, $share];
            }

            foreach ($designations as $desig) {
                $share = $totalActive > 0 ? round(($desig->active_count / $totalActive) * 100, 1) . '%' : '0%';
                $rows[] = ['Designation', $desig->designation_name, $desig->active_count, '-', $share];
            }

            foreach ($lifecycleBreakdown as $stage => $count) {
                $share = $totalActive > 0 ? round(($count / $totalActive) * 100, 1) . '%' : '0%';
                $rows[] = ['Employment Stage', $stage, $count, '-', $share];
            }

            return $this->csvExport->download(
                'workforce_distribution_' . now()->format('Y-m-d') . '.csv',
                ['Category', 'Name / Stage', 'Active Headcount', 'Inactive Headcount', 'Share of Active Workforce'],
                $rows
            );
        }

        return view('admin.reports.employees.distribution', compact(
            'departments',
            'designations',
            'lifecycleBreakdown',
            'totalActive'
        ));
    }

    // =========================================================================
    // COLUMN 3: ATTENDANCE REPORTS
    // =========================================================================

    public function dailyAttendance(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $targetDate = $request->input('date', Carbon::today()->format('Y-m-d'));
        $deptId = $request->input('department_id');

        $empQuery = Employee::with(['department', 'designation', 'shift', 'reportingManager'])->where('is_active', true);
        $admin->applyEmployeeScope($empQuery, 'id');
        if ($deptId) {
            $empQuery->where('department_id', $deptId);
        }
        $employees = $empQuery->orderBy('emp_name')->get();

        $attQuery = Attendance::whereDate('attendance_date', $targetDate);
        $admin->applyEmployeeScope($attQuery, 'employee_id');
        $attendances = $attQuery->get()->keyBy('employee_id');

        $leaveQuery = LeaveRequest::where('status', 'Approved')
            ->whereDate('start_date', '<=', $targetDate)
            ->whereDate('end_date', '>=', $targetDate);
        $admin->applyEmployeeScope($leaveQuery, 'employee_id');
        $approvedLeaves = $leaveQuery->get()->keyBy('employee_id');

        $isHoliday = Holiday::where('date', $targetDate)->where('is_active', true)->exists();
        $isWeekend = Carbon::parse($targetDate)->isSunday();

        $summary = [
            'total'    => $employees->count(),
            'present'  => 0,
            'late'     => 0,
            'half_day' => 0,
            'absent'   => 0,
            'on_leave' => 0,
            'holiday'  => 0,
            'weekend'  => 0,
            'unmarked' => 0,
        ];

        $roster = $employees->map(function ($emp) use ($attendances, $approvedLeaves, $targetDate, $isHoliday, $isWeekend, &$summary) {
            $att = $attendances->get($emp->id);
            $leave = $approvedLeaves->get($emp->id);

            $status = 'Unmarked';
            if ($att) {
                $status = $att->status;
                if ($status === 'Present') $summary['present']++;
                elseif ($status === 'Late') $summary['late']++;
                elseif ($status === 'Half Day') $summary['half_day']++;
                elseif ($status === 'Absent') $summary['absent']++;
            } elseif ($leave) {
                $status = 'On Leave';
                $summary['on_leave']++;
            } elseif ($isWeekend) {
                $status = 'Weekend';
                $summary['weekend']++;
            } elseif ($isHoliday) {
                $status = 'Holiday';
                $summary['holiday']++;
            } else {
                if (Carbon::parse($targetDate)->isToday() || Carbon::parse($targetDate)->isFuture()) {
                    $summary['unmarked']++;
                } else {
                    $status = 'Absent';
                    $summary['absent']++;
                }
            }

            return [
                'employee'      => $emp,
                'attendance'    => $att,
                'status'        => $status,
                'check_in'      => $att?->check_in_time ? $att->check_in_time->format('h:i A') : '--:--',
                'check_out'     => $att?->check_out_time ? $att->check_out_time->format('h:i A') : '--:--',
                'working_hours' => $att?->working_hours ?? 0,
                'late_minutes'  => $att?->late_minutes ?? 0,
            ];
        });

        if ($request->query('export') === 'csv') {
            return $this->csvExport->download(
                "daily_attendance_{$targetDate}.csv",
                ['Date', 'Employee ID', 'Employee Name', 'Department', 'Designation', 'Reporting Manager', 'Shift', 'Status', 'Check In', 'Check Out', 'Working Hours', 'Late Minutes'],
                $roster->map(fn($row) => [
                    $targetDate,
                    $row['employee']->emp_id,
                    $row['employee']->emp_name,
                    $row['employee']->department->dept_name ?? 'N/A',
                    $row['employee']->designation->designation_name ?? 'N/A',
                    $row['employee']->reportingManager->emp_name ?? 'Independent',
                    $row['employee']->shift->shift_name ?? 'Unassigned',
                    $row['status'],
                    $row['check_in'],
                    $row['check_out'],
                    $row['working_hours'],
                    $row['late_minutes'],
                ])
            );
        }

        $departments = Department::where('is_active', true)->orderBy('dept_name')->get();

        return view('admin.reports.attendance.daily-status', compact('roster', 'summary', 'targetDate', 'departments', 'deptId'));
    }

    public function earlyLate(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $fromDate = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $toDate   = $request->input('to_date', Carbon::today()->format('Y-m-d'));
        $empId    = $request->input('employee_id');

        if ($empId && !$admin->canAccessEmployee((int) $empId)) {
            return redirect()
                ->route('admin.reports.attendance.early-late')
                ->with('error', 'Access Denied: This employee is not part of your reporting team.');
        }

        $query = Attendance::with(['employee.department', 'shift'])
            ->whereBetween('attendance_date', [$fromDate, $toDate])
            ->where(function ($q) {
                $q->where('late_minutes', '>', 0)
                    ->orWhere('early_logout_minutes', '>', 0);
            })
            ->orderBy('attendance_date', 'desc');

        $admin->applyEmployeeScope($query, 'employee_id');

        if ($empId) {
            $query->where('employee_id', $empId);
        }

        $records = $query->get();

        if ($request->query('export') === 'csv') {
            return $this->csvExport->download(
                "early_late_report_{$fromDate}_to_{$toDate}.csv",
                ['Date', 'Employee ID', 'Employee Name', 'Department', 'Shift', 'Check In', 'Check Out', 'Late Minutes', 'Early Logout Minutes', 'Status'],
                $records->map(fn($rec) => [
                    $rec->attendance_date->format('Y-m-d'),
                    $rec->employee->emp_id ?? 'N/A',
                    $rec->employee->emp_name ?? 'N/A',
                    $rec->employee->department->dept_name ?? 'N/A',
                    $rec->shift->shift_name ?? 'N/A',
                    $rec->check_in_time ? $rec->check_in_time->format('h:i A') : '--',
                    $rec->check_out_time ? $rec->check_out_time->format('h:i A') : '--',
                    (int) $rec->late_minutes,
                    (int) $rec->early_logout_minutes,
                    $rec->status,
                ])
            );
        }

        $empQuery = Employee::where('is_active', true)->orderBy('emp_name');
        $admin->applyEmployeeScope($empQuery, 'id');
        $employees = $empQuery->get();

        return view('admin.reports.attendance.early-late', compact('records', 'employees', 'fromDate', 'toDate', 'empId'));
    }

    public function presenceBreakup(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $fromDate = $request->input('from_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $toDate   = $request->input('to_date', Carbon::today()->format('Y-m-d'));
        $empId    = $request->input('employee_id');

        if ($empId && !$admin->canAccessEmployee((int) $empId)) {
            return redirect()
                ->route('admin.reports.attendance.presence')
                ->with('error', 'Access Denied: This employee is not part of your reporting team.');
        }

        $query = Attendance::with(['employee.department', 'shift'])
            ->whereBetween('attendance_date', [$fromDate, $toDate])
            ->whereNotNull('check_in_time')
            ->orderBy('attendance_date', 'desc');

        $admin->applyEmployeeScope($query, 'employee_id');

        if ($empId) {
            $query->where('employee_id', $empId);
        }

        $records = $query->get()->map(function ($att) {
            $scheduledHrs = (float) ($att->shift->working_hours ?? 8);
            $workedHrs    = (float) $att->working_hours;
            $breakMins    = (int) $att->total_break_minutes;
            $overtimeHrs  = max(0, round($workedHrs - $scheduledHrs, 2));
            $shortfallHrs = $att->check_out_time ? max(0, round($scheduledHrs - $workedHrs, 2)) : 0;

            return [
                'att'           => $att,
                'scheduled_hrs' => $scheduledHrs,
                'worked_hrs'    => $workedHrs,
                'break_mins'    => $breakMins,
                'overtime_hrs'  => $overtimeHrs,
                'shortfall_hrs' => $shortfallHrs,
            ];
        });

        if ($request->query('export') === 'csv') {
            return $this->csvExport->download(
                "presence_breakup_{$fromDate}_to_{$toDate}.csv",
                ['Date', 'Employee ID', 'Employee Name', 'Department', 'Shift', 'Check In', 'Check Out', 'Scheduled Hrs', 'Break Mins', 'Worked Hrs', 'Overtime Hrs', 'Shortfall Hrs', 'Status'],
                $records->map(fn($row) => [
                    $row['att']->attendance_date->format('Y-m-d'),
                    $row['att']->employee->emp_id ?? 'N/A',
                    $row['att']->employee->emp_name ?? 'N/A',
                    $row['att']->employee->department->dept_name ?? 'N/A',
                    $row['att']->shift->shift_name ?? 'N/A',
                    $row['att']->check_in_time ? $row['att']->check_in_time->format('h:i A') : '--',
                    $row['att']->check_out_time ? $row['att']->check_out_time->format('h:i A') : '--',
                    $row['scheduled_hrs'],
                    $row['break_mins'],
                    $row['worked_hrs'],
                    $row['overtime_hrs'],
                    $row['shortfall_hrs'],
                    $row['att']->status,
                ])
            );
        }

        $empQuery = Employee::where('is_active', true)->orderBy('emp_name');
        $admin->applyEmployeeScope($empQuery, 'id');
        $employees = $empQuery->get();

        return view('admin.reports.attendance.presence-breakup', compact('records', 'employees', 'fromDate', 'toDate', 'empId'));
    }

    public function payrollAttendance(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $month = (int) $request->input('month', Carbon::now()->month);
        $year  = (int) $request->input('year', Carbon::now()->year);

        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $endOfMonth   = $startOfMonth->copy()->endOfMonth()->startOfDay();
        $totalDays    = $startOfMonth->daysInMonth;

        $holidays = Holiday::where('is_active', true)
            ->whereBetween('date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
            ->pluck('date')
            ->map(fn($d) => Carbon::parse($d)->format('Y-m-d'))
            ->flip();

        $empQuery = Employee::with(['department', 'designation', 'reportingManager'])
            ->where('is_active', true)
            ->orderBy('emp_name');
        $admin->applyEmployeeScope($empQuery, 'id');
        $employees = $empQuery->get();

        $summary = $employees->map(function ($emp) use ($startOfMonth, $endOfMonth, $totalDays, $holidays) {
            $attendances = Attendance::where('employee_id', $emp->id)
                ->whereBetween('attendance_date', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
                ->get()
                ->keyBy(fn($item) => $item->attendance_date->format('Y-m-d'));

            $present = 0;
            $late = 0;
            $halfDay = 0;
            $leave = 0;
            $weekOffAndHolidays = 0;
            $absent = 0;

            $cur = $startOfMonth->copy();
            while ($cur->lte($endOfMonth)) {
                $dStr = $cur->format('Y-m-d');
                if ($attendances->has($dStr)) {
                    $st = $attendances[$dStr]->status;
                    if ($st === 'Present') $present++;
                    elseif ($st === 'Late') $late++;
                    elseif ($st === 'Half Day') $halfDay++;
                    elseif ($st === 'Leave') $leave++;
                    else $absent++;
                } elseif ($cur->isSunday() || $holidays->has($dStr)) {
                    $weekOffAndHolidays++;
                } else {
                    $absent++;
                }
                $cur->addDay();
            }

            $payableDays = $present + $late + $leave + $weekOffAndHolidays + ($halfDay * 0.5);
            $lopDays     = $totalDays - $payableDays;

            return [
                'employee'     => $emp,
                'total_days'   => $totalDays,
                'present'      => $present,
                'late'         => $late,
                'half_day'     => $halfDay,
                'leave'        => $leave,
                'week_off_hol' => $weekOffAndHolidays,
                'absent'       => $absent,
                'payable_days' => $payableDays,
                'lop_days'     => $lopDays,
            ];
        });

        if ($request->query('export') === 'csv') {
            $periodLabel = $startOfMonth->format('F Y');
            $periodSlug  = $startOfMonth->format('Y_m');

            return $this->csvExport->download(
                "payroll_muster_roll_{$periodSlug}.csv",
                ['Period', 'Employee ID', 'Employee Name', 'Department', 'Designation', 'Reporting Manager', 'Total Days', 'Present', 'Late', 'Half Day', 'Leave', 'Week-Off / Holidays', 'Absent', 'Payable Days', 'LOP Days'],
                $summary->map(fn($row) => [
                    $periodLabel,
                    $row['employee']->emp_id,
                    $row['employee']->emp_name,
                    $row['employee']->department->dept_name ?? 'N/A',
                    $row['employee']->designation->designation_name ?? 'N/A',
                    $row['employee']->reportingManager->emp_name ?? 'Independent',
                    $row['total_days'],
                    $row['present'],
                    $row['late'],
                    $row['half_day'],
                    $row['leave'],
                    $row['week_off_hol'],
                    $row['absent'],
                    $row['payable_days'],
                    $row['lop_days'],
                ])
            );
        }

        return view('admin.reports.attendance.payroll-summary', compact('summary', 'month', 'year', 'totalDays'));
    }

    // =========================================================================
    // COLUMN 4: TIME & EXPENSE / PAYROLL REPORTS
    // =========================================================================

    public function expenseSummary(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $status   = $request->input('status');
        $category = $request->input('category');
        $fromDate = $request->input('from_date');
        $toDate   = $request->input('to_date');

        $query = ExpenseClaim::with(['employee.department', 'travelRequest'])->latest('expense_date');
        $admin->applyEmployeeScope($query, 'employee_id');

        if ($status) $query->where('status', $status);
        if ($category) $query->where('category', $category);
        if ($fromDate) $query->whereDate('expense_date', '>=', $fromDate);
        if ($toDate) $query->whereDate('expense_date', '<=', $toDate);

        $claims = $query->get();

        if ($request->query('export') === 'csv') {
            return $this->csvExport->download(
                'expense_claims_summary_' . now()->format('Y-m-d') . '.csv',
                ['Expense Date', 'Employee ID', 'Employee Name', 'Department', 'Category', 'Description', 'Linked Travel', 'Currency', 'Amount', 'Status', 'Payment Reference / UTR', 'Reimbursed Date', 'Admin Remark'],
                $claims->map(fn($claim) => [
                    $claim->expense_date ? Carbon::parse($claim->expense_date)->format('Y-m-d') : '',
                    $claim->employee->emp_id ?? 'N/A',
                    $claim->employee->emp_name ?? 'N/A',
                    $claim->employee->department->dept_name ?? 'N/A',
                    $claim->category,
                    $claim->description,
                    $claim->travelRequest ? ($claim->travelRequest->source . ' -> ' . $claim->travelRequest->destination) : '',
                    $claim->currency ?? 'INR',
                    number_format((float) $claim->amount, 2, '.', ''),
                    $claim->status,
                    CsvExportService::asText($claim->payment_reference),
                    $claim->reimbursed_date ? Carbon::parse($claim->reimbursed_date)->format('Y-m-d') : '',
                    $claim->admin_remark ?? '',
                ])
            );
        }

        $totals = [
            'claimed'    => $claims->sum('amount'),
            'reimbursed' => $claims->where('status', 'Reimbursed')->sum('amount'),
            'pending'    => $claims->whereIn('status', ['Pending', 'Approved'])->sum('amount'),
        ];

        return view('admin.reports.finance.expense-summary', compact('claims', 'totals', 'status', 'category', 'fromDate', 'toDate'));
    }

    public function salaryDisbursals(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $periodsQuery = Payslip::select('month', 'year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc');
        $admin->applyEmployeeScope($periodsQuery, 'employee_id');
        $generatedPeriods = $periodsQuery->get();

        $latest = $generatedPeriods->first();
        $month  = (int) $request->input('month', $latest->month ?? Carbon::now()->subMonth()->month);
        $year   = (int) $request->input('year', $latest->year ?? Carbon::now()->subMonth()->year);

        $payslipQuery = Payslip::with(['employee.department', 'employee.designation'])
            ->where('month', $month)
            ->where('year', $year);
        $admin->applyEmployeeScope($payslipQuery, 'employee_id');
        $payslips = $payslipQuery->get();

        if ($request->query('export') === 'csv') {
            $periodDate  = Carbon::createFromDate($year, $month, 1);
            $periodLabel = $periodDate->format('F Y');
            $periodSlug  = $periodDate->format('Y_m');

            return $this->csvExport->download(
                "salary_disbursals_{$periodSlug}.csv",
                ['Salary Period', 'Employee ID', 'Employee Name', 'Department', 'Designation', 'Bank Name', 'Bank Account No', 'IFSC Code', 'Paid Days', 'LOP Days', 'Gross Earnings', 'Total Deductions', 'Net Pay'],
                $payslips->map(fn($slip) => [
                    $periodLabel,
                    $slip->employee->emp_id ?? 'N/A',
                    $slip->employee->emp_name ?? 'N/A',
                    $slip->employee->department->dept_name ?? 'N/A',
                    $slip->employee->designation->designation_name ?? 'N/A',
                    $slip->employee->bank_name ?? '',
                    CsvExportService::asText($slip->employee->bank_account_no ?? ''),
                    strtoupper((string) ($slip->employee->bank_ifsc ?? '')),
                    (float) $slip->paid_days,
                    (float) $slip->lop_days,
                    number_format((float) $slip->gross_earnings, 2, '.', ''),
                    number_format((float) $slip->total_deductions, 2, '.', ''),
                    number_format((float) $slip->net_pay, 2, '.', ''),
                ])
            );
        }

        return view('admin.reports.finance.salary-disbursals', compact('payslips', 'month', 'year', 'generatedPeriods'));
    }
}