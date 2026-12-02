<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\Employee;
use App\Models\Payslip;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminRegularizationController extends Controller
{
    public function index(Request $request)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $statusFilter = $request->input('status', 'Pending');
        $employeeId   = $request->input('employee_id');
        $fromDate     = $request->input('from_date');
        $toDate       = $request->input('to_date');

        // Scoped summary counts across all statuses
        $statsBase = AttendanceRegularization::query();
        $admin->applyEmployeeScope($statsBase, 'employee_id');

        $stats = [
            'pending'  => (clone $statsBase)->where('status', 'Pending')->count(),
            'approved' => (clone $statsBase)->where('status', 'Approved')->count(),
            'rejected' => (clone $statsBase)->where('status', 'Rejected')->count(),
            'all'      => (clone $statsBase)->count(),
        ];

        $query = AttendanceRegularization::with([
            'employee.department',
            'employee.designation',
            'employee.shift',
            'reviewer',
        ]);

        $admin->applyEmployeeScope($query, 'employee_id');

        if ($statusFilter && $statusFilter !== 'All') {
            $query->where('status', $statusFilter);
        }

        if ($employeeId) {
            if (!$admin->canAccessEmployee((int) $employeeId)) {
                return redirect()
                    ->route('admin.attendance.regularizations.index')
                    ->with('error', 'Access Denied: This employee is not part of your reporting team.');
            }
            $query->where('employee_id', $employeeId);
        }

        if ($fromDate) {
            $query->whereDate('attendance_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('attendance_date', '<=', $toDate);
        }

        $requests = $query
            ->orderByRaw("CASE WHEN status = 'Pending' THEN 0 ELSE 1 END")
            ->orderBy('attendance_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        $employeesQuery = Employee::where('is_active', true)->orderBy('emp_name');
        $admin->applyEmployeeScope($employeesQuery, 'id');
        $employees = $employeesQuery->get();

        return view('admin.attendance-regularizations', compact(
            'admin',
            'requests',
            'stats',
            'employees',
            'statusFilter',
            'employeeId',
            'fromDate',
            'toDate'
        ));
    }

    /**
     * Approve or Reject a regularization request and automatically sync Attendance on approval.
     */
    public function process(Request $request, AttendanceRegularization $regularization)
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (!$admin->canAccessEmployee($regularization->employee_id)) {
            return back()->with('error', 'Access Denied: You can only process regularization requests for your reporting team.');
        }

        if ($admin->isSelfEmployee($regularization->employee_id)) {
            return back()->with('error', 'Action Denied: You cannot approve or reject your own attendance regularization request.');
        }

        if ($regularization->status !== 'Pending') {
            return back()->with('error', 'This regularization request has already been processed.');
        }

        $request->validate([
            'status'       => 'required|in:Approved,Rejected',
            'admin_remark' => 'nullable|string|max:500',
        ]);

        $regularization->load('employee.shift');
        $employee = $regularization->employee;
        $dateStr  = $regularization->attendance_date->format('Y-m-d');

        // Re-verify payroll lock on approval in case payslip was generated after submission
        if ($request->status === 'Approved') {
            $isPayrollLocked = Payslip::where('employee_id', $employee->id)
                ->where('month', (int) $regularization->attendance_date->month)
                ->where('year', (int) $regularization->attendance_date->year)
                ->exists();

            if ($isPayrollLocked) {
                return back()->with(
                    'error',
                    'Cannot approve: A finalized payslip already exists for ' . $regularization->attendance_date->format('F Y') . '.'
                );
            }
        }

        $finalAttendanceStatus = null;
        $finalWorkingHours     = 0;

        DB::transaction(function () use ($request, $admin, $regularization, $employee, $dateStr, &$finalAttendanceStatus, &$finalWorkingHours) {
            $regularization->update([
                'status'       => $request->status,
                'reviewed_by'  => $admin->id,
                'admin_remark' => $request->filled('admin_remark') ? trim($request->admin_remark) : null,
                'reviewed_at'  => now(),
            ]);

            if ($request->status === 'Approved') {
                $existingAttendance = Attendance::where('employee_id', $employee->id)
                    ->whereDate('attendance_date', $dateStr)
                    ->first();

                $checkInTime  = Carbon::parse($dateStr . ' ' . $regularization->requested_check_in->format('H:i:s'));
                $checkOutTime = Carbon::parse($dateStr . ' ' . $regularization->requested_check_out->format('H:i:s'));

                $shift              = $existingAttendance?->shift ?? $employee->shift;
                $totalBreakMinutes  = (int) ($existingAttendance?->total_break_minutes ?? 0);
                $lateMinutes        = 0;
                $earlyLogoutMinutes = 0;
                $status             = 'Present';

                // Calculate late arrival against shift start + grace period
                if ($shift) {
                    $shiftStart    = Carbon::parse($dateStr . ' ' . $shift->start_time);
                    $lateThreshold = $shiftStart->copy()->addMinutes((int) $shift->grace_period);

                    if ($checkInTime->greaterThan($lateThreshold)) {
                        $status      = 'Late';
                        $lateMinutes = (int) abs($shiftStart->diffInMinutes($checkInTime));
                    }
                }

                // Calculate net working hours while preserving recorded break minutes
                $grossMinutes = (int) abs($checkInTime->diffInMinutes($checkOutTime));
                $netMinutes   = max(0, $grossMinutes - $totalBreakMinutes);
                $workingHours = round($netMinutes / 60, 2);

                if ($shift) {
                    $shiftEnd = Carbon::parse($dateStr . ' ' . $shift->end_time);
                    if ($checkOutTime->lessThan($shiftEnd)) {
                        $earlyLogoutMinutes = (int) abs($checkOutTime->diffInMinutes($shiftEnd));
                    }

                    $fullDayHours = (float) ($shift->working_hours ?? 8);
                    $halfDayHours = (float) ($shift->half_day_hours ?? 4);

                    if ($workingHours < $fullDayHours) {
                        $status = ($workingHours >= $halfDayHours) ? 'Half Day' : 'Absent';
                    }
                }

                Attendance::updateOrCreate(
                    [
                        'employee_id'     => $employee->id,
                        'attendance_date' => $dateStr,
                    ],
                    [
                        'check_in_time'        => $checkInTime,
                        'check_out_time'       => $checkOutTime,
                        'current_break_start'  => null,
                        'total_break_minutes'  => $totalBreakMinutes,
                        'shift_id'             => $shift?->id ?? $employee->shift_id,
                        'working_hours'        => $workingHours,
                        'late_minutes'         => $lateMinutes,
                        'early_logout_minutes' => $earlyLogoutMinutes,
                        'status'               => $status,
                    ]
                );

                $finalAttendanceStatus = $status;
                $finalWorkingHours     = $workingHours;
            }
        });

        $dateLabel = $regularization->attendance_date->format('d M, Y');

        if ($request->status === 'Approved') {
            return back()->with(
                'success',
                "Regularization approved for {$employee->emp_name} ({$dateLabel}). Attendance synced as {$finalAttendanceStatus} ({$finalWorkingHours} hrs)."
            );
        }

        return back()->with('success', "Regularization request rejected for {$employee->emp_name} ({$dateLabel}).");
    }
}