<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceRegularization;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Payslip;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegularizationController extends Controller
{
    public function index()
    {
        $employee = Auth::user()->load('shift');

        $baseQuery = AttendanceRegularization::where('employee_id', $employee->id);

        $stats = [
            'pending'  => (clone $baseQuery)->where('status', 'Pending')->count(),
            'approved' => (clone $baseQuery)->where('status', 'Approved')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'Rejected')->count(),
        ];

        $requests = AttendanceRegularization::with('reviewer')
            ->where('employee_id', $employee->id)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $defaultCheckIn  = $employee->shift ? Carbon::parse($employee->shift->start_time)->format('H:i') : '09:30';
        $defaultCheckOut = $employee->shift ? Carbon::parse($employee->shift->end_time)->format('H:i') : '18:30';

        return view('employee.regularizations', compact(
            'requests',
            'defaultCheckIn',
            'defaultCheckOut',
            'stats'
        ));
    }

    public function store(Request $request)
    {
        $employee = Auth::user();

        $request->validate([
            'attendance_date'     => 'required|date|before_or_equal:today',
            'request_type'        => 'required|in:Missed Check-In,Missed Check-Out,Both Punches / Full Day,Work From Home / On Duty',
            'requested_check_in'  => 'required|date_format:H:i',
            'requested_check_out' => 'required|date_format:H:i|after:requested_check_in',
            'reason'              => 'required|string|min:5|max:1000',
        ], [
            'attendance_date.before_or_equal' => 'You cannot submit a regularization request for a future date.',
            'requested_check_out.after'       => 'Requested Check-Out time must be after Check-In time.',
        ]);

        $targetDate = Carbon::parse($request->attendance_date)->startOfDay();
        $dateStr    = $targetDate->format('Y-m-d');

        // 1. Block dates prior to the employee's joining date
        if ($employee->joining_date && $targetDate->lt($employee->joining_date->copy()->startOfDay())) {
            return back()
                ->with('error', 'You cannot request regularization for a date before your joining date (' . $employee->joining_date->format('d M, Y') . ').')
                ->withInput();
        }

        // 2. Block Sundays (Standard Weekly Off)
        if ($targetDate->isSunday()) {
            return back()
                ->with('error', 'Regularization is not allowed on Sundays (Weekly Off).')
                ->withInput();
        }

        // 3. Block Active Organization Holidays
        $holiday = Holiday::whereDate('date', $dateStr)->where('is_active', true)->first();
        if ($holiday) {
            return back()
                ->with('error', "Regularization is not allowed on an active holiday ({$holiday->holiday_name}).")
                ->withInput();
        }

        // 4. Block dates covered by an Approved Full-Day Leave
        $hasFullDayLeave = LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'Approved')
            ->where('duration_type', 'Full Day')
            ->whereDate('start_date', '<=', $dateStr)
            ->whereDate('end_date', '>=', $dateStr)
            ->exists();

        if ($hasFullDayLeave) {
            return back()
                ->with('error', 'You already have an approved Full-Day Leave on ' . $targetDate->format('d M, Y') . '.')
                ->withInput();
        }

        // 5. Block if a finalized Payslip already exists for that month/year
        $isPayrollLocked = Payslip::where('employee_id', $employee->id)
            ->where('month', (int) $targetDate->month)
            ->where('year', (int) $targetDate->year)
            ->exists();

        if ($isPayrollLocked) {
            return back()
                ->with('error', 'Attendance for ' . $targetDate->format('F Y') . ' is locked because your payslip has already been finalized.')
                ->withInput();
        }

        // 6. Prevent duplicate Pending request for the same date
        $hasPending = AttendanceRegularization::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->where('status', 'Pending')
            ->exists();

        if ($hasPending) {
            return back()
                ->with('error', 'You already have a pending regularization request for ' . $targetDate->format('d M, Y') . '.')
                ->withInput();
        }

        // Snapshot existing attendance record if one exists
        $existingAttendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->first();

        AttendanceRegularization::create([
            'employee_id'         => $employee->id,
            'attendance_date'     => $dateStr,
            'request_type'        => $request->request_type,
            'original_check_in'   => $existingAttendance?->check_in_time,
            'original_check_out'  => $existingAttendance?->check_out_time,
            'requested_check_in'  => Carbon::parse($dateStr . ' ' . $request->requested_check_in),
            'requested_check_out' => Carbon::parse($dateStr . ' ' . $request->requested_check_out),
            'reason'              => trim($request->reason),
            'status'              => 'Pending',
        ]);

        return back()->with('success', 'Attendance regularization request submitted for ' . $targetDate->format('d M, Y') . '!');
    }

    public function destroy(AttendanceRegularization $regularization)
    {
        if ((int) $regularization->employee_id !== (int) Auth::id()) {
            return back()->with('error', 'Unauthorized action.');
        }

        if ($regularization->status !== 'Pending') {
            return back()->with('error', 'Only pending regularization requests can be cancelled.');
        }

        $regularization->delete();

        return back()->with('success', 'Pending regularization request cancelled.');
    }
}
